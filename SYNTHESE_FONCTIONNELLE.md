# Synthese fonctionnelle - SecureAccess

## Objectif

SecureAccess est une application Laravel de gestion des acces aux ressources, des comptes, des roles, des permissions, des activites et des alertes de securite.

## Profils

- **Super administrateur** : controle global, gestion des administrateurs, des roles, des permissions et des parametres critiques.
- **Administrateur** : gestion des comptes autorises, consultation des journaux et suivi des alertes.
- **Responsable Projet** : gestion de ses projets, des membres autorises et des taches.
- **Developpeur** : consultation des projets autorises et mise a jour de ses taches.

## Fonctionnalites livrees

- Connexion securisee avec blocage temporaire apres echecs configures.
- Inscription publique ou creation administrative en compte inactif sans role.
- Attribution des roles avant activation du compte.
- Modification du profil et du mot de passe.
- Consultation des sessions actives et revocation des autres sessions.
- Reinitialisation du mot de passe avec invalidation des jetons et sessions.
- Permissions granulaires verifiees cote serveur sur toutes les routes protegees.
- Journalisation des connexions, modifications, refus d'acces et operations importantes.
- Metadonnees de connexion : adresse IP, navigateur, systeme, langue, resolution et environnement technique.
- Alertes pour echecs repetes et environnements de connexion inhabituels.
- Notifications e-mail configurables et suivi/resolution des alertes.
- Filtrage des journaux par action, resultat et periode.
- Filtrage des alertes par statut et gravite.

## Comptes de demonstration

En environnement local ou de test, le seeder cree les comptes documentes dans [README.md](README.md). Ces comptes ne sont pas crees en production.

## Validation

- Suite PHPUnit : 36 tests passes, 229 assertions.
- Les migrations utilisent SQLite par defaut pour le demarrage local.
- Les notifications e-mail necessitent un transport SMTP en production.
