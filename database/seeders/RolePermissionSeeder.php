<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            'dashboard.view' => ['Consulter le tableau de bord', 'dashboard'],
            'profile.update' => ['Modifier son profil', 'profile'],
            'sessions.read' => ['Consulter ses sessions', 'sessions'],
            'users.read' => ['Consulter les utilisateurs', 'users'],
            'users.create' => ['Créer des utilisateurs', 'users'],
            'users.update' => ['Modifier les utilisateurs', 'users'],
            'users.toggle' => ['Activer ou désactiver des comptes', 'users'],
            'roles.manage' => ['Gérer les rôles', 'roles'],
            'permissions.manage' => ['Gérer les permissions', 'permissions'],
            'security_logs.read' => ['Consulter les journaux de sécurité', 'security'],
            'security_alerts.read' => ['Consulter les alertes de sécurité', 'security'],
            'security_alerts.resolve' => ['Traiter les alertes de sécurité', 'security'],
            'security.settings' => ['Configurer la sécurité', 'security'],
            'projects.create' => ['Créer des projets', 'projects'],
            'projects.read' => ['Consulter les projets autorisés', 'projects'],
            'projects.update' => ['Modifier ses projets', 'projects'],
            'projects.assign' => ['Affecter des développeurs', 'projects'],
            'tasks.create' => ['Créer des tâches', 'tasks'],
            'tasks.read' => ['Consulter les tâches autorisées', 'tasks'],
            'tasks.assign' => ['Affecter des tâches', 'tasks'],
            'tasks.update_status' => ['Modifier le statut de ses tâches', 'tasks'],
        ];

        $permissions = [];
        foreach ($definitions as $name => [$description, $module]) {
            $permissions[$name] = Permission::firstOrCreate(
                ['name' => $name],
                ['description' => $description, 'module' => $module]
            );
        }

        $roleDefinitions = [
            'super_admin' => [
                'label' => 'Super administrateur',
                'description' => 'Accès global à l’application et à sa configuration.',
                'permissions' => array_keys($definitions),
            ],
            'admin' => [
                'label' => 'Administrateur',
                'description' => 'Gestion des utilisateurs autorisés et consultation de la sécurité.',
                'permissions' => [
                    'dashboard.view', 'profile.update', 'sessions.read',
                    'users.read', 'users.create', 'users.update', 'users.toggle',
                    'security_logs.read', 'security_alerts.read',
                ],
            ],
            'project_manager' => [
                'label' => 'Responsable Projet',
                'description' => 'Gestion de ses projets, de leurs membres et de leurs tâches.',
                'permissions' => [
                    'dashboard.view', 'profile.update', 'sessions.read',
                    'projects.create', 'projects.read', 'projects.update', 'projects.assign',
                    'tasks.create', 'tasks.read', 'tasks.assign', 'tasks.update_status',
                ],
            ],
            'developer' => [
                'label' => 'Développeur',
                'description' => 'Consultation de ses projets et mise à jour de ses tâches.',
                'permissions' => [
                    'dashboard.view', 'profile.update', 'sessions.read',
                    'projects.read', 'tasks.read', 'tasks.update_status',
                ],
            ],
        ];

        foreach ($roleDefinitions as $name => $definition) {
            $role = Role::firstOrCreate(
                ['name' => $name],
                [
                    'label' => $definition['label'],
                    'description' => $definition['description'],
                    'is_system' => true,
                ]
            );
            if ($role->wasRecentlyCreated) {
                $role->permissions()->sync(
                    array_map(fn (string $permission) => $permissions[$permission]->id, $definition['permissions'])
                );
            }
        }

        $employeeRole = Role::where('name', 'employee')->first();
        if ($employeeRole) {
            $employeeRole->users()->get()->each->update(['is_active' => false]);
            $employeeRole->users()->detach();
            $employeeRole->permissions()->detach();
            $employeeRole->delete();
        }
    }
}
