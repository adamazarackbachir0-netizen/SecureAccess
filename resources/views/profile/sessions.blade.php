@extends('layouts.app')

@section('title', 'Mes sessions | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Compte personnel</p><h1 class="page-heading">Mes sessions</h1><p class="page-description">Seules les sessions liées à votre compte sont consultables.</p></div><a class="button button-outline" href="{{ route('account.edit') }}">Retour au profil</a></div>
    @if (! $databaseSessions)
        <div class="notice notice-error">La configuration actuelle ne conserve pas les sessions en base. Pour les consulter, configurez SESSION_DRIVER=database.</div>
    @else
        <form method="POST" action="{{ route('sessions.others.revoke') }}" class="form-actions">
            @csrf
            @method('DELETE')
            <button class="button button-outline" type="submit">Déconnecter les autres sessions</button>
        </form>
        <div class="data-list">
            @forelse ($sessions as $session)
                <div class="data-list-row"><div><div class="data-list-main">{{ $session->id === session()->getId() ? 'Session actuelle' : 'Session active' }}</div><div class="data-list-sub">{{ $session->ip_address ?: 'IP indisponible' }} · {{ $session->user_agent ? \Illuminate\Support\Str::limit($session->user_agent, 120) : 'Navigateur inconnu' }}</div></div><span class="stock-tag">{{ \Illuminate\Support\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</span></div>
            @empty
                <div class="empty-state">Aucune session enregistrée.</div>
            @endforelse
        </div>
    @endif
@endsection
