@extends('layouts.app')

@section('title', 'Mon profil | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Compte personnel</p><h1 class="page-heading">Mon profil</h1><p class="page-description">Seules vos informations personnelles modifiables sont proposées ici.</p></div><a class="button button-outline" href="{{ route('sessions.index') }}">Mes sessions</a></div>
    <section class="form-card">
        <form method="POST" action="{{ route('account.update') }}">@csrf @method('PUT')
            <div class="form-grid">
                <div class="form-field"><label for="name">Nom complet</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255"></div>
                <div class="form-field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255"></div>
            </div>
            <p class="data-list-sub">Dernière connexion : {{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Aucune connexion enregistrée' }}</p>
            <div class="form-actions"><button class="button button-dark" type="submit">Mettre à jour le profil</button></div>
        </form>
    </section>
@endsection
