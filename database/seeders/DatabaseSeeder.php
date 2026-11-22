<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    private const TEST_ACCOUNTS = [
        [
            'name' => 'Super administrateur de test',
            'email' => 'superadmin.test@example.com',
            'password' => 'SuperA8!',
            'role' => 'super_admin',
        ],
        [
            'name' => 'Administrateur de test',
            'email' => 'admin.test@example.com',
            'password' => 'AdminTest2026!',
            'role' => 'admin',
        ],
        [
            'name' => 'Utilisateur de test',
            'email' => 'user.test@example.com',
            'password' => 'UserTest2026!',
            'role' => 'developer',
        ],
        [
            'name' => 'Responsable Projet de test',
            'email' => 'manager.test@example.com',
            'password' => 'ManagerTest2026!',
            'role' => 'project_manager',
        ],
        [
            'name' => 'Employé de test',
            'email' => 'employee.test@example.com',
            'password' => 'EmployeeTest2026!',
            'role' => 'employee',
        ],
    ];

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
                || strlen($superAdminPassword) < 8
            ) {
                throw new \InvalidArgumentException('Les variables du Super administrateur doivent contenir un nom, un e-mail valide et un mot de passe de 8 caractères minimum.');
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
        if (! app()->environment(['local', 'testing'])) {
            return [];
        }

        $users = [];
        foreach (self::TEST_ACCOUNTS as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'is_active' => true,
                ]
            );
            $role = Role::where('name', $account['role'])->firstOrFail();
            $user->roles()->sync([$role->id]);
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
