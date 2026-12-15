-- Migration Niveau 3 Partie 2 - Etape 2 : seuil d'alerte stock par produit
-- A appliquer sur une base existante (sans recréer la base).

PRAGMA foreign_keys = ON;

ALTER TABLE product
    ADD COLUMN seuil_alerte INTEGER NOT NULL DEFAULT 5 CHECK (seuil_alerte >= 0);

-- Valeurs de démonstration (ajuster selon les produits existants)
UPDATE product SET seuil_alerte = 5  WHERE id = 1; -- Robe fluide
UPDATE product SET seuil_alerte = 10 WHERE id = 2; -- T-shirt coton
UPDATE product SET seuil_alerte = 10 WHERE id = 3; -- Sac a main
UPDATE product SET seuil_alerte = 5  WHERE id = 4; -- Chemise oversize
UPDATE product SET seuil_alerte = 3  WHERE id = 5; -- Jupe plisee
