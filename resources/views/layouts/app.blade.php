<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f6fb">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SecureAccess">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}?v=2">
    <title>@yield('title', 'SecureAccess')</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=20261220-mobile">
    <script src="{{ asset('js/confirm.js') }}" defer></script>
    <script src="{{ asset('js/menu.js') }}?v=20261220-mobile" defer></script>
    <script src="{{ asset('js/pwa.js') }}" defer></script>
</head>
<body class="{{ auth()->check() ? 'app-shell' : 'public-shell' }}">
    @auth
        <aside class="sidebar" id="app-sidebar" aria-label="Navigation principale">
            <a class="brand sidebar-brand" href="{{ route('home') }}">
                <span class="brand-mark">S</span>
                <span>SECUREACCESS<span class="brand-sub">GESTION SÉCURISÉE DES ACCÈS</span></span>
            </a>
            <nav class="sidebar-nav">
                @if (auth()->user()->hasPermission('dashboard.view'))
                    <a href="{{ route('secure.dashboard') }}" @if (request()->routeIs('secure.dashboard')) aria-current="page" @endif>
                        <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i><span>Tableau de bord</span>
                    </a>
                @endif
                @if (auth()->user()->hasPermission('users.read'))
                    <a href="{{ route('users.index') }}" @if (request()->routeIs('users.*')) aria-current="page" @endif>
                        <i class="fa-solid fa-users" aria-hidden="true"></i><span>Utilisateurs</span>
                    </a>
                @endif
                @if (auth()->user()->hasPermission('roles.manage'))
                    <a href="{{ route('roles.index') }}" @if (request()->routeIs('roles.*')) aria-current="page" @endif>
                        <i class="fa-solid fa-user-shield" aria-hidden="true"></i><span>Rôles</span>
                    </a>
                @endif
                @if (auth()->user()->hasPermission('permissions.manage'))
                    <a href="{{ route('permissions.index') }}" @if (request()->routeIs('permissions.*')) aria-current="page" @endif>
                        <i class="fa-solid fa-key" aria-hidden="true"></i><span>Rôles &amp; Permissions</span>
                    </a>
                @endif
                @if (auth()->user()->hasPermission('security_logs.read'))
                    <a href="{{ route('security.logs') }}" @if (request()->routeIs('security.logs*')) aria-current="page" @endif>
                        <i class="fa-solid fa-right-left" aria-hidden="true"></i><span>Journal des connexions</span>
                    </a>
                @endif
                @if (auth()->user()->hasPermission('security.settings'))
                    <a href="{{ route('security.settings') }}" @if (request()->routeIs('security.settings*')) aria-current="page" @endif>
                        <i class="fa-solid fa-gear" aria-hidden="true"></i><span>Paramètres de sécurité</span>
                    </a>
                @endif
                @if (auth()->user()->hasPermission('projects.read'))
                    <a href="{{ route('projects.index') }}" @if (request()->routeIs('projects.*')) aria-current="page" @endif>
                        <i class="fa-solid fa-folder-open" aria-hidden="true"></i><span>Projets</span>
                    </a>
                @endif
                @if (auth()->user()->hasPermission('security_alerts.read'))
                    <a href="{{ route('security.alerts') }}" @if (request()->routeIs('security.alerts*')) aria-current="page" @endif>
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>Alertes</span>
                    </a>
                @endif
                @if (auth()->user()->hasPermission('profile.update'))
                    <a href="{{ route('account.edit') }}" @if (request()->routeIs('account.*')) aria-current="page" @endif>
                        <i class="fa-solid fa-id-card" aria-hidden="true"></i><span>Mon profil</span>
                    </a>
                @endif
                @if (auth()->user()->hasPermission('sessions.read'))
                    <a href="{{ route('sessions.index') }}" @if (request()->routeIs('sessions.*')) aria-current="page" @endif>
                        <i class="fa-solid fa-laptop" aria-hidden="true"></i><span>Mes sessions</span>
                    </a>
                @endif
            </nav>
            <form class="sidebar-logout" action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit">
                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                    <span>Déconnexion</span>
                </button>
            </form>
        </aside>
        <button class="sidebar-backdrop" id="sidebar-backdrop" type="button" aria-label="Fermer le menu" hidden></button>
        <div class="app-workspace">
            <header class="app-topbar">
                <button class="sidebar-toggle" id="sidebar-toggle" type="button" aria-controls="app-sidebar" aria-expanded="false" aria-label="Afficher le menu">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    <span>Menu</span>
                </button>
                <label class="global-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" placeholder="Rechercher..." aria-label="Rechercher">
                </label>
                <div class="topbar-actions">
                    @if (auth()->user()->hasPermission('security_alerts.read'))
                        <a class="topbar-icon" href="{{ route('security.alerts') }}" aria-label="Alertes">
                            <i class="fa-regular fa-bell" aria-hidden="true"></i>
                        </a>
                    @endif
                    @if (auth()->user()->hasPermission('security.settings'))
                        <span class="security-state"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Système sécurisé</span>
                    @endif
                    <a class="topbar-profile" href="{{ auth()->user()->hasPermission('profile.update') ? route('account.edit') : '#' }}">
                        <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->roles->pluck('label')->join(', ') ?: 'Utilisateur' }}</small></span>
                    </a>
                    <form class="topbar-logout" action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" aria-label="Se déconnecter" title="Se déconnecter">
                            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </header>
            <main class="app-main">
                @if (session('success'))
                    <div class="notice notice-success">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="notice notice-error">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    @else
        <header class="site-header">
            <nav class="nav-wrap">
                <a class="brand" href="{{ route('home') }}">
                    <span class="brand-mark">S</span>
                    <span>SECUREACCESS<span class="brand-sub">GESTION SÉCURISÉE DES ACCÈS</span></span>
                </a>
                <div class="nav-actions">
                    <a class="nav-login" href="{{ route('login') }}">Connexion</a>
                    <a class="button button-dark button-small" href="{{ route('register') }}">Créer un compte</a>
                </div>
            </nav>
        </header>
        <main class="page-container">
            @yield('content')
        </main>
        <footer class="site-footer">
            <span>SecureAccess — Une gestion des accès adaptée à chaque rôle.</span>
            <span>© {{ date('Y') }} SecureAccess</span>
        </footer>
    @endauth
</body>
</html>
