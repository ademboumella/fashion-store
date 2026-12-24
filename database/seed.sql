-- ============================================================
--  Données de départ (catégories + produits de démonstration)
--  Exécuté une seule fois, à la création de la base.
-- ============================================================

INSERT INTO categories (id, name) VALUES (1, 'Men'), (2, 'Women');

INSERT INTO sub_categories (id, category_id, name) VALUES
    (1, 1, 'T-Shirts'), (2, 1, 'Pants'), (3, 1, 'Shoes'),
    (4, 2, 'T-Shirts'), (5, 2, 'Pants'), (6, 2, 'Shoes');

INSERT INTO products (id, sub_category_id, title, description, price, image, is_featured) VALUES
 (1, 2, 'Pleated Wide-Leg Trousers', 'High-rise pleated trousers with a relaxed wide leg. Soft beige fabric that pairs with everything.', 5500, '1780233521_6a1c353146729.jpg', 1),
 (2, 1, 'Pleated Linen Shirt', 'Lightweight white shirt with vertical pleats and an open collar. Made for warm days.', 4200, '1780234036_6a1c3734b17bf.jpg', 1),
 (3, 1, 'Linen Shirt Burgundy', 'Breathable linen shirt in a deep burgundy tone. Roll the sleeves for a casual look.', 3900, '1780234235_6a1c37fb057dc.jpg', 1),
 (4, 2, 'Relaxed Straight Trousers', 'Cream straight-cut trousers with a clean drape. Comfortable all day long.', 4800, '1780235711_6a1c3dbf243d5.jpg', 0),
 (5, 5, 'High-Waist Wide Trousers', 'Elegant black high-waist trousers with a flowing wide leg. Office or evening.', 5200, '1780248322_6a1c6f0279658.png', 1),
 (6, 1, 'Classic Pique Polo', 'Ivory cotton pique polo with contrast tipping on the collar and sleeves.', 3500, '1780248508_6a1c6fbcae6f7.jpg', 1),
 (7, 1, 'Ribbed Knit Polo', 'Forest green ribbed knit polo with an open collar. Slim, modern fit.', 3800, '1780248641_6a1c70417ef60.jpg', 1),
 (8, 6, 'Patent Ankle Boots', 'Glossy burgundy patent leather ankle boots with a block heel.', 8900, '1780248876_6a1c712c3b655.jpg', 1),
 (9, 3, 'Leather Chelsea Boots', 'Smooth black leather Chelsea boots with elastic side panels.', 9500, '1780248954_6a1c717a858fa.jpg', 1),
 (10, 3, 'Running Sneakers Triple Black', 'All-black sneakers with visible air cushioning. Everyday comfort.', 12500, '1780249019_6a1c71bb63130.jpg', 0),
 (11, 2, 'Linen Drawstring Trousers', 'Taupe linen trousers with an elastic drawstring waist. Relaxed tapered leg.', 4600, '1780585854_6a21957e8c367.jpg', 0);

INSERT INTO product_sizes (product_id, size, quantity) VALUES
 (1,'S',4),(1,'M',8),(1,'L',6),(1,'XL',2),
 (2,'S',3),(2,'M',5),(2,'L',5),(2,'XL',0),
 (3,'S',6),(3,'M',7),(3,'L',4),(3,'XL',3),
 (4,'S',2),(4,'M',2),(4,'L',1),(4,'XL',0),
 (5,'S',5),(5,'M',6),(5,'L',3),(5,'XL',1),
 (6,'S',8),(6,'M',10),(6,'L',9),(6,'XL',4),
 (7,'S',0),(7,'M',3),(7,'L',2),(7,'XL',0),
 (8,'S',2),(8,'M',4),(8,'L',3),(8,'XL',1),
 (9,'S',3),(9,'M',5),(9,'L',4),(9,'XL',2),
 (10,'S',0),(10,'M',0),(10,'L',0),(10,'XL',0),
 (11,'S',4),(11,'M',6),(11,'L',5),(11,'XL',3);
