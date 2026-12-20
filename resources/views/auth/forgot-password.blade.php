<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Réinitialiser le mot de passe | SecureAccess</title><link rel="stylesheet" href="{{ asset('css/site.css') }}?v=20261220-mobile"></head>
<body class="auth-page">
    <main class="auth-card auth-card-compact">
        <aside class="auth-aside"><a class="brand" href="{{ route('login') }}">@include('partials.brand-mark')<span>SECUREACCESS<span class="brand-sub">ACCESS CONTROL SYSTEM</span></span></a><div class="auth-aside-copy"><p class="eyebrow">Récupération du compte</p><h1>Un lien sécurisé vous sera envoyé.</h1></div><span class="auth-aside-foot">Ne partagez jamais votre lien de réinitialisation.</span></aside>
        <section class="auth-form-wrap"><p class="eyebrow">Mot de passe oublié</p><h2>Réinitialisation</h2><p>Indiquez l’adresse associée à votre compte.</p>
            @if (session('success'))<div class="notice notice-success">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="notice notice-error">{{ session('error') }}</div>@endif
            @if ($errors->any())<div class="notice notice-error">{{ $errors->first() }}</div>@endif
            <form class="auth-form" method="POST" action="{{ route('password.email') }}">@csrf<div class="form-field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="{{ old('email') }}" required></div><button class="button button-dark" type="submit">Envoyer le lien</button></form>
            <div class="auth-footnote"><a href="{{ route('login') }}">Retour à la connexion</a></div>
        </section>
    </main>
</body>
</html>
