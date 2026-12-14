<?php

namespace App\Support;

final class UiLabels
{
    private const ACTIVITY_ACTIONS = [
        'auth.login_succeeded' => 'Connexion réussie',
        'auth.login_failed' => 'Échec de connexion',
        'auth.login_throttled' => 'Tentative bloquée par limitation',
        'auth.logout' => 'Déconnexion',
        'auth.password_reset' => 'Réinitialisation du mot de passe',
        'auth.password_changed' => 'Modification du mot de passe',
        'authorization.denied' => 'Accès refusé',
        'authorization.inactive_account' => 'Accès refusé (compte désactivé)',
        'authorization.unassigned_account' => 'Accès refusé (compte sans rôle)',
        'users.created' => 'Création de compte utilisateur',
        'users.updated' => 'Modification de compte utilisateur',
        'users.status_changed' => 'Changement de statut utilisateur',
        'roles.created' => 'Création de rôle',
        'roles.updated' => 'Modification de rôle',
        'roles.deleted' => 'Suppression de rôle',
        'permissions.created' => 'Création de permission',
        'permissions.updated' => 'Modification de permission',
        'permissions.deleted' => 'Suppression de permission',
        'profile.updated' => 'Mise à jour du profil',
        'profile.email_changed' => 'Changement d’adresse e-mail',
        'profile.password_changed' => 'Modification du mot de passe',
        'profile.sessions_revoked' => 'Fermeture des autres sessions',
        'sessions.revoked' => 'Fermeture d’une session à distance',
        'sessions.revoked_others' => 'Déconnexion des autres appareils',
        'projects.created' => 'Création de projet',
        'projects.updated' => 'Modification de projet',
        'projects.developers_assigned' => 'Mise à jour de l’équipe projet',
        'tasks.created' => 'Création de tâche',
        'tasks.status_updated' => 'Mise à jour du statut d’une tâche',
        'security.alert_resolved' => 'Résolution d’alerte de sécurité',
        'security.settings_updated' => 'Mise à jour des paramètres de sécurité',
    ];

    private const ALERT_TYPES = [
        'repeated_login_failures' => 'Échecs de connexion répétés',
        'unusual_login_environment' => 'Environnement de connexion inhabituel',
    ];

    private const ALERT_SEVERITIES = [
        'low' => 'Faible',
        'medium' => 'Moyenne',
        'high' => 'Élevée',
        'critical' => 'Critique',
    ];

    private const ALERT_STATUSES = [
        'open' => 'À traiter',
        'resolved' => 'Traitée',
    ];

    private const PROJECT_STATUSES = [
        'active' => 'En cours',
        'on_hold' => 'En attente',
        'completed' => 'Terminé',
    ];

    private const TASK_STATUSES = [
        'todo' => 'À faire',
        'in_progress' => 'En cours',
        'blocked' => 'En attente',
        'done' => 'Terminée',
    ];

    private const PERMISSION_MODULES = [
        'dashboard' => 'Tableau de bord',
        'profile' => 'Profil',
        'sessions' => 'Sessions',
        'users' => 'Utilisateurs',
        'roles' => 'Rôles',
        'permissions' => 'Permissions',
        'security' => 'Sécurité',
        'projects' => 'Projets',
        'tasks' => 'Tâches',
    ];

    private const LANGUAGES = [
        'fr' => 'Français',
        'en' => 'Anglais',
        'es' => 'Espagnol',
        'de' => 'Allemand',
        'it' => 'Italien',
        'pt' => 'Portugais',
        'ar' => 'Arabe',
        'nl' => 'Néerlandais',
    ];

    public static function activityActions(): array
    {
        return self::ACTIVITY_ACTIONS;
    }

    public static function activityAction(?string $action): string
    {
        if (! $action) {
            return 'Événement système';
        }

        if (isset(self::ACTIVITY_ACTIONS[$action])) {
            return self::ACTIVITY_ACTIONS[$action];
        }

        return ucfirst(str_replace(['.', '_'], ' ', $action));
    }

    public static function activityResult(?string $result): string
    {
        return match ($result) {
            'denied' => 'Refusé',
            'success' => 'Succès',
            default => 'Enregistré',
        };
    }

    public static function alertType(?string $type): string
    {
        if (! $type) {
            return 'Alerte de sécurité';
        }

        return self::ALERT_TYPES[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }

    public static function alertSeverities(): array
    {
        return self::ALERT_SEVERITIES;
    }

    public static function alertSeverity(?string $severity): string
    {
        return self::ALERT_SEVERITIES[$severity ?? ''] ?? 'Inconnue';
    }

    public static function alertStatuses(): array
    {
        return self::ALERT_STATUSES;
    }

    public static function alertStatus(?string $status): string
    {
        return self::ALERT_STATUSES[$status ?? ''] ?? 'Inconnu';
    }

    public static function projectStatuses(): array
    {
        return self::PROJECT_STATUSES;
    }

    public static function projectStatus(?string $status): string
    {
        return self::PROJECT_STATUSES[$status ?? ''] ?? 'Inconnu';
    }

    public static function taskStatuses(): array
    {
        return self::TASK_STATUSES;
    }

    public static function taskStatus(?string $status): string
    {
        return self::TASK_STATUSES[$status ?? ''] ?? 'Inconnu';
    }

    public static function permissionModule(?string $module): string
    {
        if (! $module) {
            return 'Général';
        }

        return self::PERMISSION_MODULES[$module] ?? ucfirst(str_replace(['_', '-'], ' ', $module));
    }

    public static function browserName(?string $userAgent): string
    {
        $ua = (string) $userAgent;
        $browsers = [
            'Edge' => '/Edg(?:e|A|iOS)?\//i',
            'Opera' => '/(?:OPR|Opera)\//i',
            'Firefox' => '/(?:Firefox|FxiOS)\//i',
            'Chrome' => '/(?:Chrome|CriOS)\//i',
            'Safari' => '/Safari\//i',
        ];

        foreach ($browsers as $browser => $pattern) {
            if (preg_match($pattern, $ua) === 1) {
                return $browser;
            }
        }

        return $ua === '' ? 'Navigateur inconnu' : 'Autre navigateur';
    }

    public static function operatingSystemName(?string $userAgent): string
    {
        $ua = (string) $userAgent;
        $systems = [
            'Windows' => '/Windows NT/i',
            'Android' => '/Android/i',
            'iOS' => '/(?:iPhone|iPad|iPod)/i',
            'macOS' => '/Mac OS X/i',
            'Linux' => '/Linux/i',
        ];

        foreach ($systems as $system => $pattern) {
            if (preg_match($pattern, $ua) === 1) {
                return $system;
            }
        }

        return $ua === '' ? 'Système inconnu' : 'Autre système';
    }

    public static function languageName(?string $acceptedLanguage): ?string
    {
        if (! $acceptedLanguage) {
            return null;
        }

        $primary = trim(explode(',', $acceptedLanguage)[0] ?? '');
        $primary = trim(explode(';', $primary)[0] ?? '');
        if ($primary === '' || $primary === '*') {
            return null;
        }

        $parts = preg_split('/[-_]/', $primary);
        $langCode = strtolower($parts[0] ?? '');
        $regionCode = strtoupper($parts[1] ?? '');

        $label = self::LANGUAGES[$langCode] ?? strtoupper($langCode);

        return $regionCode !== '' ? "$label ($regionCode)" : $label;
    }
}
