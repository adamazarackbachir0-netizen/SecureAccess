# SecureAccess

Application Laravel de gestion sécurisée des comptes, rôles, permissions, projets et tâches. Les actions protégées sont autorisées côté serveur ; les événements d’authentification et de sécurité sont journalisés.

## Installation locale

Prérequis : PHP 8.2+, Composer, Node.js et npm.

```bash
composer install
```

In PowerShell, create `.env` only if it does not already exist so local credentials are preserved:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Then continue:

```bash
php artisan key:generate
npm install
npm run build
php artisan migrate --seed
php artisan serve
```

Pour une base existante, `php artisan migrate --seed` applique les nouvelles migrations sans supprimer les données. `migrate:fresh` supprime toutes les tables et toutes les données de la base sélectionnée ; ne l’exécuter que si la base ne contient rien à conserver. Ouvrir `http://127.0.0.1:8000`. Les sessions utilisent la base de données par défaut de Laravel.

### Premier Super administrateur

Pour définir un Super administrateur personnalisé, renseigner ces variables dans `.env` avant `php artisan migrate --seed` :

```dotenv
SECUREACCESS_SUPERADMIN_NAME="Super administrateur"
SECUREACCESS_SUPERADMIN_EMAIL="admin@exemple.org"
SECUREACCESS_SUPERADMIN_PASSWORD="choisir-un-secret-long-et-unique"
```

<<<<<<< HEAD
Le compte personnalisé est créé uniquement si ces trois variables sont renseignées, avec un mot de passe d’au moins 8 caractères. En production, aucun compte de démonstration ni mot de passe privilégié par défaut n’est créé.
=======
Le compte est créé uniquement si ces trois variables sont renseignées, avec un mot de passe d’au moins 12 caractères. Aucun compte de démonstration ni mot de passe privilégié par défaut n’est créé.
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c

En environnement `local` ou `testing`, `php artisan db:seed` crée les comptes de démonstration définis dans `database/seeders/DatabaseSeeder.php` :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Super administrateur | `superadmin.test@example.com` | `SuperA8!` |
| Administrateur | `admin.test@example.com` | `AdminTest2026!` |
| Développeur | `user.test@example.com` | `UserTest2026!` |
| Responsable Projet | `manager.test@example.com` | `ManagerTest2026!` |

Le seeder crée aussi trois projets et leurs tâches d’exemple. Ces comptes prédéfinis ne sont jamais créés en production. Leurs IDs numériques sont attribués automatiquement par la base et peuvent varier.

L’inscription publique et la création depuis **Utilisateurs → Ajouter un utilisateur** créent un compte inactif, sans rôle et sans session ouverte. Un utilisateur autorisé ayant `users.update` attribue d’abord un rôle sur la fiche du compte ; un utilisateur autorisé ayant `users.toggle` peut ensuite l’activer. Les comptes inactifs ou sans rôle ne peuvent pas se connecter ni accéder aux routes protégées. Le Super administrateur peut accorder ou retirer ces permissions. Un Administrateur autorisé ne peut attribuer que les rôles Développeur et Responsable Projet.

## Configuration

- **Base de données :** le projet démarre avec SQLite. Pour MySQL, configurer `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD` dans `.env`.
- **E-mails :** `MAIL_MAILER=log` est le mode local par défaut. Pour envoyer des réinitialisations de mot de passe et des alertes, configurer un transport SMTP, puis saisir les destinataires dans *Paramètres de sécurité*.
- **Connexion :** après 3 mots de passe incorrects en 5 minutes pour la même combinaison e-mail/adresse IP, les nouvelles tentatives de cette connexion sont bloquées pendant 15 minutes. Une connexion réussie remet le compteur à zéro. Le Super administrateur peut augmenter le seuil (minimum 3) et ajuster la fenêtre dans les paramètres de sécurité. Le délai de blocage est configurable avec `SECUREACCESS_LOGIN_LOCKOUT_MINUTES`.
- **Sessions :** `SESSION_DRIVER=database` permet de consulter les sessions actives du compte connecté.
- **Production :** définir `APP_ENV=production`, `APP_DEBUG=false` et `SESSION_SECURE_COOKIE=true` derrière HTTPS.
- **Journaux de connexion :** les connexions enregistrent l’adresse IP, le User-Agent complet, la langue acceptée et, si le navigateur les fournit, la résolution, le fuseau horaire, le nombre de cœurs et le niveau de batterie. Ces métadonnées sont des signaux indicatifs, pas une preuve d’identité. Si l’application est derrière un proxy, configurer les proxies de confiance Laravel pour que `request()->ip()` reflète l’adresse IP d’origine.

Les migrations de `database/migrations` définissent uniquement les comptes et sessions, les tables techniques Laravel (cache et files d’attente), les rôles et permissions, les projets et tâches, l’audit et les alertes, les jetons d’accès API ainsi que le statut inactif par défaut des nouveaux comptes. Elles ne créent aucune table commerciale héritée. Pour repartir de ce schéma après un ancien historique de migrations, lancer `php artisan migrate:fresh --seed` uniquement si la base peut être effacée ; cette opération supprime toutes ses tables et données.

## Mesures de sécurité

- **Mots de passe :** une seule règle pour toute l’application (`Password::defaults()` dans `AppServiceProvider`) : 12 caractères minimum ; en production, les mots de passe déjà présents dans des fuites publiques sont refusés.
- **Limitation des requêtes :** connexion limitée par compte + IP et globalement à 20 tentatives par minute et par IP ; inscription, mot de passe oublié et réinitialisation limités à 5 envois par minute et par IP.
- **Rôles :** seul le Super administrateur peut modifier le rôle `super_admin` ; un utilisateur ne peut ni modifier un rôle qu’il possède, ni accorder une permission qu’il n’a pas.
- **Profil :** changer d’adresse e-mail ou de mot de passe exige le mot de passe actuel ; un changement de mot de passe ferme les autres sessions et révoque les jetons API.
- **Sessions :** chaque utilisateur peut fermer une session précise ou toutes ses autres sessions (`/sessions`). Les identifiants de session ne sont jamais affichés, seulement leur empreinte SHA-256.
- **En-têtes HTTP :** `Content-Security-Policy` (hors mode debug), `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, et HSTS derrière HTTPS (`app/Http/Middleware/SecurityHeaders.php`). Aucun script en ligne n’est utilisé dans les vues.

## Tests

```bash
php artisan test
```

## Limites de configuration

Les notifications e-mail ne sont pas délivrées tant qu’un transport SMTP n’est pas configuré. Les permissions fournies sont une matrice initiale à valider avec les responsables métier avant le déploiement.
