<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | SecureAccess</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <aside class="auth-aside">
            <a class="brand" href="{{ route('home') }}">
                @include('partials.brand-mark')
                <span>SECUREACCESS<span class="brand-sub">ACCESS CONTROL SYSTEM</span></span>
            </a>
            <div class="auth-aside-copy">
                <p class="eyebrow">Authentification requise</p>
                <h1>La sécurité commence avec les bons accès.</h1>
                <p>Chaque utilisateur ne voit que les ressources autorisées par son rôle. Chaque action est vérifiée et journalisée.</p>
            </div>
            <div class="auth-features">
                <div class="auth-feature"><span>RBAC</span><strong>5 rôles</strong></div>
                <div class="auth-feature"><span>AUDIT</span><strong>Journal complet</strong></div>
                <div class="auth-feature"><span>DÉTECTION</span><strong>Alertes en direct</strong></div>
            </div>
        </aside>
        <section class="auth-form-wrap">
            <p class="eyebrow">Connexion sécurisée</p>
            <h2>Connexion</h2>
            <p>Entrez vos identifiants pour accéder à votre espace.</p>
            @if ($errors->any())
                <div class="notice notice-error">{{ $errors->first() }}</div>
            @endif
            <form class="auth-form" action="{{ route('login.store') }}" method="POST">
                @csrf
                <div class="form-field">
                    <label for="email">Adresse email</label>
                    <input type="email" name="email" id="email" autocomplete="username" placeholder="nom@entreprise.ma" value="{{ old('email') }}" required>
                </div>
                <div class="form-field">
                    <label for="password">Mot de passe</label>
                    <input type="password" name="password" id="password" autocomplete="current-password" placeholder="••••••••••••" required>
                </div>
                <button class="button button-dark" type="submit">Se connecter</button>
            </form>
            <div class="auth-footnote"><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></div>
            <div class="auth-footnote">Pas encore de compte ? <a href="{{ route('register') }}">Créer un compte Employé</a></div>
        </section>
    </main>
</body>
</html>