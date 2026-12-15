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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SecureAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_accounts_are_inactive_by_default_and_have_no_roles(): void
    {
        $user = User::create([
            'name' => 'Compte en attente',
            'email' => 'pending@example.test',
            'password' => Hash::make('password'),
        ]);

        $this->assertFalse($user->is_active);
        $this->assertCount(0, $user->roles);

        DB::table('users')->insert([
            'name' => 'Insertion directe',
            'email' => 'database-default@example.test',
            'password' => Hash::make('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->assertSame(0, (int) DB::table('users')->where('email', 'database-default@example.test')->value('is_active'));
    }

    public function test_login_and_public_registration_pages_are_available(): void
    {
        $this->get('/login')->assertOk()->assertSee('Connexion');
        $this->get('/login')->assertSee('Créer un compte');
        $this->get('/register')->assertOk()
            ->assertSee('Créer un compte')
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
        $this->actingAs($administrator)->get('/users/create')
            ->assertOk()
            ->assertSee('Le compte sera créé sans rôle')
            ->assertDontSee('name="role_id"', false);
    }

    public function test_public_registration_creates_an_inactive_unassigned_account_without_logging_in(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->post('/register', [
            'name' => 'Nouvel utilisateur',
            'email' => 'nouvel.employe@example.test',
            'password' => 'mot-de-passe-test-long',
            'password_confirmation' => 'mot-de-passe-test-long',
            'role_id' => Role::where('name', 'super_admin')->value('id'),
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');
        $this->get(route('login'))->assertSee('en attente d’attribution d’un rôle');

        $user = User::where('email', 'nouvel.employe@example.test')->firstOrFail();

        $this->assertGuest();
        $this->assertFalse($user->is_active);
        $this->assertCount(0, $user->roles);
        $this->assertFalse($user->hasPermission('users.create'));
        $this->assertTrue(Hash::check('mot-de-passe-test-long', $user->password));
        $this->post('/login', ['email' => $user->email, 'password' => 'mot-de-passe-test-long'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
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

    public function test_login_fingerprint_is_validated_and_attached_to_failed_attempts(): void
    {
        $user = $this->userWithRole('developer');

        $this->postJson(route('login.user-fingerprint'), [
            'screen_width' => 20000,
        ])->assertUnprocessable();

        $this->postJson(route('login.user-fingerprint'), [
            'screen_width' => 1440,
            'screen_height' => 900,
            'timezone' => 'Europe/Paris',
            'hardware_concurrency' => 8,
            'battery_level' => 0.65,
        ])->assertOk()->assertJson(['captured' => true]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'incorrect',
        ], [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0',
            'Accept-Language' => 'fr-FR,fr;q=0.9',
        ])->assertRedirect();

        $log = ActivityLog::where('action', 'auth.login_failed')->firstOrFail();
        $this->assertSame('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0', $log->user_agent);
        $this->assertSame('fr-FR,fr;q=0.9', $log->accepted_language);
        $this->assertSame([
            'screen_width' => 1440,
            'screen_height' => 900,
            'timezone' => 'Europe/Paris',
            'hardware_concurrency' => 8,
            'battery_level' => 0.65,
        ], $log->user_fingerprint);
    }

    public function test_active_account_without_a_role_cannot_start_a_session(): void
    {
        $user = User::factory()->create([
            'email' => 'unassigned@example.test',
            'is_active' => true,
        ]);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login_failed',
            'result' => 'denied',
        ]);
    }

    public function test_active_account_without_a_role_is_logged_out_of_an_existing_session(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'authorization.unassigned_account',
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
        $this->assertDatabaseMissing('security_alerts', [
            'user_id' => $user->id,
            'type' => 'unusual_login_environment',
        ]);
    }

    public function test_successful_login_from_a_new_ip_and_device_creates_a_high_severity_alert(): void
    {
        $user = $this->userWithRole('developer');
        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'auth.login_succeeded',
            'description' => 'Connexion réussie.',
            'ip_address' => '192.0.2.10',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0',
            'user_fingerprint' => [
                'screen_width' => 1920,
                'screen_height' => 1080,
            ],
            'result' => 'success',
            'created_at' => now()->subDay(),
        ]);

        $this->postJson(route('login.user-fingerprint'), [
            'screen_width' => 390,
            'screen_height' => 844,
            'timezone' => 'Europe/Paris',
        ])->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.45'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ], [
                'User-Agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/130.0 Mobile Safari/537.36',
                'Accept-Language' => 'fr-FR',
            ])->assertRedirect(route('secure.dashboard'));

        $this->assertDatabaseHas('security_alerts', [
            'user_id' => $user->id,
            'type' => 'unusual_login_environment',
            'severity' => 'high',
            'status' => 'open',
        ]);
    }

    public function test_security_logs_and_dashboard_show_login_device_details(): void
    {
        $administrator = $this->userWithRole('super_admin');
        ActivityLog::create([
            'user_id' => $administrator->id,
            'action' => 'auth.login_succeeded',
            'description' => 'Connexion réussie.',
            'ip_address' => '198.51.100.10',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0',
            'accepted_language' => 'fr-FR,fr;q=0.9',
            'user_fingerprint' => [
                'screen_width' => 1440,
                'screen_height' => 900,
                'timezone' => 'Europe/Paris',
            ],
            'result' => 'success',
            'created_at' => now(),
        ]);

        $this->actingAs($administrator)
            ->get(route('security.logs'))
            ->assertOk()
            ->assertSee('Chrome')
            ->assertSee('Windows')
            ->assertSee('198.51.100.10')
            ->assertSee('1440×900')
            ->assertSee('Europe/Paris');

        $this->get(route('secure.dashboard'))
            ->assertOk()
            ->assertSee('Chrome')
            ->assertSee('Windows')
            ->assertSee('198.51.100.10')
            ->assertSee('1440×900');
    }

    public function test_security_logs_can_be_filtered_by_action_result_and_period(): void
    {
        $administrator = $this->userWithRole('super_admin');
        ActivityLog::create([
            'user_id' => $administrator->id,
            'action' => 'auth.login_failed',
            'description' => 'Échec filtré de connexion.',
            'result' => 'denied',
            'created_at' => now()->subDay(),
        ]);
        ActivityLog::create([
            'user_id' => $administrator->id,
            'action' => 'auth.login_succeeded',
            'description' => 'Connexion réussie à exclure.',
            'result' => 'success',
            'created_at' => now(),
        ]);

        $this->actingAs($administrator)->get(route('security.logs', [
            'action' => 'auth.login_failed',
            'result' => 'denied',
            'from' => now()->subDays(2)->format('Y-m-d'),
            'to' => now()->format('Y-m-d'),
        ]))->assertOk()
            ->assertSee('Échec filtré de connexion.')
            ->assertDontSee('Connexion réussie à exclure.');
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

    public function test_security_alerts_can_be_filtered_by_status_and_severity(): void
    {
        $administrator = $this->userWithRole('super_admin');
        SecurityAlert::create([
            'type' => 'repeated_login_failures',
            'description' => 'Alerte élevée à traiter.',
            'severity' => 'high',
            'status' => 'open',
            'detected_at' => now(),
        ]);
        SecurityAlert::create([
            'type' => 'unusual_login_environment',
            'description' => 'Alerte faible déjà traitée.',
            'severity' => 'low',
            'status' => 'resolved',
            'detected_at' => now()->subHour(),
            'resolved_at' => now(),
        ]);

        $this->actingAs($administrator)->get(route('security.alerts', [
            'status' => 'open',
            'severity' => 'high',
        ]))->assertOk()
            ->assertSee('Alerte élevée à traiter.')
            ->assertDontSee('Alerte faible déjà traitée.');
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

    public function test_user_creation_ignores_a_supplied_role_and_creates_an_inactive_unassigned_account(): void
    {
        $administrator = $this->userWithRole('admin');
        $superAdminRole = Role::where('name', 'super_admin')->firstOrFail();

        $this->actingAs($administrator)->post(route('users.store'), [
            'name' => 'Compte en attente',
            'email' => 'pending-admin@example.test',
            'password' => 'une-phrase-secrete-assez-longue',
            'password_confirmation' => 'une-phrase-secrete-assez-longue',
            'role_id' => $superAdminRole->id,
            'is_active' => true,
        ])->assertRedirect(route('users.index'));

        $user = User::where('email', 'pending-admin@example.test')->firstOrFail();
        $this->assertFalse($user->is_active);
        $this->assertCount(0, $user->roles);
    }

    public function test_administrator_created_account_requires_a_twelve_character_password(): void
    {
        $administrator = $this->userWithRole('admin');

        $this->actingAs($administrator)->post(route('users.store'), [
            'name' => 'Compte court',
            'email' => 'short-password@example.test',
            'password' => 'court',
            'password_confirmation' => 'court',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'short-password@example.test']);
    }

    public function test_administrator_can_assign_a_role_before_activating_an_account(): void
    {
        $administrator = $this->userWithRole('admin');
        $user = User::factory()->create(['is_active' => false]);
        $developerRole = Role::where('name', 'developer')->firstOrFail();

        $this->actingAs($administrator)->get(route('users.index'))->assertOk()->assertSee($user->email);
        $this->get(route('users.edit', $user))->assertOk()->assertSee('name="role_id"', false);
        $this->patch(route('users.toggle', $user))->assertStatus(422);
        $this->assertFalse($user->fresh()->is_active);

        $this->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $developerRole->id,
            'is_active' => true,
        ])->assertRedirect(route('users.index'));

        $this->assertTrue($user->fresh()->hasRole('developer'));
        $this->assertFalse($user->fresh()->is_active);

        $this->patch(route('users.toggle', $user))->assertRedirect();
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_super_administrator_and_administrator_create_unassigned_inactive_accounts(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $administrator = $this->userWithRole('admin');
        $administratorRole = Role::where('name', 'admin')->firstOrFail();
        $developerRole = Role::where('name', 'developer')->firstOrFail();

        $this->actingAs($superAdmin)->post(route('users.store'), [
            'name' => 'Nouvel administrateur',
            'email' => 'nouvel.admin@example.test',
            'password' => 'une-phrase-secrete-assez-longue',
            'password_confirmation' => 'une-phrase-secrete-assez-longue',
            'role_id' => $administratorRole->id,
            'is_active' => true,
        ])->assertRedirect(route('users.index'));

        $this->actingAs($administrator)->post(route('users.store'), [
            'name' => 'Nouvel utilisateur',
            'email' => 'nouvel.employe@example.test',
            'password' => 'une-autre-phrase-secrete',
            'password_confirmation' => 'une-autre-phrase-secrete',
            'role_id' => $developerRole->id,
            'is_active' => true,
        ])->assertRedirect(route('users.index'));

        foreach (['nouvel.admin@example.test', 'nouvel.employe@example.test'] as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertFalse($user->is_active);
            $this->assertCount(0, $user->roles);
        }
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'users.created',
            'resource_type' => 'user',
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

    public function test_user_can_update_profile_information(): void
    {
        $developer = $this->userWithRole('developer');

        $this->actingAs($developer)->put(route('account.update'), [
            'name' => 'Développeur actualisé',
            'email' => 'developer.updated@example.test',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $developer->id,
            'name' => 'Développeur actualisé',
            'email' => 'developer.updated@example.test',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $developer->id,
            'action' => 'profile.updated',
            'result' => 'success',
        ]);
    }

    public function test_user_can_change_password_and_all_sessions_are_revoked(): void
    {
        $developer = $this->userWithRole('developer');
        DB::table('sessions')->insert([
            'id' => 'session-password-change',
            'user_id' => $developer->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($developer)->put(route('account.password.update'), [
            'current_password' => 'incorrect',
            'password' => 'nouveau-mot-de-passe-long',
            'password_confirmation' => 'nouveau-mot-de-passe-long',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'nouveau-mot-de-passe-long',
            'password_confirmation' => 'nouveau-mot-de-passe-long',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertTrue(Hash::check('nouveau-mot-de-passe-long', $developer->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['user_id' => $developer->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $developer->id,
            'action' => 'profile.password_changed',
            'result' => 'success',
        ]);
    }

    public function test_user_can_revoke_only_other_sessions_from_their_account(): void
    {
        config()->set('session.driver', 'database');
        $developer = $this->userWithRole('developer');
        $otherUser = $this->userWithRole('developer');
        $currentSessionId = 'current-test-session';

        DB::table('sessions')->insert([
            [
                'id' => $currentSessionId,
                'user_id' => $developer->id,
                'payload' => 'payload',
                'last_activity' => now()->timestamp,
            ],
            [
                'id' => 'old-developer-session',
                'user_id' => $developer->id,
                'payload' => 'payload',
                'last_activity' => now()->subHour()->timestamp,
            ],
            [
                'id' => 'other-user-session',
                'user_id' => $otherUser->id,
                'payload' => 'payload',
                'last_activity' => now()->timestamp,
            ],
        ]);

        $this->withSession(['_session_test_marker' => true]);
        $this->app['session']->setId($currentSessionId);
        $this->actingAs($developer)->delete(route('sessions.others.revoke'))
            ->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'old-developer-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-user-session', 'user_id' => $otherUser->id]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $developer->id,
            'action' => 'profile.sessions_revoked',
            'result' => 'success',
        ]);
    }

    public function test_database_seeder_initializes_secure_access_roles_without_legacy_shop_tables(): void
    {
        $this->seed();

        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseMissing('roles', ['name' => 'employee']);
        $this->assertFalse(Schema::hasTable('products'));
        $this->assertFalse(Schema::hasTable('clients'));
        $this->assertFalse(Schema::hasTable('orders'));
        $this->assertFalse(Schema::hasTable('order_items'));
        $this->assertDatabaseMissing('users', ['email' => 'admin1@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'client1@example.com']);
    }

    public function test_database_seeder_creates_documented_test_accounts_and_permission_examples(): void
    {
<<<<<<< HEAD
        $this->seed(DatabaseSeeder::class);
=======
        $settings = [
            'SECUREACCESS_SUPERADMIN_NAME' => 'Super administrateur de test',
            'SECUREACCESS_SUPERADMIN_EMAIL' => 'superadmin.seed@example.com',
            'SECUREACCESS_SUPERADMIN_PASSWORD' => 'SuperAdmin-Seed-2026!',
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
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c

        $superAdmin = User::where('email', 'superadmin.test@example.com')->firstOrFail();
        $admin = User::where('email', 'admin.test@example.com')->firstOrFail();
        $developer = User::where('email', 'user.test@example.com')->firstOrFail();
        $manager = User::where('email', 'manager.test@example.com')->firstOrFail();

        $this->assertTrue($superAdmin->hasRole('super_admin'));
        $this->assertTrue(Hash::check('SuperAdmin-Seed-2026!', $superAdmin->password));
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertFalse($admin->hasRole('super_admin'));
        $this->assertTrue(Hash::check('AdminTest2026!', $admin->password));
        $this->assertTrue($developer->hasRole('developer'));
        $this->assertTrue(Hash::check('UserTest2026!', $developer->password));
        $this->assertTrue($manager->hasRole('project_manager'));
        $this->assertTrue(Hash::check('ManagerTest2026!', $manager->password));
        $this->assertDatabaseMissing('users', ['email' => 'employee.test@example.com']);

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
