<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#070A10">
    <title>@yield('title', 'SecureAccess')</title>
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <script src="{{ asset('js/confirm.js') }}" defer></script>
</head>
<body>
    <header class="site-header">
        <nav class="nav-wrap">
            <a class="brand" href="{{ route('home') }}">
                @include('partials.brand-mark')
                <span>SECUREACCESS<span class="brand-sub">ACCESS CONTROL SYSTEM</span></span>
            </a>
            <div class="nav-links">
                @auth
                    @if (auth()->user()->hasPermission('dashboard.view'))
                        <a class="{{ request()->routeIs('secure.dashboard') ? 'active' : '' }}" href="{{ route('secure.dashboard') }}">Tableau de bord</a>
                    @endif
                    @if (auth()->user()->hasPermission('users.read'))
                        <a class="{{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">Utilisateurs</a>
                    @endif
                    @if (auth()->user()->hasPermission('roles.manage'))
                        <a class="{{ request()->routeIs('roles.*') ? 'active' : '' }}" href="{{ route('roles.index') }}">Rôles</a>
                    @endif
                    @if (auth()->user()->hasPermission('permissions.manage'))
                        <a class="{{ request()->routeIs('permissions.*') ? 'active' : '' }}" href="{{ route('permissions.index') }}">Permissions</a>
                    @endif
                    @if (auth()->user()->hasPermission('projects.read'))
                        <a class="{{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}">Projets</a>
                    @endif
                    @if (auth()->user()->hasPermission('security_alerts.read'))
                        <a class="{{ request()->routeIs('security.alerts') ? 'active' : '' }}" href="{{ route('security.alerts') }}">Alertes</a>
                    @endif
                    @if (auth()->user()->hasPermission('security_logs.read'))
                        <a class="{{ request()->routeIs('security.logs') ? 'active' : '' }}" href="{{ route('security.logs') }}">Journaux</a>
                    @endif
                @endauth
            </div>
            <div class="nav-actions">
                @auth
                    @if (auth()->user()->hasPermission('profile.update'))
                        <a class="nav-login" href="{{ route('account.edit') }}"><span class="avatar" aria-hidden="true">{{ auth()->user()->initials() }}</span><span class="nav-name">{{ auth()->user()->name }}</span></a>
                    @else
                        <span class="nav-user"><span class="avatar" aria-hidden="true">{{ auth()->user()->initials() }}</span><span class="nav-name">{{ auth()->user()->name }}</span></span>
                    @endif
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button class="button button-outline button-small" type="submit">Déconnexion</button>
                    </form>
                @else
                    <a class="nav-login" href="{{ route('login') }}">Connexion</a>
                    <a class="button button-dark button-small" href="{{ route('register') }}">Créer un compte</a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="page-container">
        @if (session('success'))
            <div class="notice notice-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="notice notice-error">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
            <span>SecureAccess — Une gestion des accès adaptée à chaque rôle.</span>
            <span>© {{ date('Y') }} SecureAccess</span>
    </footer>
</body>
</html>
