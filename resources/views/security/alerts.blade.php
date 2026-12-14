@extends('layouts.app')

@section('title', 'Alertes de sécurité | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Surveillance</p><h1 class="page-heading">Alertes de sécurité</h1><p class="page-description">Une alerte signale un événement à examiner, pas nécessairement un compte compromis</p></div>
        @if (auth()->user()->hasPermission('security.settings'))<a class="button button-outline" href="{{ route('security.settings') }}">Paramètres</a>@endif
    </div>
    <section class="form-card">
        <form method="GET" action="{{ route('security.alerts') }}">
            <div class="form-grid">
                <div class="form-field"><label for="status">Statut</label><select id="status" name="status"><option value="">Tous les statuts</option>@foreach (\App\Support\UiLabels::alertStatuses() as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div class="form-field"><label for="severity">Gravité</label><select id="severity" name="severity"><option value="">Toutes les gravités</option>@foreach (\App\Support\UiLabels::alertSeverities() as $value => $label)<option value="{{ $value }}" @selected(($filters['severity'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
            </div>
            <div class="form-actions"><button class="button button-dark" type="submit">Filtrer</button><a class="button button-outline" href="{{ route('security.alerts') }}">Réinitialiser</a></div>
        </form>
    </section>
    <div class="data-list">
        @forelse ($alerts as $alert)
            <div class="data-list-row">
                <div class="data-list-content">
                    <div class="data-list-main">{{ $alert->description }}</div>
                    <div class="data-list-sub">{{ \App\Support\UiLabels::alertType($alert->type) }} · {{ $alert->user?->email ?? 'Compte non identifié' }} · {{ $alert->detected_at->format('d/m/Y H:i') }}</div>
                    <x-technical-details>
                        <span>Type : <code>{{ $alert->type }}</code></span>
                        @if ($alert->fingerprint)
                            <span>Empreinte : <code>{{ $alert->fingerprint }}</code></span>
                        @endif
                    </x-technical-details>
                </div>
                <div class="inline-actions"><span class="stock-tag {{ $alert->severity === 'high' || $alert->severity === 'critical' ? 'low' : '' }}">{{ \App\Support\UiLabels::alertSeverity($alert->severity) }}</span>
                    <span class="stock-tag">{{ \App\Support\UiLabels::alertStatus($alert->status) }}</span>
                    @if ($alert->status !== 'resolved' && auth()->user()->hasPermission('security_alerts.resolve'))
                        <form method="POST" action="{{ route('security.alerts.resolve', $alert) }}">@csrf @method('PATCH')<button class="button button-outline button-small" type="submit">Marquer traitée</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="empty-state">Aucune alerte à afficher</div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $alerts->links() }}</div>
@endsection
