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

Ouvrir `http://127.0.0.1:8000`. Les sessions utilisent la base de données par défaut de Laravel.

### Premier Super administrateur

Avant `php artisan migrate --seed`, renseigner ces variables dans `.env` :

```dotenv
SECUREACCESS_SUPERADMIN_NAME="Super administrateur"
SECUREACCESS_SUPERADMIN_EMAIL="admin@exemple.org"
SECUREACCESS_SUPERADMIN_PASSWORD="choisir-un-secret-long-et-unique"
```

Le compte est créé uniquement si ces trois variables sont renseignées, avec un mot de passe d’au moins 12 caractères. Aucun compte de démonstration ni mot de passe privilégié par défaut n’est créé.

Pour les tests locaux, renseigner les variables `SECUREACCESS_TEST_ADMIN_*`, `SECUREACCESS_TEST_USER_*` et `SECUREACCESS_TEST_MANAGER_*` dans `.env`, avec des mots de passe distincts d’au moins 12 caractères, puis exécuter `php artisan db:seed`. Le seeder crée des comptes Administrateur, Développeur et Responsable Projet ainsi que trois projets d’exemple et leurs tâches. Ces données ne peuvent être créées qu’en environnement `local` ou `testing`.

Les inscriptions publiques créent uniquement un compte Développeur. Un Super administrateur peut gérer les rôles et les permissions ; un Administrateur ne peut attribuer que les rôles Développeur et Responsable Projet.

## Configuration

- **Base de données :** le projet démarre avec SQLite. Pour MySQL, configurer `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD` dans `.env`.
- **E-mails :** `MAIL_MAILER=log` est le mode local par défaut. Pour envoyer des réinitialisations de mot de passe et des alertes, configurer un transport SMTP, puis saisir les destinataires dans *Paramètres de sécurité*.
- **Détection :** le seuil initial est de 5 échecs en 5 minutes. Le Super administrateur peut ajuster le seuil et la fenêtre dans l’application. La limitation courte des requêtes est en plus configurable avec `SECUREACCESS_LOGIN_LOCKOUT_MINUTES`.
- **Sessions :** `SESSION_DRIVER=database` permet de consulter les sessions actives du compte connecté.
- **Production :** définir `APP_ENV=production`, `APP_DEBUG=false` et `SESSION_SECURE_COOKIE=true` derrière HTTPS.

Les pages principales sont `/dashboard`, `/users`, `/roles`, `/permissions`, `/projects`, `/security/logs` et `/security/alerts`. Les anciennes tables de boutique restent dans l’historique des migrations afin de préserver les bases existantes, mais aucun parcours produit, client ou commande n’est exposé par l’application.

## Tests

```bash
php artisan test
```

## Limites de configuration

Les notifications e-mail ne sont pas délivrées tant qu’un transport SMTP n’est pas configuré. Les permissions fournies sont une matrice initiale à valider avec les responsables métier avant le déploiement.
