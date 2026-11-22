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
php artisan migrate:fresh --seed
php artisan serve
```

`migrate:fresh` supprime toutes les tables et toutes les données de la base sélectionnée avant de créer le schéma SecureAccess. Ne l’exécuter que si la base ne contient rien à conserver. Ouvrir `http://127.0.0.1:8000`. Les sessions utilisent la base de données par défaut de Laravel.

### Premier Super administrateur

Avant `php artisan migrate:fresh --seed`, renseigner ces variables dans `.env` :

```dotenv
SECUREACCESS_SUPERADMIN_NAME="Super administrateur"
SECUREACCESS_SUPERADMIN_EMAIL="admin@exemple.org"
SECUREACCESS_SUPERADMIN_PASSWORD="choisir-un-secret-long-et-unique"
```

Le compte est créé uniquement si ces trois variables sont renseignées, avec un mot de passe d’au moins 8 caractères. Aucun compte de démonstration ni mot de passe privilégié par défaut n’est créé.

Pour les tests locaux, renseigner les variables `SECUREACCESS_TEST_ADMIN_*`, `SECUREACCESS_TEST_USER_*` et `SECUREACCESS_TEST_MANAGER_*` dans `.env`, avec des mots de passe distincts d’au moins 12 caractères, puis exécuter `php artisan db:seed`. Le seeder crée des comptes Administrateur, Développeur et Responsable Projet ainsi que trois projets d’exemple et leurs tâches. Ces données ne peuvent être créées qu’en environnement `local` ou `testing`.

L’inscription publique crée un compte Employé de base, sans permission d’administration ni d’accès aux projets. Les autres comptes sont créés depuis **Utilisateurs → Ajouter un utilisateur** par un administrateur qui possède la permission `users.create`. Le Super administrateur peut accorder ou retirer cette permission dans **Rôles → Administrateur**. Un Administrateur autorisé ne peut attribuer que les rôles Employé, Développeur et Responsable Projet.

## Configuration

- **Base de données :** le projet démarre avec SQLite. Pour MySQL, configurer `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD` dans `.env`.
- **E-mails :** `MAIL_MAILER=log` est le mode local par défaut. Pour envoyer des réinitialisations de mot de passe et des alertes, configurer un transport SMTP, puis saisir les destinataires dans *Paramètres de sécurité*.
- **Connexion :** après 3 mots de passe incorrects en 5 minutes pour la même combinaison e-mail/adresse IP, les nouvelles tentatives de cette connexion sont bloquées pendant 15 minutes. Une connexion réussie remet le compteur à zéro. Le Super administrateur peut augmenter le seuil (minimum 3) et ajuster la fenêtre dans les paramètres de sécurité. Le délai de blocage est configurable avec `SECUREACCESS_LOGIN_LOCKOUT_MINUTES`.
- **Sessions :** `SESSION_DRIVER=database` permet de consulter les sessions actives du compte connecté.
- **Production :** définir `APP_ENV=production`, `APP_DEBUG=false` et `SESSION_SECURE_COOKIE=true` derrière HTTPS.

Les six migrations de `database/migrations` définissent uniquement les comptes et sessions, les tables techniques Laravel (cache et files d’attente), les rôles et permissions, les projets et tâches, l’audit et les alertes, ainsi que les jetons d’accès API. Elles ne créent aucune table de boutique (`products`, `clients`, `orders`, `order_items`). Pour repartir de ce schéma après un ancien historique de migrations, lancer `php artisan migrate:fresh --seed` ; cette opération efface toutes les tables et données existantes de la base sélectionnée.

## Tests

```bash
php artisan test
```

## Limites de configuration

Les notifications e-mail ne sont pas délivrées tant qu’un transport SMTP n’est pas configuré. Les permissions fournies sont une matrice initiale à valider avec les responsables métier avant le déploiement.
