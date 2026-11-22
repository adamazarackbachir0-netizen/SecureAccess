<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\SecurityAlert;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\SecurityAlertNotification;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecureAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_accounts_are_active_by_default(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($user->is_active);
    }

    public function test_login_and_public_employee_registration_pages_are_available(): void
    {
        $this->get('/login')->assertOk()->assertSee('Connexion');
        $this->get('/login')->assertSee('Créer un compte Employé');
        $this->get('/register')->assertOk()
            ->assertSee('Créer un compte Employé')
            ->assertSee('12 caractères');
    }

    public function test_legacy_product_and_order_routes_are_unavailable(): void
    {
        $this->get('/products')->assertNotFound();
        $this->get('/admin/products')->assertNotFound();
        $this->get('/profile')->assertNotFound();
        $this->post('/clients/1/orders')->assertNotFound();
        $this->postJson('/api/products', [])->assertNotFound();
    }

    public function test_administrator_can_create_a_user_when_the_role_has_permission(): void
    {
        $administrator = $this->userWithRole('admin');
        $this->actingAs($administrator)->get('/users/create')->assertOk();
    }

    public function test_public_registration_creates_only_a_basic_employee_account(): void
    {
        $this->post('/register', [
            'name' => 'Nouvel employé',
            'email' => 'nouvel.employe@example.test',
            'password' => 'mot-de-passe-test-long',
            'password_confirmation' => 'mot-de-passe-test-long',
            'role_id' => Role::where('name', 'super_admin')->value('id'),
        ])->assertRedirect(route('secure.dashboard'));

        $user = User::where('email', 'nouvel.employe@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('employee'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertFalse($user->hasRole('super_admin'));
        $this->assertFalse($user->hasPermission('users.create'));
        $this->assertTrue(Hash::check('mot-de-passe-test-long', $user->password));
        $this->get('/users')->assertForbidden();
        $this->get('/projects')->assertForbidden();
    }

    public function test_super_administrator_can_remove_the_user_creation_permission_from_administrators(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $adminRole = Role::where('name', 'admin')->firstOrFail();
        $createUsersPermissionId = Permission::where('name', 'users.create')->value('id');
        $remainingPermissionIds = $adminRole->permissions()
            ->where('permissions.id', '!=', $createUsersPermissionId)
            ->pluck('permissions.id')
            ->all();

        $this->actingAs($superAdmin)->put(route('roles.update', $adminRole), [
            'name' => $adminRole->name,
            'label' => $adminRole->label,
            'description' => $adminRole->description,
            'permissions' => $remainingPermissionIds,
        ])->assertRedirect(route('roles.index'));

        $administrator = $this->userWithRole('admin');
        $this->actingAs($administrator)->get('/users/create')->assertForbidden();
        $this->post('/users', [])->assertForbidden();
    }

    public function test_inactive_accounts_cannot_start_a_session(): void
    {
        $user = $this->userWithRole('developer', ['is_active' => false]);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect();

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login_failed',
            'result' => 'denied',
        ]);
    }

    public function test_login_is_blocked_after_three_failures_and_unlocked_after_fifteen_minutes(): void
    {
        $user = $this->userWithRole('developer');

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $response = $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'incorrect',
            ]);

            if ($attempt < 2) {
                $response->assertSessionHasErrors('email');
            } else {
                $response->assertSessionHasErrors([
                    'email' => 'Trop d’échecs depuis cette connexion. Réessayez dans 15 minute(s).',
                ]);
            }
        }

        $this->assertSame(3, ActivityLog::where('action', 'auth.login_failed')->count());
        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(15)->minutes();
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('secure.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_valid_login_uses_the_users_assigned_role_without_a_role_selector(): void
    {
        $user = $this->userWithRole('developer');

        $this->get('/login')->assertOk()->assertDontSee('name="role"', false);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('secure.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login_succeeded',
            'result' => 'success',
        ]);
    }

    public function test_inactive_accounts_are_logged_out_of_existing_sessions(): void
    {
        $user = $this->userWithRole('developer');
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'authorization.inactive_account',
            'result' => 'denied',
        ]);
    }

    public function test_developer_cannot_read_user_administration_and_denial_is_logged(): void
    {
        $developer = $this->userWithRole('developer');

        $this->actingAs($developer)->get('/users')->assertForbidden();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $developer->id,
            'action' => 'authorization.denied',
            'result' => 'denied',
        ]);
    }

    public function test_developer_cannot_view_or_change_an_unassigned_project_task(): void
    {
        $manager = $this->userWithRole('project_manager');
        $developer = $this->userWithRole('developer');
        $project = Project::create([
            'name' => 'Projet réservé',
            'responsible_user_id' => $manager->id,
            'status' => 'active',
        ]);
        $task = $project->tasks()->create([
            'title' => 'Tâche non affectée',
            'assigned_user_id' => $developer->id,
            'status' => 'todo',
        ]);

        $this->actingAs($developer)
            ->get(route('projects.show', $project))
            ->assertForbidden();

        $this->patch(route('tasks.status', $task), ['status' => 'done'])->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'todo']);
    }

    public function test_project_manager_can_assign_a_task_only_to_a_project_member(): void
    {
        $manager = $this->userWithRole('project_manager');
        $developer = $this->userWithRole('developer');
        $otherDeveloper = $this->userWithRole('developer');
        $project = Project::create([
            'name' => 'Projet équipe',
            'responsible_user_id' => $manager->id,
            'status' => 'active',
        ]);
        $project->developers()->attach($developer->id);

        $this->actingAs($manager)->post(route('tasks.store', $project), [
            'title' => 'Tâche attribuée',
            'assigned_user_id' => $developer->id,
        ])->assertRedirect();
        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'assigned_user_id' => $developer->id,
            'title' => 'Tâche attribuée',
        ]);

        $this->post(route('tasks.store', $project), [
            'title' => 'Tâche hors périmètre',
            'assigned_user_id' => $otherDeveloper->id,
        ])->assertSessionHasErrors('assigned_user_id');
        $this->assertDatabaseMissing('tasks', ['title' => 'Tâche hors périmètre']);
    }

    public function test_configured_failed_login_threshold_creates_one_alert_and_notifies(): void
    {
        Notification::fake();
        $user = $this->userWithRole('developer');
        SystemSetting::updateOrCreate(['key' => 'login_attempt_threshold'], ['value' => '3']);
        SystemSetting::updateOrCreate(['key' => 'login_window_minutes'], ['value' => '5']);
        SystemSetting::updateOrCreate(['key' => 'alert_recipients'], ['value' => 'security@example.test']);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'incorrect'])
                ->assertRedirect();
        }

        $this->assertSame(3, ActivityLog::where('action', 'auth.login_failed')->count());
        $this->assertSame(1, SecurityAlert::where('type', 'repeated_login_failures')->count());
        Notification::assertSentOnDemand(SecurityAlertNotification::class);
    }

    public function test_super_administrator_can_update_security_settings_with_valid_recipients(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)->put(route('security.settings.update'), [
            'threshold' => 4,
            'window' => 7,
            'recipients' => "security@example.com\nadmin@example.com",
        ])->assertRedirect();

        $this->assertDatabaseHas('system_settings', ['key' => 'login_attempt_threshold', 'value' => '4']);
        $this->assertDatabaseHas('system_settings', ['key' => 'login_window_minutes', 'value' => '7']);
        $this->assertDatabaseHas('system_settings', ['key' => 'alert_recipients', 'value' => 'security@example.com,admin@example.com']);

        $this->put(route('security.settings.update'), [
            'threshold' => 2,
            'window' => 5,
            'recipients' => 'security@example.com',
        ])->assertSessionHasErrors('threshold');

        $this->put(route('security.settings.update'), [
            'threshold' => 3,
            'window' => 5,
            'recipients' => 'not-an-email',
        ])->assertSessionHasErrors('emails.0');
        $this->assertDatabaseHas('system_settings', ['key' => 'login_attempt_threshold', 'value' => '4']);
    }

    public function test_password_reset_changes_the_hash_and_revokes_api_tokens(): void
    {
        $user = $this->userWithRole('developer');
        $user->createToken('test-device');
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'nouveau-secret-long-et-unique',
            'password_confirmation' => 'nouveau-secret-long-et-unique',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('nouveau-secret-long-et-unique', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.password_reset',
            'result' => 'success',
        ]);
    }

    public function test_administrator_cannot_assign_a_super_administrator_role(): void
    {
        $administrator = $this->userWithRole('admin');
        $superAdminRole = Role::where('name', 'super_admin')->firstOrFail();

        $this->actingAs($administrator)->post(route('users.store'), [
            'name' => 'Compte privilégié',
            'email' => 'privileged@example.test',
            'password' => 'une-phrase-secrete-assez-longue',
            'password_confirmation' => 'une-phrase-secrete-assez-longue',
            'role_id' => $superAdminRole->id,
        ])->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'privileged@example.test']);
    }

    public function test_super_administrator_can_create_an_administrator_and_an_administrator_can_create_an_employee(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $administratorRole = Role::where('name', 'admin')->firstOrFail();

        $this->actingAs($superAdmin)->post(route('users.store'), [
            'name' => 'Nouvel administrateur',
            'email' => 'nouvel.admin@example.test',
            'password' => 'une-phrase-secrete-assez-longue',
            'password_confirmation' => 'une-phrase-secrete-assez-longue',
            'role_id' => $administratorRole->id,
        ])->assertRedirect(route('users.index'));

        $administrator = User::where('email', 'nouvel.admin@example.test')->firstOrFail();
        $this->assertTrue($administrator->hasRole('admin'));

        $developerRole = Role::where('name', 'developer')->firstOrFail();
        $this->actingAs($administrator)->post(route('users.store'), [
            'name' => 'Nouvel employé',
            'email' => 'nouvel.employe@example.test',
            'password' => 'une-autre-phrase-secrete',
            'password_confirmation' => 'une-autre-phrase-secrete',
            'role_id' => $developerRole->id,
        ])->assertRedirect(route('users.index'));

        $employee = User::where('email', 'nouvel.employe@example.test')->firstOrFail();
        $this->assertTrue($employee->hasRole('developer'));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'users.created',
            'resource_type' => 'user',
            'resource_id' => (string) $employee->id,
        ]);
    }

    public function test_super_administrator_can_update_a_role_permission_assignment(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $developerRole = Role::where('name', 'developer')->firstOrFail();
        $projectPermission = Permission::where('name', 'projects.create')->firstOrFail();

        $this->actingAs($superAdmin)->put(route('roles.update', $developerRole), [
            'name' => $developerRole->name,
            'label' => $developerRole->label,
            'description' => $developerRole->description,
            'permissions' => [$projectPermission->id],
        ])->assertRedirect(route('roles.index'));

        $this->assertTrue($developerRole->fresh()->permissions->contains('id', $projectPermission->id));
        $this->assertFalse($developerRole->fresh()->permissions->contains('name', 'tasks.update_status'));
    }

    public function test_super_administrator_pages_render_with_empty_and_initial_data(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $this->actingAs($superAdmin);

        foreach ([
            '/',
            '/dashboard',
            '/users',
            '/users/create',
            '/roles',
            '/roles/create',
            '/permissions',
            '/permissions/create',
            '/projects',
            '/projects/create',
            '/security/logs',
            '/security/alerts',
            '/security/settings',
            '/account',
            '/sessions',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_database_seeder_initializes_secure_access_roles_without_legacy_shop_tables(): void
    {
        $this->seed();

        $this->assertDatabaseCount('roles', 5);
        $this->assertFalse(Schema::hasTable('products'));
        $this->assertFalse(Schema::hasTable('clients'));
        $this->assertFalse(Schema::hasTable('orders'));
        $this->assertFalse(Schema::hasTable('order_items'));
        $this->assertDatabaseMissing('users', ['email' => 'admin1@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'client1@example.com']);
    }

    public function test_database_seeder_creates_test_accounts_and_permission_examples(): void
    {
        $settings = [
            'SECUREACCESS_SUPERADMIN_NAME' => 'Super administrateur de test',
            'SECUREACCESS_SUPERADMIN_EMAIL' => 'superadmin.seed@example.com',
            'SECUREACCESS_SUPERADMIN_PASSWORD' => 'SuperA8!',
            'SECUREACCESS_TEST_ADMIN_NAME' => 'Admin de test',
            'SECUREACCESS_TEST_ADMIN_EMAIL' => 'admin.seed@example.com',
            'SECUREACCESS_TEST_ADMIN_PASSWORD' => 'secret-admin-test-2026',
            'SECUREACCESS_TEST_USER_NAME' => 'Utilisateur de test',
            'SECUREACCESS_TEST_USER_EMAIL' => 'user.seed@example.com',
            'SECUREACCESS_TEST_USER_PASSWORD' => 'secret-user-test-2026',
            'SECUREACCESS_TEST_MANAGER_NAME' => 'Responsable de test',
            'SECUREACCESS_TEST_MANAGER_EMAIL' => 'manager.seed@example.com',
            'SECUREACCESS_TEST_MANAGER_PASSWORD' => 'secret-manager-test-2026',
        ];
        $previous = [];

        foreach ($settings as $key => $value) {
            $previous[$key] = [
                'env_exists' => array_key_exists($key, $_ENV),
                'env' => $_ENV[$key] ?? null,
                'server_exists' => array_key_exists($key, $_SERVER),
                'server' => $_SERVER[$key] ?? null,
                'process' => getenv($key),
            ];
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("$key=$value");
        }

        try {
            $this->seed(DatabaseSeeder::class);
        } finally {
            foreach ($previous as $key => $values) {
                if ($values['env_exists']) {
                    $_ENV[$key] = $values['env'];
                } else {
                    unset($_ENV[$key]);
                }

                if ($values['server_exists']) {
                    $_SERVER[$key] = $values['server'];
                } else {
                    unset($_SERVER[$key]);
                }

                putenv($values['process'] === false ? $key : "$key={$values['process']}");
            }
        }

        $admin = User::where('email', 'admin.seed@example.com')->firstOrFail();
        $developer = User::where('email', 'user.seed@example.com')->firstOrFail();
        $manager = User::where('email', 'manager.seed@example.com')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin.seed@example.com')->firstOrFail();

        $this->assertTrue($superAdmin->hasRole('super_admin'));
        $this->assertTrue(Hash::check('SuperA8!', $superAdmin->password));
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertFalse($admin->hasRole('super_admin'));
        $this->assertTrue(Hash::check('secret-admin-test-2026', $admin->password));
        $this->assertTrue($developer->hasRole('developer'));
        $this->assertTrue(Hash::check('secret-user-test-2026', $developer->password));
        $this->assertTrue($manager->hasRole('project_manager'));
        $this->assertTrue(Hash::check('secret-manager-test-2026', $manager->password));

        $sharedProject = Project::where('name', 'Projet partagé - test permissions')->firstOrFail();
        $privateProject = Project::where('name', 'Projet privé - test permissions')->firstOrFail();
        $completedProject = Project::where('name', 'Projet terminé - test permissions')->firstOrFail();
        $assignedTask = $sharedProject->tasks()->where('title', 'Tâche affectée au développeur')->firstOrFail();
        $unassignedTask = $sharedProject->tasks()->where('title', 'Tâche non affectée')->firstOrFail();

        $this->actingAs($admin)->get('/projects')->assertForbidden();
        $this->actingAs($manager)->get('/projects')->assertOk()
            ->assertSee($sharedProject->name)
            ->assertSee($privateProject->name)
            ->assertSee($completedProject->name);
        $this->get(route('projects.create'))->assertOk();
        $this->actingAs($developer)->get('/projects')->assertOk()
            ->assertSee($sharedProject->name)
            ->assertSee($completedProject->name)
            ->assertDontSee($privateProject->name);
        $this->get(route('projects.show', $privateProject))->assertForbidden();
        $this->patch(route('tasks.status', $assignedTask), ['status' => 'in_progress'])->assertRedirect();
        $this->patch(route('tasks.status', $unassignedTask), ['status' => 'in_progress'])->assertForbidden();
    }

    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(array_merge(['is_active' => true], $attributes));
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }
}
