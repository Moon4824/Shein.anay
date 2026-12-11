## TODO exact — Niveau 3 Partie 1 (à faire dans le code)

### 0) Pré-requis / décisions (à fixer avant de coder)
- [ ] Confirmer la méthode d’envoi e-mail : **réel** (SMTP) ou **simulé** (log fichier / page debug en local). Mettre le choix dans le MD.
- [ ] Définir la durée de validité du jeton reset (ex. 30 min / 1 h) et la raison.
- [ ] Définir la durée/validité du jeton de vérification e-mail.
- [ ] Définir la règle “compte non vérifié” : quelles actions sont bloquées (ex. commander oui/non, accès profil, etc.).
- [ ] Définir la règle anti-abus reset : limite par email/IP/période (ex. 3 demandes / 15 min).

## Étape 1 — Mot de passe oublié
### DB / schéma (`db/schema.sql` + `db/seed.sql`)
- [ ] Ajouter une table `password_reset_token` (ou nom équivalent) :
  - `id`, `user_id` (FK user), `token_hash` (pas le token en clair), `expires_at`, `used_at` (NULL), `created_at`, `ip`/`requested_email` (optionnel utile)
- [ ] Index/contraintes utiles (`user_id`, `expires_at`, `used_at`).
- [ ] Mettre à jour `seed.sql` si nécessaire (pas obligatoire de seed un token, mais schéma cohérent).

### Modèle / logique
- [ ] Créer `app/models/PasswordResetModel.php` (ou méthodes dédiées) :
  - créer un token (générer token aléatoire fort, stocker **hash**)
  - invalider les anciens tokens actifs du user (ou les marquer inutilisables)
  - retrouver token valide (non expiré, non utilisé, hash correspondant)
  - marquer token comme utilisé (`used_at`)
- [ ] Ajouter une méthode de mise à jour mot de passe utilisateur (réutiliser `AuthModel::updatePassword()` si adapté).

### Contrôleur / routes
- [ ] `AuthController` (ou `PasswordResetController`) :
  - `GET /forgot-password` (formulaire demande)
  - `POST /forgot-password` (traitement demande)
  - `GET /reset-password` (ou `/reset-password/@token`) : vérifier token
  - `POST /reset-password` : enregistrer nouveau mot de passe
- [ ] Ajouter routes dans `app/config/routes.php` (groupe `$security`).
- [ ] Après reset réussi : invalider token + (recommandé) régénérer session / déconnecter sessions existantes si géré.

### Vues
- [ ] `app/views/auth/forgot_password.php` (email)
- [ ] `app/views/auth/reset_password.php` (nouveau mdp + confirmation)
- [ ] Lien “Mot de passe oublié ?” sur `login.php`.

### Sécurité (obligatoire)
- [ ] **Message identique** si email existe ou pas (“Si un compte existe…”).
- [ ] CSRF sur POST.
- [ ] Token reset : aléatoire, expiration, **usage unique**.
- [ ] Stocker le token **haché** en base (pas en clair).
- [ ] Limiter les demandes (rate limit simple en session + trace DB par email/IP/période).
- [ ] Ne jamais logger le token/mdp.

### Envoi du lien
- [ ] Implémenter envoi réel ou simulé :
  - simulé : écrire dans `storage/logs/mail.log` (ou fichier dédié) le lien complet
  - réel : config SMTP + envoi mail
- [ ] Documenter la méthode dans `README.md`.

## Étape 2 — Vérification de l’adresse e-mail
### DB / schéma
- [ ] Ajouter champ de vérification sur `user` (ex. `email_verified_at DATETIME NULL`) **ou** table dédiée de tokens de vérification.
- [ ] Ajouter table `email_verification_token` (recommandé) :
  - `id`, `user_id`, `email`, `token_hash`, `expires_at`, `used_at`, `created_at`
- [ ] Gérer changement d’email en attente :
  - soit champs `pending_email`, `pending_email_token...`
  - soit table dédiée avec `new_email`
- [ ] Mettre à jour `seed.sql` (comptes de démo : vérifiés ou non, selon règle).

### Modèle / logique
- [ ] Créer `EmailVerificationModel.php` (ou méthodes User/Auth dédiées) :
  - créer token vérification
  - valider token (non expiré, non utilisé, email correspondant)
  - marquer email vérifié
  - renvoyer un lien (nouveau token, invalider anciens)

### Contrôleur / routes
- [ ] À l’inscription (`AuthController::register`) :
  - créer compte (ou créer en non vérifié)
  - générer token vérification + envoyer lien
  - message flash adapté
- [ ] Routes :
  - `GET /verify-email` (ou `/verify-email/@token`)
  - `POST /verify-email/resend`
- [ ] Changement d’email (profil / futur profil) :
  - ne pas remplacer l’ancienne email tout de suite
  - stocker la nouvelle en attente + envoyer lien de confirmation
  - remplacer seulement après validation

### Vues / UI
- [ ] Page/écran “vérifiez votre email” + bouton “Renvoyer le lien”.
- [ ] Afficher message clair si token invalide/expiré.

### Règles d’accès
- [ ] Définir et appliquer les blocages si email non vérifiée (middleware ou contrôles contrôleur).
- [ ] Ajouter message clair de refus/redirection.
- [ ] Tester qu’un compte non vérifié ne peut pas accéder aux fonctions bloquées.

## Étape 3 — Journal des actions sensibles (AuditLog) — Terminé le 11-12-26
### DB / schéma
- [X] Ajouter table `audit_log` (ou `AuditLog`) :
  - `id`, `user_id` (nullable si échec login inconnu), `action`, `target_type`, `target_id` (nullable), `details` (texte court JSON/texte), `ip`, `user_agent` (optionnel), `created_at`
- [X] Index (`created_at`, `action`, `user_id`).

### Service / modèle
- [X] Créer `AuditLogModel.php` avec méthode simple `log(...)`.
- [X] Centraliser un helper (ex. `audit_log(...)`) pour éviter les oublis.
- [X] **Ne jamais enregistrer** mots de passe, tokens, données sensibles.

### Actions à journaliser (minimum demandé + utile)
- [X] Connexion échouée (email tenté masqué/normalisé, pas le mdp)
- [X] Connexion réussie (optionnel mais utile)
- [X] Suppression logique produit/commande
- [X] Restauration (si action sensible dans ton projet)
- [X] Suppression définitive produit/commande
- [X] Changement de rôle
- [X] Activation / désactivation d'un compte (ajout utile)
- [ ] (Recommandé) demande reset mdp / reset réussi / vérification email — dépend des étapes 1 et 2, à brancher quand elles seront codées.

### Interface admin
- [X] Route `GET /admin/journal` (middleware admin uniquement).
- [X] Contrôleur `AuditLogController` (ou `AdminController` dédié).
- [X] Vue `app/views/admin/audit_log.php` :
  - liste paginée
  - filtres `action`, `utilisateur`, `date/from/to`
  - affichage lisible (date, utilisateur, action, cible)

**Vérifications faites le 11-12-26 :** `/admin/journal` renvoie 403 pour un
compte non administrateur et 200 pour l'administrateur ; un échec de connexion,
une connexion réussie et un changement de rôle apparaissent dans le journal ;
aucun mot de passe ni jeton n'a été retrouvé dans la table `audit_log`.

## Étape 4 — Historique des changements de statut des commandes
### État actuel (déjà en place)
- [ ] Déjà présent : table `orders_status`, enregistrement à chaque changement, affichage historique dans le détail commande, transitions contrôlées côté serveur.

### À adapter pour coller au niveau 3
- [ ] Vérifier ce que l’énoncé attend exactement :
  - soit conserver `orders_status` et expliquer dans le MD
  - soit ajouter colonnes `old_status` / `new_status` (ou table dédiée conforme)
- [ ] Si adaptation DB :
  - modifier `db/schema.sql` / `seed.sql`
  - adapter `OrderModel::changeStatus()` pour enregistrer ancien + nouveau statut
  - adapter `history()`/vue détail pour afficher ancien → nouveau
- [ ] Conserver le contrôle serveur des transitions (`TRANSITIONS`) et les droits.

## Étape 5 — Tests de sécurité (à faire réellement et noter)
- [ ] Reset token expiré → refus + message clair
- [ ] Reset token déjà utilisé → refus
- [ ] Reset email inconnu → même message que email connu
- [ ] Plusieurs demandes reset rapprochées → limite appliquée
- [ ] Accès `/admin/journal` avec non-admin → 403
- [ ] Changement de statut non autorisé → refus (403 ou message métier selon cas)
- [ ] Vérif email : token expiré/invalide/usurpé email → refus
- [ ] Compte non vérifié : accès bloqué selon règle choisie
- [ ] Vérifier qu’aucun mdp/token n’apparaît dans logs/audit

## Étape 6 — Jalon / livrables
- [ ] Mettre à jour `README.md` (setup, comptes démo, méthode d’envoi mail simulé/réel).
- [ ] Mettre à jour `schema.sql` et `seed.sql`.
- [ ] Ajouter les pages/liens menu nécessaires.
- [ ] Commits propres.
- [ ] Remplir `Avancement_binome_niveau3_partie1.md` (tests réels, journal, répartition, IA, dernier commit).

## Ordre conseillé (pratique)
1. Étape 4 (petit ajustement/alignement car déjà partiellement fait)
2. Étape 3 (AuditLog) car utile pour tracer reset/vérif/changements
3. Étape 1 (mot de passe oublié)
4. Étape 2 (vérification email)
5. Étape 5 (tests sécurité) puis Étape 6 (MD + livrables)