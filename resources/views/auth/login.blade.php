<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f6fb">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}?v=2">
    <title>Connexion | SecureAccess</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=20261220-mobile">
</head>
<body class="auth-page">
    <main class="auth-card">
        <aside class="auth-aside">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">S</span>
                <span>SECUREACCESS<span class="brand-sub">GESTION SÉCURISÉE DES ACCÈS</span></span>
            </a>
            <div class="auth-aside-copy">
                <p class="eyebrow">Ravi de vous revoir</p>
                <h1>La sécurité commence avec les bons accès.</h1>
                <p>Connectez-vous pour accéder aux ressources correspondant à votre rôle.</p>
            </div>
            <span class="auth-aside-foot">Une gestion des accès claire et contrôlée.</span>
        </aside>
        <section class="auth-form-wrap">
            <p class="eyebrow">Votre espace</p>
            <h2>Connexion</h2>
            <p>Entrez vos identifiants pour accéder à votre espace.</p>
            <p class="auth-footnote">Pour sécuriser votre compte, des informations techniques sur votre navigateur et appareil sont enregistrées avec les connexions.</p>
            @if (session('success'))
                <div class="notice notice-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="notice notice-error">{{ $errors->first() }}</div>
            @endif
            <form class="auth-form" action="{{ route('login.store') }}" method="POST" data-fingerprint-url="{{ route('login.user-fingerprint') }}">
                @csrf
                <div class="form-field">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" name="email" id="email" autocomplete="username" placeholder="vous@exemple.com" value="{{ old('email') }}" required>
                </div>
                <div class="form-field">
                    <label for="password">Mot de passe</label>
                    <input type="password" name="password" id="password" autocomplete="current-password" placeholder="Votre mot de passe" required>
                </div>
                <button class="button button-dark" type="submit">Se connecter</button>
            </form>
            <div class="auth-footnote"><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></div>
            <div class="auth-footnote">Pas encore de compte ? <a href="{{ route('register') }}">Créer un compte</a></div>
        </section>
    </main>
    <script src="{{ asset('js/login-fingerprint.js') }}" defer></script>
</body>
</html>
