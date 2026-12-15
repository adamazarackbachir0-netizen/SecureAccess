@extends('layouts.app')

@section('title', 'Tableau de bord | SecureAccess')

@section('content')
    <div class="heading-row">
        <div>
            <p class="eyebrow">Espace sécurisé</p>
            <h1 class="page-heading">Bonjour, {{ auth()->user()->name }}</h1>
            <p class="page-description">Vue d’ensemble des informations correspondant à vos autorisations.</p>
        </div>
        @if (auth()->user()->hasPermission('users.create'))
            <a class="button button-dark" href="{{ route('users.create') }}">Créer un compte</a>
        @elseif (auth()->user()->hasPermission('projects.create'))
            <a class="button button-dark" href="{{ route('projects.create') }}">Créer un projet</a>
        @endif
    </div>

    @if ($isSuperAdmin)
        <div class="admin-grid">
            @foreach ([
                ['Utilisateurs', $metrics['users'], ''],
                ['Administrateurs', $metrics['admins'], ''],
                ['Rôles', $metrics['roles'], 'metric-neutral'],
                ['Connexions réussies', $metrics['logins'], 'metric-success'],
                ['Tentatives échouées', $metrics['failed_logins'], 'metric-warning'],
                ['Alertes ouvertes', $metrics['alerts'], 'metric-danger'],
            ] as [$label, $value, $tone])
                <article class="metric-card {{ $tone }}"><p class="metric-label">{{ $label }}</p><p class="metric-value">{{ number_format($value) }}</p></article>
            @endforeach
        </div>
        <div class="section-topline section-spaced">
            <h2 class="section-heading">Surveillance</h2>
            <a class="nav-login" href="{{ route('security.settings') }}">Paramètres de sécurité</a>
        </div>
    @elseif (auth()->user()->hasRole('admin'))
        <div class="admin-grid">
<<<<<<< HEAD
            <article class="metric-card"><p class="metric-label">Employés</p><p class="metric-value">{{ number_format($metrics['employees'] ?? 0) }}</p></article>
            <article class="metric-card metric-success"><p class="metric-label">Comptes actifs</p><p class="metric-value">{{ number_format($metrics['active_users'] ?? 0) }}</p></article>
            <article class="metric-card metric-warning"><p class="metric-label">Comptes désactivés</p><p class="metric-value">{{ number_format($metrics['inactive_users'] ?? 0) }}</p></article>
=======
            <article class="metric-card"><p class="metric-label">Utilisateurs métier</p><p class="metric-value">{{ number_format($metrics['business_users'] ?? 0) }}</p></article>
            <article class="metric-card"><p class="metric-label">Comptes actifs</p><p class="metric-value">{{ number_format($metrics['active_users'] ?? 0) }}</p></article>
            <article class="metric-card"><p class="metric-label">Comptes désactivés</p><p class="metric-value">{{ number_format($metrics['inactive_users'] ?? 0) }}</p></article>
>>>>>>> 5b507c8b937dbc38a0e2e3aa45b897e2d7b6d1cb
        </div>
    @elseif ($isProjectManager || $isDeveloper)
        <div class="admin-grid">
            <article class="metric-card"><p class="metric-label">Projets autorisés</p><p class="metric-value">{{ number_format($metrics['projects']) }}</p></article>
            <article class="metric-card"><p class="metric-label">Tâches</p><p class="metric-value">{{ number_format($metrics['tasks']) }}</p></article>
            <article class="metric-card metric-warning"><p class="metric-label">En cours</p><p class="metric-value">{{ number_format($metrics['in_progress']) }}</p></article>
            <article class="metric-card metric-success"><p class="metric-label">Terminées</p><p class="metric-value">{{ number_format($metrics['done']) }}</p></article>
        </div>
    @else
        <div class="empty-state">Aucun indicateur n’est disponible pour votre rôle.</div>
    @endif

    <div class="section-topline section-spaced">
        <h2 class="section-heading">Activités récentes autorisées</h2>
        @if (auth()->user()->hasPermission('security_logs.read'))
            <a class="nav-login" href="{{ route('security.logs') }}">Tous les journaux</a>
        @endif
    </div>
    <div class="data-list">
        @forelse ($activities as $activity)
            <div class="data-list-row">
                <div>
                    <div class="data-list-main">{{ $activity->description }}</div>
                    <div class="data-list-sub">{{ $activity->user?->name ?? 'Système' }} · {{ $activity->created_at?->format('d/m/Y H:i') }} · IP {{ $activity->ip_address ?? 'indisponible' }}</div>
                    @if ($activity->user_agent)
                        <div class="data-list-sub">{{ $activity->browserName() }} · {{ $activity->operatingSystemName() }}
                            @if ($activity->user_fingerprint && isset($activity->user_fingerprint['screen_width'], $activity->user_fingerprint['screen_height']))
                                · {{ $activity->user_fingerprint['screen_width'] }}×{{ $activity->user_fingerprint['screen_height'] }}
                            @endif
                        </div>
                    @endif
                </div>
                <span class="stock-tag {{ $activity->result === 'denied' ? 'low' : '' }}">{{ $activity->result === 'denied' ? 'REFUSÉ' : 'OK' }}</span>
            </div>
        @empty
            <div class="empty-state">Aucune activité à afficher.</div>
        @endforelse
    </div>
@endsection
