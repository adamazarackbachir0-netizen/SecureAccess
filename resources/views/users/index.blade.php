@extends('layouts.app')

@section('title', 'Utilisateurs | SecureAccess')

@section('content')
    <div class="heading-row">
        <div><p class="eyebrow">Administration</p><h1 class="page-heading">Utilisateurs</h1><p class="page-description">Les comptes affichés sont limités à votre périmètre.</p></div>
        @if (auth()->user()->hasPermission('users.create'))
            <a class="button button-dark" href="{{ route('users.create') }}">Ajouter un utilisateur</a>
        @endif
    </div>
    <div class="data-list">
        @forelse ($users as $account)
            <div class="data-list-row">
                <div class="user-cell"><span class="avatar avatar-lg" aria-hidden="true">{{ $account->initials() }}</span><div><div class="data-list-main">{{ $account->name }}</div><div class="data-list-sub">{{ $account->email }} · {{ $account->roles->pluck('label')->join(', ') ?: 'Aucun rôle' }}</div></div></div>
                <div class="inline-actions">
<<<<<<< HEAD
                    <span class="stock-tag {{ $account->is_active ? '' : 'neutral' }}">{{ $account->is_active ? 'Actif' : 'Désactivé' }}</span>
=======
                    <span class="stock-tag {{ $account->is_active ? '' : 'low' }}">{{ $account->is_active ? 'Actif' : ($account->roles->isEmpty() ? 'En attente de rôle' : 'Désactivé') }}</span>
>>>>>>> 5b507c8b937dbc38a0e2e3aa45b897e2d7b6d1cb
                    @if (auth()->user()->hasPermission('users.update'))
                        <a class="button button-outline button-small" href="{{ route('users.edit', $account) }}">Modifier</a>
                    @endif
                    @if (auth()->user()->hasPermission('users.toggle') && $account->id !== auth()->id())
                        <form method="POST" action="{{ route('users.toggle', $account) }}">
                            @csrf @method('PATCH')
                            <button class="button button-outline button-small" type="submit" @disabled(! $account->is_active && $account->roles->isEmpty())>{{ $account->is_active ? 'Désactiver' : 'Activer' }}</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="empty-state">Aucun utilisateur ne correspond à votre périmètre.</div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $users->links() }}</div>
@endsection
