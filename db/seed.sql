-- =====================================================
-- Donnees de demonstration : Shein.anay
-- Comptes de demonstration : utilisateur@example.com,
-- gestionnaire@example.com et admin@example.com
-- Mot de passe commun : "pwd123"
-- =====================================================

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

INSERT INTO role (id, nom) VALUES
    (1, 'Utilisateur'),
    (2, 'Gestionnaire'),
    (3, 'Administrateur')
ON CONFLICT(id) DO UPDATE SET nom = excluded.nom;

INSERT INTO user
    (id, nom, prenom, email, pending_email, email_verified_at, mot_de_passe, role_id, estvalid)
VALUES
    (1, 'Martin', 'Alice', 'utilisateur@example.com', NULL, '2026-12-01 00:00:00', '$2y$10$d8KeKLA4vMjyPFr8tkc/f.Y2SvDKdraqcRxua83oTUD0o0YKNswYe', 1, 1),
    (2, 'Durand', 'Lea', 'gestionnaire@example.com', NULL, '2026-12-01 00:00:00', '$2y$10$d8KeKLA4vMjyPFr8tkc/f.Y2SvDKdraqcRxua83oTUD0o0YKNswYe', 2, 1),
    (3, 'Diallo', 'Sami', 'admin@example.com', NULL, '2026-12-01 00:00:00', '$2y$10$d8KeKLA4vMjyPFr8tkc/f.Y2SvDKdraqcRxua83oTUD0o0YKNswYe', 3, 1)
ON CONFLICT(id) DO UPDATE SET
    nom = excluded.nom,
    prenom = excluded.prenom,
    email = excluded.email,
    pending_email = excluded.pending_email,
    email_verified_at = excluded.email_verified_at,
    mot_de_passe = excluded.mot_de_passe,
    role_id = excluded.role_id,
    estvalid = excluded.estvalid;

INSERT OR IGNORE INTO categorie (id, nom) VALUES
    (1, 'Robes'),
    (2, 'Hauts'),
    (3, 'Accessoires');

-- Le produit 5 est supprimé logiquement (deleted_at) pour tester la corbeille.
INSERT OR IGNORE INTO product
    (id, nom, prix_unit, description, stock, seuil_alerte, categorie_id, deleted_at)
VALUES
    (1, 'Robe fluide', 29.90, 'Robe legere pour la saison estivale.', 12, 5, 1, NULL),
    (2, 'T-shirt coton', 14.50, 'T-shirt basique en coton.', 30, 5, 2, NULL),
    (3, 'Sac a main', 24.00, 'Sac a main compact pour tous les jours.', 8, 5, 3, NULL),
    (4, 'Chemise oversize', 32.00, 'Chemise ample a manches longues.', 5, 5, 2, NULL),
    (5, 'Jupe plisee', 27.50, 'Jupe plisee taille haute.', 7, 5, 1, '2026-11-30 09:00:00');

-- Images locales servies par le serveur web depuis public/assets/images/products/.
INSERT OR IGNORE INTO image_produit (id, product_id, lien, rang) VALUES
    (1, 1, '/assets/images/products/robe-fluide-1.jpg', 1),
    (2, 1, '/assets/images/products/robe-fluide-2.jpg', 2),
    (3, 1, '/assets/images/products/robe-fluide-3.jpg', 3),
    (4, 2, '/assets/images/products/t-shirt-coton-1.jpg', 1),
    (5, 2, '/assets/images/products/t-shirt-coton-2.jpg', 2),
    (6, 3, '/assets/images/products/sac-a-main-1.jpg', 1),
    (7, 3, '/assets/images/products/sac-a-main-2.jpg', 2),
    (8, 3, '/assets/images/products/sac-a-main-3.jpg', 3),
    (9, 4, '/assets/images/products/chemise-oversize-1.jpg', 1),
    (10, 4, '/assets/images/products/chemise-oversize-2.png', 2),
    (11, 5, '/assets/images/products/jupe-plisee-1.jpg', 1),
    (12, 5, '/assets/images/products/jupe-plisee-2.jpg', 2);

-- Une ligne « prix courant » (date_fin NULL) par produit, pour que update()
-- puisse clore le prix en cours avant d'en insérer un nouveau.
INSERT OR IGNORE INTO historique_prix (id, product_id, PU, date_fin) VALUES
    (1, 1, 34.90, '2026-10-31 23:59:59'),
    (2, 2, 16.00, '2026-11-15 23:59:59'),
    (3, 3, 22.00, '2026-11-20 23:59:59'),
    (4, 1, 29.90, NULL),
    (5, 2, 14.50, NULL),
    (6, 3, 24.00, NULL),
    (7, 4, 32.00, NULL),
    (8, 5, 27.50, NULL);

-- La commande 3 est supprimée logiquement : elle sert à tester la corbeille.
INSERT INTO "order" (id, client_id, montant, "date", deleted_at) VALUES
    (1, 1, 44.40, '2026-12-01 10:30:00', NULL),
    (2, 1, 83.50, '2026-12-05 15:45:00', NULL),
    (3, 1, 14.50, '2026-12-07 14:20:00', '2026-12-08 08:00:00')
ON CONFLICT(id) DO UPDATE SET
    client_id = excluded.client_id,
    montant = excluded.montant,
    "date" = excluded."date",
    deleted_at = excluded.deleted_at;

INSERT OR IGNORE INTO orderline (id, order_id, product_id, qte, prix) VALUES
    (1, 1, 1, 1, 29.90),
    (2, 1, 2, 1, 14.50),
    (3, 2, 3, 1, 24.00),
    (4, 2, 4, 1, 32.00),
    (5, 2, 5, 1, 27.50),
    (6, 3, 2, 1, 14.50);

INSERT OR IGNORE INTO order_status (id, code, libelle, ordre, actif) VALUES
    (1, 'draft',     'Brouillon', 1, 1),
    (2, 'validated', 'Validée',   2, 1),
    (3, 'delivered', 'Livrée',    3, 1),
    (4, 'cancelled', 'Annulée',   4, 1);

-- Historique des statuts : le statut courant est la derniere ligne.
INSERT OR IGNORE INTO orders_status (id, order_id, user_id, status_id, commentaire, "date") VALUES
    (1, 1, 1, 1, 'Commande créée par le client.',  '2026-12-01 10:30:00'),
    (2, 1, 2, 2, 'Commande validée par le gestionnaire.', '2026-12-01 11:00:00'),
    (3, 2, 1, 1, 'Commande créée par le client.',  '2026-12-05 15:45:00'),
    (4, 2, 2, 2, 'Commande validée.', '2026-12-05 16:10:00'),
    (5, 2, 2, 3, 'Colis remis au client.', '2026-12-06 09:00:00'),
    (6, 3, 1, 1, 'Commande créée par le client.', '2026-12-07 14:20:00');

-- Historique des changements de statut (niveau 3) : ancien statut -> nouveau statut.
INSERT OR IGNORE INTO order_status_history (id, order_id, user_id, ancien_statut, nouveau_statut, "date") VALUES
    (1, 1, 2, 'draft',     'validated', '2026-12-01 11:00:00'),
    (2, 2, 2, 'draft',     'validated', '2026-12-05 16:10:00'),
    (3, 2, 2, 'validated', 'delivered', '2026-12-06 09:00:00');

COMMIT;