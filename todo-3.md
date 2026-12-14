## TODO exact — Niveau 3 Partie 1 (à faire dans le code)

### 0) Pré-requis / décisions (à fixer avant de coder) — fait le 14-12-26
- [X] Confirmer la méthode d’envoi e-mail : **réel** (SMTP) ou **simulé** (log fichier / page debug en local). Mettre le choix dans le MD. → simulé (`storage/logs/mail.log` + `/dev/mailbox`), documenté dans l'MD.
- [X] Définir la durée de validité du jeton reset (ex. 30 min / 1 h) et la raison. → 10 min, documenté dans l'MD.
- [X] Définir la durée/validité du jeton de vérification e-mail. → 60 min (`EmailVerificationModel::TTL_MINUTES`, à ajouter aussi dans l'MD).
- [X] Définir la règle “compte non vérifié” : quelles actions sont bloquées (ex. commander oui/non, accès profil, etc.). → connexion bloquée, documenté dans l'MD.
- [X] Définir la règle anti-abus reset : limite par email/IP/période (ex. 3 demandes / 15 min). → 3 demandes / 15 min par e-mail en session.

## Étape 1 — Mot de passe oublié — Terminé le 11-12-26
### DB / schéma (`db/schema.sql` + `db/seed.sql`)
- [X] Ajouter une table `password_reset_token` (ou nom équivalent) :
  - `id`, `user_id` (FK user), `token_hash` (pas le token en clair), `expires_at`, `used_at` (NULL), `created_at`, `ip`/`requested_email` (optionnel utile)
- [X] Index/contraintes utiles (`user_id`, `expires_at`, `used_at`).
- [X] Mettre à jour `seed.sql` si nécessaire (pas obligatoire de seed un token, mais schéma cohérent).

### Modèle / logique
- [X] Créer `app/models/PasswordResetModel.php` (ou méthodes dédiées) :
  - créer un token (générer token aléatoire fort, stocker **hash**)
  - invalider les anciens tokens actifs du user (ou les marquer inutilisables)
  - retrouver token valide (non expiré, non utilisé, hash correspondant)
  - marquer token comme utilisé (`used_at`)
- [X] Ajouter une méthode de mise à jour mot de passe utilisateur (réutiliser `AuthModel::updatePassword()` si adapté).

### Contrôleur / routes
- [X] `AuthController` (ou `PasswordResetController`) :
  - `GET /forgot-password` (formulaire demande)
  - `POST /forgot-password` (traitement demande)
  - `GET /reset-password` (ou `/reset-password/@token`) : vérifier token
  - `POST /reset-password` : enregistrer nouveau mot de passe
- [X] Ajouter routes dans `app/config/routes.php` (groupe `$security`).
- [X] Après reset réussi : invalider token + (recommandé) régénérer session / déconnecter sessions existantes si géré.

### Vues
- [X] `app/views/auth/forgot_password.php` (email)
- [X] `app/views/auth/reset_password.php` (nouveau mdp + confirmation)
- [X] Lien “Mot de passe oublié ?” sur `login.php`.

### Sécurité (obligatoire)
- [X] **Message identique** si email existe ou pas (“Si un compte existe…”).
- [X] CSRF sur POST.
- [X] Token reset : aléatoire, expiration, **usage unique**.
- [X] Stocker le token **haché** en base (pas en clair).
- [X] Limiter les demandes (rate limit simple en session + trace DB par email/IP/période).
- [X] Ne jamais logger le token/mdp (dans l'audit et les logs d'erreur ; le lien apparaît volontairement dans `mail.log`, qui sert de boîte mail simulée).

### Envoi du lien
- [X] Implémenter envoi réel ou simulé :
  - simulé : écrire dans `storage/logs/mail.log` (ou fichier dédié) le lien complet
  - réel : config SMTP + envoi mail
- [X] Documenter la méthode dans `README.md` (section « E-mails simulés », 14-12-26).

## Étape 2 — Vérification de l’adresse e-mail — Terminé le 11-12-26
### DB / schéma
- [X] Ajouter champ de vérification sur `user` (ex. `email_verified_at DATETIME NULL`) **ou** table dédiée de tokens de vérification.
- [X] Ajouter table `email_verification_token` (recommandé) :
  - `id`, `user_id`, `email`, `token_hash`, `expires_at`, `used_at`, `created_at`
- [X] Gérer changement d’email en attente :
  - soit champs `pending_email`, `pending_email_token...`
  - soit table dédiée avec `new_email`
- [X] Mettre à jour `seed.sql` (comptes de démo : vérifiés ou non, selon règle).

### Modèle / logique
- [X] Créer `EmailVerificationModel.php` (ou méthodes User/Auth dédiées) :
  - créer token vérification
  - valider token (non expiré, non utilisé, email correspondant)
  - marquer email vérifié
  - renvoyer un lien (nouveau token, invalider anciens)

### Contrôleur / routes
- [X] À l’inscription (`AuthController::register`) :
  - créer compte (ou créer en non vérifié)
  - générer token vérification + envoyer lien
  - message flash adapté
- [X] Routes :
  - `GET /verify-email` (ou `/verify-email/@token`)
  - `POST /verify-email/resend`
- [X] Changement d’email (profil / futur profil) :
  - ne pas remplacer l’ancienne email tout de suite
  - stocker la nouvelle en attente + envoyer lien de confirmation
  - remplacer seulement après validation

### Vues / UI
- [X] Page/écran “vérifiez votre email” + bouton “Renvoyer le lien”.
- [X] Afficher message clair si token invalide/expiré.

### Règles d’accès
- [X] Définir et appliquer les blocages si email non vérifiée (middleware ou contrôles contrôleur).
- [X] Ajouter message clair de refus/redirection.
- [X] Tester qu’un compte non vérifié ne peut pas accéder aux fonctions bloquées.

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
- [ ] (Recommandé) demande reset mdp / reset réussi / vérification email — étapes 1 et 2 codées mais ces événements ne sont pas encore branchés dans `audit_log`.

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

## Étape 4 — Historique des changements de statut des commandes — Terminé le 11-12-26
### État actuel (déjà en place)
- [X] Déjà présent : table `orders_status`, enregistrement à chaque changement, affichage historique dans le détail commande, transitions contrôlées côté serveur.

### À adapter pour coller au niveau 3
- [X] Vérifier ce que l’énoncé attend exactement :
  - soit conserver `orders_status` et expliquer dans le MD
  - soit ajouter colonnes `old_status` / `new_status` (ou table dédiée conforme)
  - → table `order_status_history` (ancien/nouveau statut) ajoutée, `orders_status` conservée pour le statut courant.
- [X] Si adaptation DB :
  - modifier `db/schema.sql` / `seed.sql`
  - adapter `OrderModel::changeStatus()` pour enregistrer ancien + nouveau statut
  - adapter `history()`/vue détail pour afficher ancien → nouveau
- [X] Conserver le contrôle serveur des transitions (`TRANSITIONS`) et les droits.

## Étape 5 — Tests de sécurité (à faire réellement et noter) — 8 tests sur 9 faits au 14-12-26
- [X] Reset token expiré → refus + message clair (vérifié le 14-12-26 : page « Lien invalide »)
- [X] Reset token déjà utilisé → refus (11-12-26)
- [X] Reset email inconnu → même message que email connu (11-12-26)
- [X] Plusieurs demandes reset rapprochées → limite appliquée (11-12-26)
- [X] Accès `/admin/journal` avec non-admin → 403 (vérifié le 14-12-26)
- [X] Changement de statut non autorisé → refus (403 vérifié le 14-12-26 après correction de `forbidden()`)
- [X] Vérif email : token expiré + invalide → refus avec message clair (14-12-26, ETU 2) ; cas « adresse usurpée » non testé
- [X] Compte non vérifié : accès bloqué selon règle choisie (11-12-26)
- [X] Vérifier qu’aucun mdp/token n’apparaît dans logs/audit (14-12-26 : 0 occurrence dans `audit_log` ; le lien est volontairement présent dans `mail.log`, boîte simulée)

## Étape 6 — Jalon / livrables — en cours
- [X] Mettre à jour `README.md` (setup, comptes démo, méthode d'envoi mail simulé) — fait le 14-12-26.
- [X] Mettre à jour `schema.sql` et `seed.sql`.
- [X] Ajouter les pages/liens menu nécessaires.
- [X] Commits propres — correction, MD et base recréée commités séparément le 14-12-26.
- [ ] Remplir `Avancement_binome_niveau3_partie1.md` (tests réels, journal, répartition, IA, dernier commit) — en cours.

## Ordre conseillé (pratique)
1. Étape 4 (petit ajustement/alignement car déjà partiellement fait)
2. Étape 3 (AuditLog) car utile pour tracer reset/vérif/changements
3. Étape 1 (mot de passe oublié)
4. Étape 2 (vérification email)
5. Étape 5 (tests sécurité) puis Étape 6 (MD + livrables)