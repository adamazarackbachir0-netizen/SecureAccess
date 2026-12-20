<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nouveau mot de passe | SecureAccess</title><link rel="stylesheet" href="{{ asset('css/site.css') }}?v=20261220-mobile"></head>
<body class="auth-page">
    <main class="auth-card auth-card-compact">
        <aside class="auth-aside"><a class="brand" href="{{ route('login') }}">@include('partials.brand-mark')<span>SECUREACCESS<span class="brand-sub">ACCESS CONTROL SYSTEM</span></span></a><div class="auth-aside-copy"><p class="eyebrow">Récupération du compte</p><h1>Choisissez un nouveau mot de passe.</h1></div><span class="auth-aside-foot">Au moins 12 caractères sont requis.</span></aside>
        <section class="auth-form-wrap"><p class="eyebrow">Réinitialisation</p><h2>Nouveau mot de passe</h2><p>Le mot de passe doit comporter au moins 12 caractères.</p>
            @if ($errors->any())<div class="notice notice-error">{{ $errors->first() }}</div>@endif
            <form class="auth-form" method="POST" action="{{ route('password.update') }}">@csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="form-field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="{{ old('email', $email) }}" required></div>
                <div class="form-field"><label for="password">Nouveau mot de passe</label><input id="password" name="password" type="password" minlength="12" required></div>
                <div class="form-field"><label for="password_confirmation">Confirmer le mot de passe</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required></div>
                <button class="button button-dark" type="submit">Réinitialiser</button>
            </form>
        </section>
    </main>
</body>
</html>
