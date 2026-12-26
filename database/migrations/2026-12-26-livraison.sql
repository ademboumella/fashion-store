-- ============================================================
--  Prix de livraison par wilaya — mise à jour de la base en ligne (Supabase, 2026-12-26)
--  AJOUT SEULEMENT : une table vide ; aucune ligne existante n'est modifiée.
--  À appliquer AVANT de mettre en ligne ce code (le nouveau code lit cette table, l'ancien l'ignore).
--  Table vide = les prix d'avant, jusqu'au premier « Save prices » dans Admin > Delivery.
-- ============================================================

CREATE TABLE fashion.delivery_prices (
    wilaya     INTEGER PRIMARY KEY,
    desk_price INTEGER NOT NULL CHECK (desk_price BETWEEN 0 AND 99999),
    home_price INTEGER NOT NULL CHECK (home_price BETWEEN 0 AND 99999)
);

-- Le compte du site lit et change les prix (il n'en supprime jamais)
GRANT SELECT, INSERT, UPDATE ON fashion.delivery_prices TO fashion_app;
