@extends('layouts.app')

@section('title', ($account->exists ? 'Modifier' : 'Créer').' un utilisateur | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Administration</p><h1 class="page-heading">{{ $account->exists ? 'Modifier un compte' : 'Créer un compte' }}</h1></div><a class="button button-outline" href="{{ route('users.index') }}">Retour</a></div>
    <section class="form-card">
        <form method="POST" action="{{ $account->exists ? route('users.update', $account) : route('users.store') }}">
            @csrf
            @if ($account->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="form-field"><label for="name">Nom complet</label><input id="name" name="name" value="{{ old('name', $account->name) }}" required maxlength="255"></div>
                <div class="form-field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="{{ old('email', $account->email) }}" required maxlength="255"></div>
                <div class="form-field full"><label for="role_id">Rôle</label><select id="role_id" name="role_id" required>@foreach ($roles as $role)<option value="{{ $role->id }}" @selected(old('role_id', $account->roles->first()?->id) == $role->id)>{{ $role->label }}</option>@endforeach</select></div>
                @if (! $account->exists)
                    <div class="form-field"><label for="password">Mot de passe provisoire (12 caractères minimum)</label><input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required></div>
                    <div class="form-field"><label for="password_confirmation">Confirmation</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required></div>
                @endif
            </div>
            <div class="form-actions"><button class="button button-dark" type="submit">Enregistrer</button><a class="button button-outline" href="{{ route('users.index') }}">Annuler</a></div>
        </form>
    </section>
@endsection
