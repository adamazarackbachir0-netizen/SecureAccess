<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f6fb">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}?v=2">
    <title>Créer un compte | SecureAccess</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=20261220-mobile">
</head>
<body class="auth-page">
    <main class="auth-card">
        <aside class="auth-aside">
            <a class="brand" href="{{ route('home') }}">
                @include('partials.brand-mark')
                <span>SECUREACCESS<span class="brand-sub">ACCESS CONTROL SYSTEM</span></span>
            </a>
            <div class="auth-aside-copy">
                <p class="eyebrow">Créer un compte</p>
                <h1>Un accès simple et sécurisé.</h1>
                <p>Votre compte sera créé sans rôle et restera inactif jusqu’à sa validation par un administrateur autorisé.</p>
            </div>
            <span class="auth-aside-foot">Les autorisations sont vérifiées côté serveur.</span>
        </aside>
        <section class="auth-form-wrap">
            <p class="eyebrow">Rejoignez SecureAccess</p>
            <h2>Créer un compte</h2>
            <p>Un mot de passe d’au moins 12 caractères est requis.</p>
            @if ($errors->any())
                <div class="notice notice-error">{{ $errors->first() }}</div>
            @endif
            <form class="auth-form" action="{{ route('register.store') }}" method="POST">
                @csrf
                <div class="form-field">
                    <label for="name">Nom complet</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" autocomplete="name" required maxlength="255">
                </div>
                <div class="form-field">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255">
                </div>
                <div class="form-field">
                    <label for="password">Mot de passe</label>
                    <input type="password" name="password" id="password" autocomplete="new-password" minlength="12" required>
                </div>
                <div class="form-field">
                    <label for="password_confirmation">Confirmer le mot de passe</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" minlength="12" required>
                </div>
                <button class="button button-dark" type="submit">Créer mon compte</button>
            </form>
            <div class="auth-footnote">Vous avez déjà un compte ? <a href="{{ route('login') }}">Se connecter</a></div>
        </section>
    </main>
</body>
</html>
