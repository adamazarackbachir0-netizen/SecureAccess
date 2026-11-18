<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte | SecureAccess</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <aside class="auth-aside">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">S</span>
                <span>SECUREACCESS<span class="brand-sub">GESTION SÉCURISÉE DES ACCÈS</span></span>
            </a>
            <div class="auth-aside-copy">
                <p class="eyebrow">Bienvenue sur SecureAccess</p>
                <h1>Un accès adapté à chaque responsabilité.</h1>
                <p>Créez un compte Développeur. Les rôles administratifs sont attribués uniquement par un utilisateur autorisé.</p>
            </div>
            <span class="auth-aside-foot">Les autorisations sont vérifiées côté serveur.</span>
        </aside>
        <section class="auth-form-wrap">
            <p class="eyebrow">Rejoignez-nous</p>
            <h2>Créer un compte</h2>
            <p>Un compte Développeur sera créé après validation.</p>
            @if ($errors->any())
                <div class="notice notice-error">{{ $errors->first() }}</div>
            @endif
            <form class="auth-form" action="{{ route('register.store') }}" method="POST">
                @csrf
                <div class="form-field">
                    <label for="name">Nom complet</label>
                    <input type="text" name="name" id="name" placeholder="Votre nom" value="{{ old('name') }}" required>
                </div>
                <div class="form-field">
                    <label for="email">Adresse email</label>
                    <input type="email" name="email" id="email" placeholder="vous@exemple.com" value="{{ old('email') }}" required>
                </div>
                <div class="form-field">
                    <label for="password">Mot de passe</label>
                    <input type="password" name="password" id="password" placeholder="8 caractères minimum" minlength="8" required>
                </div>
                <div class="form-field">
                    <label for="password_confirmation">Confirmer le mot de passe</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" placeholder="Retapez le mot de passe" minlength="8" required>
                </div>
                <button class="button button-dark" type="submit">Créer mon compte</button>
            </form>
            <div class="auth-footnote">Vous avez déjà un compte ? <a href="{{ route('login') }}">Se connecter</a></div>
        </section>
    </main>
</body>
</html>