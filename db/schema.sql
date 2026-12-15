-- =====================================================
-- Base de données : SQLite
-- =====================================================

PRAGMA foreign_keys = ON;

-- =====================================================
-- Table : role
-- =====================================================
CREATE TABLE role (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    nom  TEXT NOT NULL UNIQUE
);

-- =====================================================
-- Table : user
-- =====================================================
CREATE TABLE user (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    nom               TEXT NOT NULL,
    prenom            TEXT NOT NULL,
    email             TEXT NOT NULL UNIQUE,
    pending_email     TEXT NULL UNIQUE,
    email_verified_at DATETIME NULL,
    mot_de_passe      TEXT NOT NULL,
    date_ajout        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    role_id           INTEGER NOT NULL,
    estvalid INTEGER NOT NULL DEFAULT 1 CHECK (estvalid IN (0, 1)),
    FOREIGN KEY (role_id) REFERENCES role(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- =====================================================
-- Table : categorie
-- =====================================================
CREATE TABLE categorie (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    nom  TEXT NOT NULL UNIQUE
);

-- =====================================================
-- Table : product
-- =====================================================
CREATE TABLE product (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    nom          TEXT NOT NULL,
    prix_unit    REAL NOT NULL CHECK (prix_unit >= 0),
    description  TEXT,
    stock        INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    seuil_alerte INTEGER NOT NULL DEFAULT 5 CHECK (seuil_alerte >= 0),
    categorie_id INTEGER NOT NULL,
    deleted_at   DATETIME NULL,
    FOREIGN KEY (categorie_id) REFERENCES categorie(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- =====================================================
-- Table : image_produit
-- =====================================================
CREATE TABLE image_produit (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    lien       TEXT NOT NULL,
    rang       INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES product(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- =====================================================
-- Table : historique_prix
-- =====================================================
CREATE TABLE historique_prix (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    PU         REAL NOT NULL CHECK (PU >= 0),
    date_fin   DATETIME,
    FOREIGN KEY (product_id) REFERENCES product(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- =====================================================
-- Table : order
-- =====================================================
CREATE TABLE "order" (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    montant  REAL NOT NULL CHECK (montant >= 0),
    "date"   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    FOREIGN KEY (client_id) REFERENCES user(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- =====================================================
-- Table : orderline
-- =====================================================
CREATE TABLE orderline (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    qte        INTEGER NOT NULL CHECK (qte > 0),
    prix       REAL NOT NULL CHECK (prix >= 0),
    FOREIGN KEY (order_id) REFERENCES "order"(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES product(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- =====================================================
-- Table : order_status (référentiel des statuts)
-- =====================================================
CREATE TABLE order_status (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    code    TEXT NOT NULL UNIQUE,
    libelle TEXT NOT NULL,
    ordre   INTEGER NOT NULL DEFAULT 0,
    actif   INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

-- =====================================================
-- Table : orders_status (historique des statuts)
-- Le statut courant est la derniere ligne (date puis id).
-- =====================================================
CREATE TABLE orders_status (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id    INTEGER NOT NULL,
    user_id     INTEGER NOT NULL,
    status_id   INTEGER NOT NULL,
    commentaire TEXT,
    "date"      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES "order"(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES user(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (status_id) REFERENCES order_status(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- =====================================================
-- Table : audit_log (journal des actions sensibles)
-- user_id reste NULL pour une connexion échouée sur une
-- adresse inconnue : on ne journalise jamais le mot de passe
-- ni le jeton envoyé, seulement des informations de contexte.
-- =====================================================
CREATE TABLE audit_log (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NULL,
    action      TEXT NOT NULL,
    target_type TEXT NULL,
    target_id   INTEGER NULL,
    details     TEXT NULL,
    ip          TEXT NULL,
    user_agent  TEXT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

CREATE INDEX idx_audit_log_created_at ON audit_log(created_at);
CREATE INDEX idx_audit_log_action ON audit_log(action);
CREATE INDEX idx_audit_log_user_id ON audit_log(user_id);
-- Table : order_status_history (historique des changements de statut)
-- Ajout niveau 3 : ancien statut / nouveau statut / auteur / date.
-- =====================================================
CREATE TABLE order_status_history (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER NOT NULL,
    user_id        INTEGER NOT NULL,
    ancien_statut  TEXT NOT NULL,
    nouveau_statut TEXT NOT NULL,
    "date"         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES "order"(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES user(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- =====================================================
-- Table : password_reset_token (mot de passe oublié)
-- =====================================================
CREATE TABLE password_reset_token (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at    DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip_address TEXT,
    FOREIGN KEY (user_id) REFERENCES user(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE INDEX idx_password_reset_token_user ON password_reset_token(user_id);
CREATE INDEX idx_password_reset_token_expires ON password_reset_token(expires_at);

-- =====================================================
-- Table : email_verification_token (vérification e-mail)
-- =====================================================
CREATE TABLE email_verification_token (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL,
    email      TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at    DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE INDEX idx_email_verification_token_user ON email_verification_token(user_id);
CREATE INDEX idx_email_verification_token_expires ON email_verification_token(expires_at);

-- Index utiles aux écrans de corbeille (deleted_at IS NOT NULL).
CREATE INDEX idx_product_deleted_at ON product(deleted_at);
CREATE INDEX idx_order_deleted_at ON "order"(deleted_at);

-- =====================================================
-- Table : user_preference (préférences de l'utilisateur)
-- Aucune ligne n'est créée à l'inscription : elle apparaît
-- quand l'utilisateur enregistre ses choix.
-- =====================================================
CREATE TABLE user_preference (
    user_id       INTEGER PRIMARY KEY,
    langue        TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    FOREIGN KEY (user_id) REFERENCES user(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);
