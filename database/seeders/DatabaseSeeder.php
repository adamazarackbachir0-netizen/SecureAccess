<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $testAccounts = $this->seedTestAccounts();
        $this->seedTestProjects($testAccounts);

        $superAdminEmail = trim((string) env('SECUREACCESS_SUPERADMIN_EMAIL'));
        $superAdminName = trim((string) env('SECUREACCESS_SUPERADMIN_NAME'));
        $superAdminPassword = (string) env('SECUREACCESS_SUPERADMIN_PASSWORD');
        if ($superAdminEmail !== '' || $superAdminName !== '' || $superAdminPassword !== '') {
            if (
                $superAdminEmail === ''
                || $superAdminName === ''
                || filter_var($superAdminEmail, FILTER_VALIDATE_EMAIL) === false
                || strlen($superAdminPassword) < 12
            ) {
                throw new \InvalidArgumentException('Les variables du Super administrateur doivent contenir un nom, un e-mail valide et un mot de passe de 12 caractères minimum.');
            }

            $superAdmin = User::firstOrCreate(
                ['email' => $superAdminEmail],
                [
                    'name' => $superAdminName,
                    'password' => Hash::make($superAdminPassword),
                    'is_active' => true,
                ]
            );
            $superAdmin->roles()->syncWithoutDetaching([Role::where('name', 'super_admin')->firstOrFail()->id]);
        }
    }

    private function seedTestAccounts(): array
    {
        $accounts = [
            [
                'name' => trim((string) env('SECUREACCESS_TEST_ADMIN_NAME')),
                'email' => trim((string) env('SECUREACCESS_TEST_ADMIN_EMAIL')),
                'password' => (string) env('SECUREACCESS_TEST_ADMIN_PASSWORD'),
                'role' => 'admin',
            ],
            [
                'name' => trim((string) env('SECUREACCESS_TEST_USER_NAME')),
                'email' => trim((string) env('SECUREACCESS_TEST_USER_EMAIL')),
                'password' => (string) env('SECUREACCESS_TEST_USER_PASSWORD'),
                'role' => 'developer',
            ],
            [
                'name' => trim((string) env('SECUREACCESS_TEST_MANAGER_NAME')),
                'email' => trim((string) env('SECUREACCESS_TEST_MANAGER_EMAIL')),
                'password' => (string) env('SECUREACCESS_TEST_MANAGER_PASSWORD'),
                'role' => 'project_manager',
            ],
        ];

        $hasConfiguration = false;
        foreach ($accounts as $account) {
            $hasConfiguration = $hasConfiguration
                || $account['name'] !== ''
                || $account['email'] !== ''
                || $account['password'] !== '';
        }

        if (! $hasConfiguration) {
            return [];
        }

        if (! app()->environment(['local', 'testing'])) {
            throw new \InvalidArgumentException('Les comptes de test SecureAccess ne peuvent être créés qu’en environnement local ou de test.');
        }

        foreach ($accounts as $account) {
            if (
                $account['name'] === ''
                || filter_var($account['email'], FILTER_VALIDATE_EMAIL) === false
                || strlen($account['password']) < 12
            ) {
                throw new \InvalidArgumentException('Chaque compte de test doit avoir un nom, un e-mail valide et un mot de passe de 12 caractères minimum.');
            }
        }

        $emails = array_map(fn (array $account) => strtolower($account['email']), $accounts);
        if (count(array_unique($emails)) !== count($emails)) {
            throw new \InvalidArgumentException('Les e-mails des comptes de test doivent être différents.');
        }

        $users = [];
        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'is_active' => true,
                ]
            );
            $user->roles()->sync([Role::where('name', $account['role'])->firstOrFail()->id]);
            $users[$account['role']] = $user;
        }

        return $users;
    }

    private function seedTestProjects(array $users): void
    {
        if ($users === []) {
            return;
        }

        $developer = $users['developer'];
        $manager = $users['project_manager'];
        $examples = [
            [
                'name' => 'Projet partagé - test permissions',
                'description' => 'Projet visible par le développeur affecté et administrable par le responsable.',
                'status' => 'active',
                'start_date' => now()->subDays(10)->toDateString(),
                'end_date' => now()->addDays(20)->toDateString(),
                'shared' => true,
                'tasks' => [
                    [
                        'title' => 'Tâche affectée au développeur',
                        'description' => 'Le développeur peut consulter cette tâche et modifier son statut.',
                        'assigned_user_id' => $developer->id,
                        'status' => 'todo',
                        'due_date' => now()->addDays(7)->toDateString(),
                    ],
                    [
                        'title' => 'Tâche non affectée',
                        'description' => 'Le développeur ne peut pas modifier le statut de cette tâche.',
                        'assigned_user_id' => null,
                        'status' => 'todo',
                        'due_date' => now()->addDays(14)->toDateString(),
                    ],
                ],
            ],
            [
                'name' => 'Projet privé - test permissions',
                'description' => 'Visible par le responsable uniquement, car aucun développeur n’est affecté.',
                'status' => 'on_hold',
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date' => now()->addDays(25)->toDateString(),
                'shared' => false,
                'tasks' => [],
            ],
            [
                'name' => 'Projet terminé - test permissions',
                'description' => 'Projet terminé partagé avec le développeur affecté.',
                'status' => 'completed',
                'start_date' => now()->subDays(30)->toDateString(),
                'end_date' => now()->subDays(2)->toDateString(),
                'shared' => true,
                'tasks' => [
                    [
                        'title' => 'Vérifications terminées',
                        'description' => 'Tâche terminée affectée au développeur.',
                        'assigned_user_id' => $developer->id,
                        'status' => 'done',
                        'due_date' => now()->subDays(2)->toDateString(),
                    ],
                ],
            ],
        ];

        foreach ($examples as $example) {
            $project = Project::updateOrCreate(
                ['name' => $example['name']],
                [
                    'description' => $example['description'],
                    'status' => $example['status'],
                    'responsible_user_id' => $manager->id,
                    'start_date' => $example['start_date'],
                    'end_date' => $example['end_date'],
                ]
            );
            $project->developers()->sync($example['shared'] ? [$developer->id] : []);

            foreach ($example['tasks'] as $task) {
                $project->tasks()->updateOrCreate(
                    ['title' => $task['title']],
                    [
                        'description' => $task['description'],
                        'assigned_user_id' => $task['assigned_user_id'],
                        'status' => $task['status'],
                        'due_date' => $task['due_date'],
                    ]
                );
            }
        }
    }
}
