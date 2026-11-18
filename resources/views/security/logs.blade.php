@extends('layouts.app')

@section('title', 'Journaux de sécurité | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Surveillance</p><h1 class="page-heading">Journaux d’activité</h1><p class="page-description">Historique en lecture seule des actions importantes et refus d’accès.</p></div></div>
    <div class="data-list">
        @forelse ($logs as $log)
            <div class="data-list-row">
                <div><div class="data-list-main">{{ $log->description }}</div><div class="data-list-sub">{{ $log->user?->name ?? 'Système / utilisateur non identifié' }} · {{ $log->action }} · {{ $log->created_at?->format('d/m/Y H:i:s') }} · {{ $log->ip_address ?? 'IP indisponible' }}</div></div>
                <span class="stock-tag {{ $log->result === 'denied' ? 'low' : '' }}">{{ $log->result === 'denied' ? 'Refusé' : 'Succès' }}</span>
            </div>
        @empty
            <div class="empty-state">Aucun événement n’a été journalisé.</div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $logs->links() }}</div>
@endsection
