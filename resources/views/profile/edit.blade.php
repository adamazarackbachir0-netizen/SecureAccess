@extends('layouts.app')

@section('title', 'Mon profil | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Compte personnel</p><h1 class="page-heading">Mon profil</h1><p class="page-description">Seules vos informations personnelles modifiables sont proposées ici.</p></div><a class="button button-outline" href="{{ route('sessions.index') }}">Mes sessions</a></div>

    <section class="form-card">
        <h2 class="section-heading">Informations personnelles</h2>
        <form method="POST" action="{{ route('account.update') }}">@csrf @method('PUT')
            <div class="form-grid">
                <div class="form-field"><label for="name">Nom complet</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name"></div>
                <div class="form-field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email"></div>
                <div class="form-field"><label for="profile_current_password">Mot de passe actuel (obligatoire seulement pour changer d’e-mail)</label><input id="profile_current_password" name="current_password" type="password" autocomplete="current-password"></div>
            </div>
            <p class="data-list-sub">Dernière connexion : {{ $user->last_login_at?->format('d/m/Y H:i') ?? 'Aucune connexion enregistrée' }}</p>
            <div class="form-actions"><button class="button button-dark" type="submit">Mettre à jour le profil</button></div>
        </form>
    </section>
<<<<<<< HEAD
    <section class="form-card">
        <h2>Modifier le mot de passe</h2>
        <p class="page-description">Le changement du mot de passe déconnectera toutes les sessions actives du compte.</p>
        <form method="POST" action="{{ route('account.password.update') }}">@csrf @method('PUT')
            <div class="form-grid">
                <div class="form-field"><label for="current_password">Mot de passe actuel</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
                <div class="form-field"><label for="password">Nouveau mot de passe</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required></div>
                <div class="form-field"><label for="password_confirmation">Confirmer le nouveau mot de passe</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required></div>
            </div>
            <div class="form-actions"><button class="button button-dark" type="submit">Modifier le mot de passe</button></div>
=======

    <section class="form-card section-spaced">
        <h2 class="section-heading">Changer le mot de passe</h2>
        <p class="data-list-sub">Au moins 12 caractères. Une phrase de passe longue est recommandée. Vos autres sessions seront déconnectées.</p>
        <form method="POST" action="{{ route('account.password') }}">@csrf @method('PUT')
            <div class="form-grid">
                <div class="form-field"><label for="current_password">Mot de passe actuel</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password"></div>
                <div class="form-field"><label for="password">Nouveau mot de passe</label><input id="password" name="password" type="password" minlength="12" required autocomplete="new-password"></div>
                <div class="form-field"><label for="password_confirmation">Confirmer le nouveau mot de passe</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required autocomplete="new-password"></div>
            </div>
            <div class="form-actions"><button class="button button-dark" type="submit">Changer le mot de passe</button></div>
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
        </form>
    </section>
@endsection
