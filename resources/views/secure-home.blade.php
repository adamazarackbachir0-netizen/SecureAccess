@extends('layouts.app')

@section('title', 'Gestion sécurisée des accès')

@section('content')
    <section class="secure-hero">
        <div class="secure-hero-content">
            <p class="eyebrow">Gestion sécurisée des accès</p>
            <h1>Les bons accès.<br>Au bon rôle.</h1>
            <p>SecureAccess centralise les utilisateurs, les rôles, les projets et le suivi des activités au sein d’une plateforme unique.</p>
            @guest
                <a class="button button-light" href="{{ route('login') }}">Se connecter</a>
                <a class="button button-outline" href="{{ route('register') }}">Créer un compte Développeur</a>
            @else
                @if (auth()->user()->hasPermission('dashboard.view'))
                    <a class="button button-light" href="{{ route('secure.dashboard') }}">Accéder à mon tableau de bord</a>
                @elseif (auth()->user()->hasPermission('profile.update'))
                    <a class="button button-light" href="{{ route('account.edit') }}">Consulter mon profil</a>
                @else
                    <p>Votre compte n’a pas encore de rôle SecureAccess attribué. Contactez un administrateur.</p>
                @endif
            @endguest
        </div>
    </section>
    <div class="admin-grid">
        <article class="metric-card"><span class="metric-icon">R</span><p class="metric-label">Contrôle par rôle</p><p class="data-list-sub">Chaque action est vérifiée côté serveur selon les permissions.</p></article>
        <article class="metric-card"><span class="metric-icon">A</span><p class="metric-label">Traçabilité</p><p class="data-list-sub">Les événements importants et tentatives refusées sont journalisés.</p></article>
        <article class="metric-card"><span class="metric-icon">P</span><p class="metric-label">Périmètre métier</p><p class="data-list-sub">Projets et tâches ne sont accessibles qu’aux membres autorisés.</p></article>
    </div>
@endsection
