@extends('layouts.app')

@section('title', 'Mes sessions | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Compte personnel</p><h1 class="page-heading">Mes sessions</h1><p class="page-description">Seules les sessions liées à votre compte sont consultables ; fermez celles que vous ne reconnaissez pas</p></div><a class="button button-outline" href="{{ route('account.edit') }}">Retour au profil</a></div>
    @if (! $databaseSessions)
        <div class="notice notice-error">
            La configuration actuelle ne conserve pas les sessions en base de données
            <x-technical-details>
                <span>Paramètre requis : <code>SESSION_DRIVER=database</code></span>
            </x-technical-details>
        </div>
    @else
        <div class="data-list">
            @forelse ($sessions as $session)
                <div class="data-list-row">
                    <div class="data-list-content">
                        <div class="data-list-main">{{ $session->is_current ? 'Session actuelle' : 'Session active' }}</div>
                        <div class="data-list-sub">{{ $session->ip_address ?: 'Adresse IP indisponible' }} · {{ $session->browser }} · {{ $session->operating_system }}</div>
                        <x-technical-details>
                            <span>Empreinte : <code>{{ $session->key }}</code></span>
                            @if ($session->user_agent)
                                <span>Agent utilisateur : <code>{{ $session->user_agent }}</code></span>
                            @endif
                        </x-technical-details>
                    </div>
                    <div class="inline-actions">
                        <span class="stock-tag">{{ \Illuminate\Support\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</span>
                        @unless ($session->is_current)
                            <form method="POST" action="{{ route('sessions.destroy', $session->key) }}" data-confirm="Déconnecter cette session ?">@csrf @method('DELETE')
                                <button class="button button-danger button-small" type="submit">Déconnecter</button>
                            </form>
                        @endunless
                    </div>
                </div>
            @empty
                <div class="empty-state">Aucune session enregistrée</div>
            @endforelse
        </div>

        @if ($sessions->where('is_current', false)->isNotEmpty())
            <section class="form-card section-spaced">
                <h2 class="section-heading">Déconnecter tous les autres appareils</h2>
                <form method="POST" action="{{ route('sessions.destroy-others') }}">@csrf @method('DELETE')
                    <div class="form-grid">
                        <div class="form-field"><label for="current_password">Mot de passe actuel</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
                    </div>
                    <div class="form-actions"><button class="button button-danger" type="submit">Déconnecter les autres sessions</button></div>
                </form>
            </section>
        @endif
    @endif
@endsection
