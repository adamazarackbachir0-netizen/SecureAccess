@extends('layouts.app')

@section('title', 'Alertes de sécurité | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Surveillance</p><h1 class="page-heading">Alertes de sécurité</h1><p class="page-description">Une alerte signale un événement à examiner, pas nécessairement un compte compromis.</p></div>
        @if (auth()->user()->hasPermission('security.settings'))<a class="button button-outline" href="{{ route('security.settings') }}">Paramètres</a>@endif
    </div>
    <div class="data-list">
        @forelse ($alerts as $alert)
            <div class="data-list-row">
                <div><div class="data-list-main">{{ $alert->description }}</div><div class="data-list-sub">{{ $alert->type }} · {{ $alert->user?->email ?? 'Compte non identifié' }} · {{ $alert->detected_at->format('d/m/Y H:i') }}</div></div>
                <div class="inline-actions"><span class="stock-tag {{ $alert->severity === 'high' || $alert->severity === 'critical' ? 'low' : '' }}">{{ ucfirst($alert->severity) }}</span>
                    <span class="stock-tag {{ $alert->status === 'resolved' ? '' : 'warn' }}">{{ $alert->status === 'resolved' ? 'Traitée' : 'À traiter' }}</span>
                    @if ($alert->status !== 'resolved' && auth()->user()->hasPermission('security_alerts.resolve'))
                        <form method="POST" action="{{ route('security.alerts.resolve', $alert) }}">@csrf @method('PATCH')<button class="button button-outline button-small" type="submit">Marquer traitée</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="empty-state">Aucune alerte à afficher.</div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $alerts->links() }}</div>
@endsection
