# SecureAccess — Refonte « Cyber Dark Mode »

Brief de design à appliquer à **toutes** les pages de l'application Laravel.
Maquettes de référence (3 écrans) : `docs/design/mockups/` (`Main.dc.html` = connexion,
`Dashboard.dc.html`, `Users.dc.html`). Ce sont des maquettes : les `{{...}}` et le
`<script type="text/x-dc">` sont propres à l'outil de design, ne pas les recopier.
Canvas en ligne : https://claude.ai/artifact/8YqcJUjytVjBbcZd18GD5A

## Contraintes (à respecter absolument)

1. **Ne rien casser côté sécurité.** Le middleware `app/Http/Middleware/SecurityHeaders.php`
   envoie une CSP stricte (`script-src 'self'`, `style-src 'self'`, `font-src 'self'`) :
   - aucun `style="..."` en ligne, aucun `<style>` dans les vues, aucun `onclick=...` :
     tout le style va dans `public/css/site.css` ;
   - **pas de Google Fonts** : télécharger Inter, Space Grotesk et JetBrains Mono en `.woff2`
     dans `public/fonts/` et les déclarer avec `@font-face` dans `site.css`
     (`font-display: swap`). Si impossible, utiliser des polices système en repli.
2. **Garder toute la logique Blade** : `@can`/`hasPermission`, `@csrf`, `@method`,
   `old()`, messages d'erreur, routes. On change l'apparence, pas le comportement.
3. Garder les noms de classes existants quand c'est possible (`button`, `button-dark`,
   `button-outline`, `button-danger`, `button-small`, `notice`, `notice-success`,
   `notice-error`, `data-list`, `data-list-row`, `metric-card`, `form-card`, `form-grid`,
   `form-field`, `heading-row`, `eyebrow`, `page-heading`, `section-heading`,
   `stock-tag`, `empty-state`…) et changer surtout `site.css`.
4. `php artisan test` doit rester vert (40 tests), en particulier
   `test_views_contain_no_inline_event_handlers_blocked_by_the_csp`.
5. Responsive : à moins de 860 px, la navigation passe à la ligne, le panneau gauche
   de la page de connexion disparaît, les tableaux défilent horizontalement.
6. Accessibilité : contraste texte ≥ 4.5:1, focus visible (contour cyan 2 px),
   `<label>` sur chaque champ, `aria-hidden="true"` sur les icônes SVG décoratives.

## Jetons de design

| Rôle | Valeur |
|---|---|
| Fond de page | `#070A10` + grille 48 px de lignes `#0F172A` (page de connexion seulement) |
| Surface (cartes, header) | `#0B1120` |
| Bordure | `#1E293B` ; bordure de champ `#334155` ; séparateur de ligne `#111827` |
| Texte principal | `#E2E8F0` ; titres `#F8FAFC` |
| Texte secondaire | `#94A3B8` ; tertiaire `#64748B` |
| Accent (boutons, lien actif, focus) | `#22D3EE` (survol `#67E8F9`), texte sur accent `#04111A` |
| Succès | `#4ADE80` sur `rgb(74 222 128 / 10%)` |
| Avertissement | `#FBBF24` / `#FCD34D` |
| Danger | `#FCA5A5` sur `rgb(248 113 113 / 8–12%)`, bordure `rgb(248 113 113 / 40%)` |
| Violet (rôle Super admin) | `#C4B5FD` sur `rgb(167 139 250 / 14%)` |
| Rayons | champs et boutons 8 px, cartes 12 px, carte de connexion 16 px, pastilles 999 px |
| Polices | Titres **Space Grotesk** 700 ; texte **Inter** 400–700 ; étiquettes, dates, e-mails, IP **JetBrains Mono** |
| Tailles | H1 page 38 px (connexion : 52 px) ; H2 18 px ; texte 14–15 px ; étiquettes mono 11–12 px, majuscules, `letter-spacing: .1–.16em` |
| Boutons | hauteur 46–50 px (petits : 34–36 px) ; primaire = fond accent ; secondaire = bordure `#334155` |
| Champs | hauteur 48 px, fond `#070A10`, bordure `#334155`, focus contour `#22D3EE` |

## Écrans

### Connexion / inscription / mot de passe oublié / réinitialisation
- Deux colonnes : à gauche (masquée sur mobile) logo bouclier, sur-titre mono cyan
  `> AUTHENTIFICATION_REQUISE`, grand titre, phrase d'accroche, 3 petites cartes
  (RBAC · 5 rôles / AUDIT · Journal complet / DÉTECTION · Alertes en direct).
- À droite, carte `#0B1120` de 420 px max : pastille verte + « CONNEXION SÉCURISÉE »,
  titre, sous-titre, message d'erreur rouge avec icône, champs avec étiquettes mono,
  lien « Mot de passe oublié ? » aligné à droite de l'étiquette, bouton cyan pleine
  largeur avec flèche, lien « Créer un compte Employé ».
- Inscription, mot de passe oublié et réinitialisation reprennent la même mise en page.

### Layout connecté (`layouts/app.blade.php`)
- Header `#0B1120`, bordure basse ; logo bouclier + « SECUREACCESS » ;
  liens de navigation (le lien actif : texte cyan sur fond `rgb(34 211 238 / 10%)`,
  rayon 6 px) ; à droite avatar rond avec initiales en mono cyan + nom, bouton
  « Déconnexion » en contour.
- Footer en mono 11 px `#64748B`.
- Sur-titre de chaque page en mono cyan préfixé par `> ` (ex. `> GESTION · UTILISATEURS`).

### Tableau de bord
- Cartes de métriques en grille `repeat(auto-fit, minmax(180px, 1fr))` : étiquette mono,
  point de couleur, grand nombre Space Grotesk ; couleur du nombre selon le sens
  (connexions réussies vert, tentatives échouées jaune, alertes rouge).
- Deux colonnes : « Activités récentes » (heure mono, description, méta mono,
  pastille OK verte / REFUSÉ rouge) et à droite une carte d'alerte rouge + une carte
  « Surveillance » (paramètres en lignes clé/valeur mono).

### Listes (utilisateurs, rôles, permissions, projets, journaux, alertes, sessions)
- Barre d'outils : recherche + filtres en boutons contour (actif = contour cyan).
- Tableau dans une carte avec `overflow-x: auto` ; en-têtes mono majuscules ;
  avatar à initiales ; rôle en pastille colorée (Super admin violet, Administrateur cyan,
  Responsable projet jaune, Développeur vert, Employé gris) ; statut = point + texte ;
  actions en petits boutons contour à droite.

### Formulaires (création/édition, profil, paramètres)
- Carte `#0B1120`, étiquettes mono, champs sombres, bouton primaire cyan,
  bouton danger en contour rouge.
