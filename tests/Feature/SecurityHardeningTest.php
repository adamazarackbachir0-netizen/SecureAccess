<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    // ---------- 1. Rôles : pas d'élévation de privilèges ----------

    public function test_admin_with_roles_manage_cannot_edit_the_super_admin_role(): void
    {
        $admin = $this->adminWithRolesManage();
        $role = Role::where('name', 'super_admin')->first();

        $this->actingAs($admin)->get(route('roles.edit', $role))->assertForbidden();
        $this->actingAs($admin)->put(route('roles.update', $role), ['label' => 'x', 'permissions' => []])->assertForbidden();
        $this->assertTrue($role->permissions()->exists());
    }

    public function test_admin_cannot_edit_his_own_role(): void
    {
        $admin = $this->adminWithRolesManage();
        $role = Role::where('name', 'admin')->first();

        $this->actingAs($admin)->get(route('roles.edit', $role))->assertForbidden();
    }

    public function test_admin_cannot_grant_a_permission_he_does_not_have(): void
    {
        $admin = $this->adminWithRolesManage();
        $role = Role::where('name', 'developer')->first();
        $permission = Permission::where('name', 'security.settings')->first();

        $this->actingAs($admin)->put(route('roles.update', $role), [
            'label' => $role->label,
            'permissions' => [$permission->id],
        ])->assertForbidden();

        $this->assertFalse($role->permissions()->whereKey($permission->id)->exists());
    }

    public function test_admin_can_grant_a_permission_he_has(): void
    {
        $admin = $this->adminWithRolesManage();
        $role = Role::where('name', 'developer')->first();
        $permission = Permission::where('name', 'dashboard.view')->first();

        $this->actingAs($admin)->put(route('roles.update', $role), [
            'label' => $role->label,
            'permissions' => [$permission->id],
        ])->assertRedirect(route('roles.index'));
    }

    // ---------- 2. Profil : e-mail et mot de passe ----------

    public function test_changing_email_requires_the_current_password(): void
    {
        $user = $this->userWithRole('developer', ['password' => 'Phrase-secrete-actuelle']);

        $this->actingAs($user)->from('/account')->put('/account', [
            'name' => $user->name,
            'email' => 'pirate@example.test',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->from('/account')->put('/account', [
            'name' => $user->name,
            'email' => 'pirate@example.test',
            'current_password' => 'mauvais-mot-de-passe',
        ])->assertSessionHasErrors('current_password');

        $this->assertNotSame('pirate@example.test', $user->fresh()->email);

        $this->actingAs($user)->from('/account')->put('/account', [
            'name' => $user->name,
            'email' => 'Nouvelle.Adresse@Example.test',
            'current_password' => 'Phrase-secrete-actuelle',
        ])->assertSessionHasNoErrors();

        $this->assertSame('nouvelle.adresse@example.test', $user->fresh()->email);
        $this->assertDatabaseHas('activity_logs', ['action' => 'profile.email_changed']);
    }

    public function test_changing_only_the_name_does_not_require_the_password(): void
    {
        $user = $this->userWithRole('developer');

        $this->actingAs($user)->from('/account')->put('/account', [
            'name' => 'Nouveau nom',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nouveau nom', $user->fresh()->name);
    }

    public function test_password_change_checks_the_current_password_and_closes_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->userWithRole('developer', ['password' => 'Ancienne-phrase-secrete']);
        $this->insertSession('autre-appareil-session-id-0000000000000', $user->id);

        $this->actingAs($user)->from('/account')->put('/account/password', [
            'current_password' => 'pas-le-bon',
            'password' => 'Nouvelle-phrase-secrete',
            'password_confirmation' => 'Nouvelle-phrase-secrete',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->from('/account')->put('/account/password', [
            'current_password' => 'Ancienne-phrase-secrete',
            'password' => 'court',
            'password_confirmation' => 'court',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->from('/account')->put('/account/password', [
            'current_password' => 'Ancienne-phrase-secrete',
            'password' => 'Nouvelle-phrase-secrete',
            'password_confirmation' => 'Nouvelle-phrase-secrete',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Nouvelle-phrase-secrete', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'autre-appareil-session-id-0000000000000']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.password_changed']);
    }

    // ---------- 3. Sessions ----------

    public function test_sessions_page_never_shows_raw_session_ids(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->userWithRole('developer');
        $this->insertSession('identifiant-secret-de-session-0000000000', $user->id);

        $this->actingAs($user)->get('/sessions')
            ->assertOk()
            ->assertDontSee('identifiant-secret-de-session-0000000000')
            ->assertSee(hash('sha256', 'identifiant-secret-de-session-0000000000'));
    }

    public function test_a_user_can_close_one_of_his_sessions_but_not_another_users_session(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->userWithRole('developer');
        $other = $this->userWithRole('developer');
        $this->insertSession('session-de-mon-telephone-00000000000000', $user->id);
        $this->insertSession('session-d-un-autre-utilisateur-000000000', $other->id);

        $this->actingAs($user)
            ->delete('/sessions/'.hash('sha256', 'session-d-un-autre-utilisateur-000000000'))
            ->assertNotFound();
        $this->assertDatabaseHas('sessions', ['id' => 'session-d-un-autre-utilisateur-000000000']);

        $this->actingAs($user)
            ->delete('/sessions/'.hash('sha256', 'session-de-mon-telephone-00000000000000'))
            ->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => 'session-de-mon-telephone-00000000000000']);
    }

    public function test_logging_out_other_devices_requires_the_password(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->userWithRole('developer', ['password' => 'Phrase-secrete-actuelle']);
        $this->insertSession('session-ordinateur-bureau-0000000000000', $user->id);

        $this->actingAs($user)->from('/sessions')->delete('/sessions/others', ['current_password' => 'faux'])
            ->assertSessionHasErrors('current_password');
        $this->assertDatabaseHas('sessions', ['id' => 'session-ordinateur-bureau-0000000000000']);

        $this->actingAs($user)->from('/sessions')->delete('/sessions/others', ['current_password' => 'Phrase-secrete-actuelle'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => 'session-ordinateur-bureau-0000000000000']);
    }

    // ---------- 4. Limitation des requêtes ----------

    public function test_public_forms_are_rate_limited_per_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => "test$i@example.test"])->assertRedirect();
        }

        $this->post('/forgot-password', ['email' => 'test6@example.test'])->assertStatus(429);
    }

    public function test_login_has_a_global_limit_per_ip_against_password_spraying(): void
    {
        $this->seed(RolePermissionSeeder::class);

        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', ['email' => "victime$i@example.test", 'password' => 'Ete2026!'])->assertStatus(302);
        }

        $this->post('/login', ['email' => 'victime21@example.test', 'password' => 'Ete2026!'])->assertStatus(429);
    }

    public function test_all_password_rules_require_12_characters(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)->from('/users/create')->post('/users', [
            'name' => 'Compte faible',
            'email' => 'faible@example.test',
            'password' => 'court123',
            'password_confirmation' => 'court123',
            'role_id' => Role::where('name', 'developer')->value('id'),
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'faible@example.test']);
    }

    // ---------- 5. Structure ----------

    public function test_logged_in_users_are_redirected_away_from_login_and_register(): void
    {
        $user = $this->userWithRole('developer');

        $this->actingAs($user)->get('/login')->assertRedirect('/');
        $this->actingAs($user)->get('/register')->assertRedirect('/');
    }

    public function test_registration_does_not_create_roles_at_runtime(): void
    {
        $this->post('/register', [
            'name' => 'Employé',
            'email' => 'employe@example.test',
            'password' => 'phrase-secrete-longue',
            'password_confirmation' => 'phrase-secrete-longue',
        ])->assertRedirect(route('login'));

        $this->assertSame(0, Role::count());
        $user = User::where('email', 'employe@example.test')->firstOrFail();
        $this->assertFalse($user->is_active);
        $this->assertCount(0, $user->roles);
    }

    public function test_security_headers_are_sent(): void
    {
        config(['app.debug' => false]);

        $response = $this->get('/login')->assertOk();

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("script-src 'self'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_views_contain_no_inline_event_handlers_blocked_by_the_csp(): void
    {
        $files = glob(resource_path('views/{,*/}*.blade.php'), GLOB_BRACE);

        foreach ($files as $file) {
            if (str_ends_with($file, 'welcome.blade.php')) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/i', file_get_contents($file), $file);
        }
    }

    // ---------- Outils ----------

    private function adminWithRolesManage(): User
    {
        $admin = $this->userWithRole('admin');
        Role::where('name', 'admin')->first()
            ->permissions()
            ->attach(Permission::where('name', 'roles.manage')->value('id'));

        return $admin;
    }

    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(array_merge(['is_active' => true], $attributes));
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    private function insertSession(string $id, int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '203.0.113.10',
            'user_agent' => 'Navigateur de test',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => now()->timestamp,
        ]);
    }
}
