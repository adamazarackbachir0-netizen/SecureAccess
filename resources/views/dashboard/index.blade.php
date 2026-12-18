@extends('layouts.app')

@section('title', 'Tableau de bord | SecureAccess')

@section('content')
    <div class="heading-row">
        <div>
            <p class="eyebrow">Espace sécurisé</p>
            <h1 class="page-heading">Bonjour, {{ auth()->user()->name }}</h1>
            <p class="page-description">Vue d’ensemble des informations correspondant à vos autorisations</p>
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
                ['Utilisateurs', $metrics['users'], 'fa-solid fa-users', 'blue'],
                ['Administrateurs', $metrics['admins'], 'fa-solid fa-shield-halved', 'blue'],
                ['Rôles', $metrics['roles'], 'fa-solid fa-key', 'violet'],
                ['Connexions réussies', $metrics['logins'], 'fa-solid fa-arrow-right-to-bracket', 'green'],
                ['Tentatives échouées', $metrics['failed_logins'], 'fa-solid fa-triangle-exclamation', 'yellow'],
                ['Alertes ouvertes', $metrics['alerts'], 'fa-solid fa-bell', 'red'],
            ] as [$label, $value, $icon, $tone])
                <article class="metric-card metric-card-rich">
                    <span class="metric-icon tone-{{ $tone }}"><i class="{{ $icon }}" aria-hidden="true"></i></span>
                    <div><p class="metric-label">{{ $label }}</p><p class="metric-value">{{ number_format($value) }}</p></div>
                    <span class="metric-trend">{{ $loop->iteration <= 3 ? 'Vue globale' : 'Activité récente' }}</span>
                </article>
            @endforeach
        </div>
        <div class="dashboard-analysis section-spaced">
            <section class="panel analysis-panel">
                <div class="section-topline">
                    <h2 class="section-heading">Sécurité &amp; trafic des accès</h2>
                    <span>Vue actuelle</span>
                </div>
                @php
                    $chartTotal = max(1, (int) $metrics['logins'] + (int) $metrics['failed_logins'] + (int) $metrics['alerts']);
                @endphp
                <div class="mini-chart" aria-label="Répartition des connexions, échecs et alertes">
                    <div class="chart-grid"></div>
                    <div class="chart-bars">
                        <div class="chart-column">
                            <span class="chart-bar blue" style="height: {{ max(12, ((int) $metrics['logins'] / $chartTotal) * 100) }}%"></span>
                            <small>Connexions</small>
                        </div>
                        <div class="chart-column">
                            <span class="chart-bar red" style="height: {{ max(12, ((int) $metrics['failed_logins'] / $chartTotal) * 100) }}%"></span>
                            <small>Échecs</small>
                        </div>
                        <div class="chart-column">
                            <span class="chart-bar violet" style="height: {{ max(12, ((int) $metrics['alerts'] / $chartTotal) * 100) }}%"></span>
                            <small>Alertes</small>
                        </div>
                    </div>
                </div>
            </section>
            <section class="panel access-state">
                <h2 class="section-heading">État des accès</h2>
                <p class="page-description">Indicateurs essentiels du périmètre actuel</p>
                <div class="access-check"><i class="fa-solid fa-check" aria-hidden="true"></i><span>Rôles configurés</span><strong>{{ number_format($metrics['roles']) }}</strong></div>
                <div class="access-check"><i class="fa-solid fa-check" aria-hidden="true"></i><span>Administrateurs actifs</span><strong>{{ number_format($metrics['admins']) }}</strong></div>
                <div class="access-check"><i class="fa-solid fa-check" aria-hidden="true"></i><span>Alertes à traiter</span><strong>{{ number_format($metrics['alerts']) }}</strong></div>
            </section>
        </div>
        <div class="section-topline section-spaced">
            <h2 class="section-heading">Surveillance</h2>
            <a class="nav-login" href="{{ route('security.settings') }}">Paramètres de sécurité</a>
        </div>
    @elseif (auth()->user()->hasRole('admin'))
        <div class="admin-grid">
            <article class="metric-card"><p class="metric-label">Utilisateurs métier</p><p class="metric-value">{{ number_format($metrics['business_users'] ?? 0) }}</p></article>
            <article class="metric-card"><p class="metric-label">Comptes actifs</p><p class="metric-value">{{ number_format($metrics['active_users'] ?? 0) }}</p></article>
            <article class="metric-card"><p class="metric-label">Comptes désactivés</p><p class="metric-value">{{ number_format($metrics['inactive_users'] ?? 0) }}</p></article>
        </div>
    @elseif ($isProjectManager || $isDeveloper)
        <div class="admin-grid">
            <article class="metric-card"><p class="metric-label">Projets autorisés</p><p class="metric-value">{{ number_format($metrics['projects']) }}</p></article>
            <article class="metric-card"><p class="metric-label">Tâches</p><p class="metric-value">{{ number_format($metrics['tasks']) }}</p></article>
            <article class="metric-card"><p class="metric-label">En cours</p><p class="metric-value">{{ number_format($metrics['in_progress']) }}</p></article>
            <article class="metric-card"><p class="metric-label">Terminées</p><p class="metric-value">{{ number_format($metrics['done']) }}</p></article>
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
                <div class="data-list-content">
                    <div class="data-list-main">{{ $activity->description }}</div>
                    <div class="data-list-sub">{{ $activity->user?->name ?? 'Système' }} · {{ \App\Support\UiLabels::activityAction($activity->action) }} · {{ $activity->created_at?->format('d/m/Y H:i') }} · IP {{ $activity->ip_address ?? 'indisponible' }}</div>
                    @if ($activity->user_agent)
                        <div class="data-list-sub">{{ $activity->browserName() }} · {{ $activity->operatingSystemName() }}
                            @if ($activity->user_fingerprint && isset($activity->user_fingerprint['screen_width'], $activity->user_fingerprint['screen_height']))
                                · {{ $activity->user_fingerprint['screen_width'] }}×{{ $activity->user_fingerprint['screen_height'] }}
                            @endif
                        </div>
                    @endif
                </div>
                <span class="stock-tag {{ $activity->result === 'denied' ? 'low' : '' }}">{{ $activity->result === 'denied' ? 'Refusé' : 'Enregistré' }}</span>
            </div>
        @empty
            <div class="empty-state">Aucune activité à afficher</div>
        @endforelse
    </div>
@endsection
