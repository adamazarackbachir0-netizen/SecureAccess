@extends('layouts.app')

@section('title', ($permission->exists ? 'Modifier' : 'Créer').' une permission | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Contrôle d’accès</p><h1 class="page-heading">{{ $permission->exists ? 'Modifier une permission' : 'Créer une permission' }}</h1></div><a class="button button-outline" href="{{ route('permissions.index') }}">Retour</a></div>
    <section class="form-card">
        <form method="POST" action="{{ $permission->exists ? route('permissions.update', $permission) : route('permissions.store') }}">
            @csrf
            @if ($permission->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="form-field"><label for="name">Identifiant technique</label><input id="name" name="name" value="{{ old('name', $permission->name) }}" placeholder="module.action" pattern="[a-z][a-z0-9_]*\.[a-z][a-z0-9_.]*" required maxlength="120"><small>Format attendu : domaine suivi d’une action</small></div>
                <div class="form-field"><label for="module">Module</label><input id="module" name="module" value="{{ old('module', $permission->module) }}" placeholder="Sécurité, Projets, Utilisateurs" required maxlength="60"></div>
                <div class="form-field full"><label for="description">Description</label><input id="description" name="description" value="{{ old('description', $permission->description) }}" required maxlength="255"></div>
            </div>
            <div class="form-actions"><button class="button button-dark" type="submit">Enregistrer</button><a class="button button-outline" href="{{ route('permissions.index') }}">Annuler</a></div>
        </form>
    </section>
@endsection
