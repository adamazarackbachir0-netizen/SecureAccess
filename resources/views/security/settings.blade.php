@extends('layouts.app')

@section('title', 'Paramètres de sécurité | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Configuration</p><h1 class="page-heading">Paramètres de sécurité</h1><p class="page-description">Après le seuil d’échecs dans la fenêtre définie, la connexion est bloquée 15 minutes et une alerte est créée</p></div></div>
    <section class="form-card">
        <form method="POST" action="{{ route('security.settings.update') }}">@csrf @method('PUT')
            <div class="form-grid">
                <div class="form-field"><label for="threshold">Échecs avant blocage et alerte</label><input id="threshold" name="threshold" type="number" min="3" max="50" value="{{ old('threshold', $threshold) }}" required><small>Minimum 3 tentatives pour une même adresse IP et un même e-mail</small></div>
                <div class="form-field"><label for="window">Fenêtre d’observation (minutes)</label><input id="window" name="window" type="number" min="1" max="60" value="{{ old('window', $window) }}" required></div>
                <div class="form-field full"><label for="recipients">Destinataires des alertes (séparés par une virgule)</label><textarea id="recipients" name="recipients" placeholder="securite@exemple.org">{{ old('recipients', str_replace(',', ', ', $recipients)) }}</textarea><small>Nécessite une messagerie SMTP configurée ; aucun secret n’est transmis</small></div>
            </div>
            <div class="form-actions"><button class="button button-dark" type="submit">Enregistrer les paramètres</button></div>
        </form>
    </section>
@endsection
