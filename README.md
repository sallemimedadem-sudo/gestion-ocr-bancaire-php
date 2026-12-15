# GestionOCR — Gestion bancaire avec OCR (PHP 8 + MySQL)

Application de démonstration : import de relevés bancaires (PDF/JPG/PNG),
extraction OCR (simulée côté navigateur), vérification/validation des
mouvements, tableau de bord, administration des utilisateurs et journal
d'audit. Backend 100% PHP natif (PDO) + MySQL, sans framework.

## Architecture

```
project/
├── index.php, login.php, register.php, logout.php, mot-de-passe-oublie.php
├── accueil.php, 404.php, conditions-utilisation.php, politique-confidentialite.php
├── dashboard-user.php, dashboard-admin.php
├── historique.php, releve-detail.php, importer.php
├── gestion-utilisateurs.php, journal-audit.php
├── notifications.php, profil.php, parametres.php
├── install.php                 (assistant d'installation, à supprimer après usage)
├── config/
│   ├── config.php              (bootstrap, session, includes)
│   └── database.php             (connexion PDO)
├── includes/
│   ├── functions.php            (helpers : e(), csrf, json_response, logs...)
│   ├── auth.php                 (session, login, rôles)
│   ├── api_guard.php            (garde-fous des endpoints API)
│   ├── header.php / footer.php  (coquille d'application : sidebar/topbar)
├── api/                         (endpoints JSON appelés en AJAX/fetch)
│   ├── auth/  releves/  mouvements/  users/  profile/  notifications/  audit/
├── assets/, css/, js/           (CSS et JS d'origine, inchangés)
├── uploads/
├── sql/
│   ├── database.sql             (schéma complet + données de démo)
│   ├── migration_2026_securite_audit.sql
│   ├── migration_2026_notifications_admin.sql
│   └── migration_2026_messagerie.sql   (messagerie interne + statut en ligne)
└── README.md
```

### Migrations à exécuter après `database.sql`

Dans phpMyAdmin, importez dans l'ordre (chacune est idempotente, donc sans
risque en cas de ré-exécution) :

1. `sql/migration_2026_securite_audit.sql`
2. `sql/migration_2026_notifications_admin.sql`
3. `sql/migration_2026_messagerie.sql` — ajoute les tables `conversations` et
   `messages`, ainsi que les colonnes `derniere_connexion_ip`,
   `derniere_connexion_navigateur` et `derniere_activite` sur `user` (badge
   🟢 en ligne / 🔴 hors ligne).

## Installation (XAMPP / WAMP / Laragon)

1. Copiez le dossier du projet dans `htdocs/` (XAMPP) ou `www/` (WAMP/Laragon).
2. Démarrez Apache et MySQL depuis le panneau de contrôle.
3. Ouvrez `config/database.php` et ajustez si besoin `DB_HOST`, `DB_USER`,
   `DB_PASS` (par défaut : `root` sans mot de passe, ce qui convient à
   XAMPP/WAMP/Laragon par défaut).
4. Deux options pour créer la base :
   - **Recommandé** : ouvrez `http://localhost/<dossier-du-projet>/install.php`
     dans votre navigateur. Le script crée la base `gestion_bancaire_ocr`,
     importe `sql/database.sql` et calcule un hash de mot de passe valide
     pour les comptes de démonstration.
   - **Manuel** : dans phpMyAdmin, créez une base et importez directement
     `sql/database.sql`, puis ouvrez `install.php` une seule fois pour
     recalculer les hashes de mots de passe (l'algorithme `password_hash()`
     dépend de votre installation PHP, un hash pré-calculé ne serait pas fiable).
5. Rendez-vous sur `http://localhost/<dossier-du-projet>/login.php`.
6. Supprimez `install.php` une fois l'installation terminée (bonne pratique
   de sécurité, ce fichier ne demande aucune authentification).

## Identifiants de démonstration

| Rôle          | Email            | Mot de passe |
|---------------|------------------|--------------|
| Administrateur| admin@ocr.com    | password     |
| Utilisateur   | user1@ocr.com    | password     |
| Utilisateur   | user2@ocr.com    | password     |

## Sécurité mise en œuvre

- Requêtes préparées PDO partout (`PDO::ATTR_EMULATE_PREPARES = false`) : aucune concaténation de valeurs utilisateur dans le SQL.
- Mots de passe hachés avec `password_hash()` / vérifiés avec `password_verify()`.
- Sessions PHP `httponly`, régénération de l'ID de session à la connexion (anti-fixation).
- Jeton CSRF (`csrf_token()` / `verify_csrf()`) vérifié sur toutes les requêtes POST (formulaires et endpoints `api/*.php`).
- Échappement systématique via `e()` (alias `htmlspecialchars`) pour toute donnée affichée en HTML (anti-XSS).
- Contrôle des rôles et de la propriété des ressources côté serveur (`require_role()`, vérifications `id_user` dans chaque endpoint), en plus des restrictions d'affichage côté client.
- `.htaccess` interdisant l'accès direct à `config/`, `includes/`, `sql/`, et l'exécution de scripts dans `uploads/`.

## Fonctionnalités

- Authentification (connexion, inscription, mot de passe oublié — démo sans envoi d'email réel, action journalisée), déconnexion.
- Rôles : Administrateur / Utilisateur / Client.
- Import de relevés avec OCR simulé côté navigateur (`js/ocr-engine.js`, inchangé), vérification/correction avant enregistrement en base.
- CRUD complet sur les relevés et leurs mouvements (ajout, modification, suppression, validation/réouverture, recalcul des totaux).
- Historique avec recherche, filtres, tri, pagination, export (Word/Excel/PDF/CSV/JSON/XML via `js/data-tools.js`, inchangé) et import groupé.
- Administration : gestion des utilisateurs (CRUD, activation/désactivation, import/export), journal d'audit consultable et exportable.
- Centre de notifications, profil (informations, mot de passe, photo), paramètres (thème, langue, notifications).
- Formulaire de contact de la page d'accueil relié à une vraie table `message_contact`.

## Notes

- Tout le CSS/JS existant (`css/style.css`, `js/app.js`, `js/data-tools.js`,
  `js/ocr-engine.js`, `assets/css/entree.css`, `assets/js/landing.js`,
  `assets/js/login.js`) a été conservé à l'identique. Seul `assets/js/integration.js`
  a été réécrit pour appeler le vrai backend PHP au lieu d'un stockage local,
  et `assets/js/landing.js` a été légèrement complété pour envoyer réellement
  le formulaire de contact au serveur.
- Les anciens fichiers `js/store.js`, `js/auth.js` et `js/layout.js`
  (stockage `localStorage`/`sessionStorage` et rendu de la coquille côté
  client) ne sont plus utilisés : la session et le rendu de la coquille
  d'application sont désormais gérés par PHP (`includes/auth.php`,
  `includes/header.php`, `includes/footer.php`).
