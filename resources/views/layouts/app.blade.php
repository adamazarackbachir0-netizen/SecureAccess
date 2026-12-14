<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7f6">
    <title>@yield('title', 'SecureAccess')</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <script src="{{ asset('js/confirm.js') }}" defer></script>
    <script src="{{ asset('js/menu.js') }}" defer></script>
</head>
<body>
    <header class="site-header">
        <nav class="nav-wrap">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">S</span>
                <span>SECUREACCESS<span class="brand-sub">GESTION SÉCURISÉE DES ACCÈS</span></span>
            </a>
            <div class="nav-actions">
                @auth
                    @if (auth()->user()->hasPermission('profile.update'))
                        <a class="nav-login nav-account-link" href="{{ route('account.edit') }}">
                            <i class="fa-regular fa-user" aria-hidden="true"></i>
                            <span>{{ auth()->user()->name }}</span>
                        </a>
                    @else
                        <span class="nav-user">{{ auth()->user()->name }}</span>
                    @endif
                    <nav class="site-nav" aria-label="Navigation principale">
                        <button
                            class="menu-button"
                            type="button"
                            popovertarget="site-menu"
                            popovertargetaction="toggle"
                            aria-controls="site-menu"
                            aria-expanded="false"
                        >
                            <i class="fa-solid fa-bars menu-button-icon" aria-hidden="true"></i>
                            <span>Menu</span>
                        </button>
                        <div id="site-menu" class="site-menu" popover="auto">
                            <div class="site-menu-header">
                                <span class="site-menu-user">{{ auth()->user()->name }}</span>
                                <span class="site-menu-role">{{ auth()->user()->roles->pluck('label')->join(', ') ?: 'Sans rôle' }}</span>
                            </div>
                            <ul class="site-menu-list">
                                @if (auth()->user()->hasPermission('dashboard.view'))
                                    <li><a href="{{ route('secure.dashboard') }}" @if (request()->routeIs('secure.dashboard')) aria-current="page" @endif><i class="fa-solid fa-gauge-high" aria-hidden="true"></i><span>Tableau de bord</span></a></li>
                                @endif
                                @if (auth()->user()->hasPermission('projects.read'))
                                    <li><a href="{{ route('projects.index') }}" @if (request()->routeIs('projects.*')) aria-current="page" @endif><i class="fa-solid fa-folder-open" aria-hidden="true"></i><span>Projets</span></a></li>
                                @endif
                                @if (auth()->user()->hasPermission('users.read'))
                                    <li><a href="{{ route('users.index') }}" @if (request()->routeIs('users.*')) aria-current="page" @endif><i class="fa-solid fa-users" aria-hidden="true"></i><span>Utilisateurs</span></a></li>
                                @endif
                                @if (auth()->user()->hasPermission('roles.manage'))
                                    <li><a href="{{ route('roles.index') }}" @if (request()->routeIs('roles.*')) aria-current="page" @endif><i class="fa-solid fa-user-shield" aria-hidden="true"></i><span>Rôles</span></a></li>
                                @endif
                                @if (auth()->user()->hasPermission('permissions.manage'))
                                    <li><a href="{{ route('permissions.index') }}" @if (request()->routeIs('permissions.*')) aria-current="page" @endif><i class="fa-solid fa-key" aria-hidden="true"></i><span>Permissions</span></a></li>
                                @endif
                                @if (auth()->user()->hasPermission('security_alerts.read'))
                                    <li><a href="{{ route('security.alerts') }}" @if (request()->routeIs('security.alerts*')) aria-current="page" @endif><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>Alertes</span></a></li>
                                @endif
                                @if (auth()->user()->hasPermission('security_logs.read'))
                                    <li><a href="{{ route('security.logs') }}" @if (request()->routeIs('security.logs*')) aria-current="page" @endif><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i><span>Journaux</span></a></li>
                                @endif
                                @if (auth()->user()->hasPermission('security.settings'))
                                    <li><a href="{{ route('security.settings') }}" @if (request()->routeIs('security.settings*')) aria-current="page" @endif><i class="fa-solid fa-sliders" aria-hidden="true"></i><span>Paramètres de sécurité</span></a></li>
                                @endif
                                @if (auth()->user()->hasPermission('profile.update'))
                                    <li class="site-menu-divider"><a href="{{ route('account.edit') }}" @if (request()->routeIs('account.*')) aria-current="page" @endif><i class="fa-solid fa-id-card" aria-hidden="true"></i><span>Mon profil</span></a></li>
                                @endif
                                @if (auth()->user()->hasPermission('sessions.read'))
                                    <li><a href="{{ route('sessions.index') }}" @if (request()->routeIs('sessions.*')) aria-current="page" @endif><i class="fa-solid fa-laptop" aria-hidden="true"></i><span>Mes sessions</span></a></li>
                                @endif
                                <li class="site-menu-divider">
                                    <form class="site-menu-logout-form" action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button class="site-menu-logout" type="submit">
                                            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                            <span>Déconnexion</span>
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </nav>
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
