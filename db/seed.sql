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
    (id, nom, prenom, email, mot_de_passe, role_id, estvalid)
VALUES
    (1, 'Martin', 'Alice', 'utilisateur@example.com', '$2y$10$d8KeKLA4vMjyPFr8tkc/f.Y2SvDKdraqcRxua83oTUD0o0YKNswYe', 1, 1),
    (2, 'Durand', 'Lea', 'gestionnaire@example.com', '$2y$10$d8KeKLA4vMjyPFr8tkc/f.Y2SvDKdraqcRxua83oTUD0o0YKNswYe', 2, 1),
    (3, 'Diallo', 'Sami', 'admin@example.com', '$2y$10$d8KeKLA4vMjyPFr8tkc/f.Y2SvDKdraqcRxua83oTUD0o0YKNswYe', 3, 1)
ON CONFLICT(id) DO UPDATE SET
    nom = excluded.nom,
    prenom = excluded.prenom,
    email = excluded.email,
    mot_de_passe = excluded.mot_de_passe,
    role_id = excluded.role_id,
    estvalid = excluded.estvalid;

INSERT OR IGNORE INTO categorie (id, nom) VALUES
    (1, 'Robes'),
    (2, 'Hauts'),
    (3, 'Accessoires');

INSERT OR IGNORE INTO product
    (id, nom, prix_unit, description, url_image, categorie_id)
VALUES
    (1, 'Robe fluide', 29.90, 'Robe legere pour la saison estivale.', 'https://placehold.co/600x800?text=Robe', 1),
    (2, 'T-shirt coton', 14.50, 'T-shirt basique en coton.', 'https://placehold.co/600x800?text=T-shirt', 2),
    (3, 'Sac a main', 24.00, 'Sac a main compact pour tous les jours.', 'https://placehold.co/600x800?text=Sac', 3),
    (4, 'Chemise oversize', 32.00, 'Chemise ample a manches longues.', 'https://placehold.co/600x800?text=Chemise', 2),
    (5, 'Jupe plisee', 27.50, 'Jupe plisee taille haute.', 'https://placehold.co/600x800?text=Jupe', 1);

INSERT OR IGNORE INTO historique_prix (id, product_id, PU, date_fin) VALUES
    (1, 1, 34.90, '2026-10-31 23:59:59'),
    (2, 2, 16.00, '2026-11-15 23:59:59'),
    (3, 3, 22.00, '2026-11-20 23:59:59');

INSERT INTO "order" (id, client_id, montant, "date") VALUES
    (1, 1, 44.40, '2026-12-01 10:30:00'),
    (2, 1, 83.50, '2026-12-05 15:45:00')
ON CONFLICT(id) DO UPDATE SET
    client_id = excluded.client_id,
    montant = excluded.montant,
    "date" = excluded."date";

INSERT OR IGNORE INTO orderline (id, order_id, product_id, qte, prix) VALUES
    (1, 1, 1, 1, 29.90),
    (2, 1, 2, 1, 14.50),
    (3, 2, 3, 1, 24.00),
    (4, 2, 4, 1, 32.00),
    (5, 2, 5, 1, 27.50);

COMMIT;