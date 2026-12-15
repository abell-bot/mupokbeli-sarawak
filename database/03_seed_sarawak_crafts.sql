-- ============================================================================
-- MUPOK BELI: SARAWAK TRADITIONAL CRAFTS
-- File: 03_seed_sarawak_crafts.sql
-- Module Owner: Member 2 (Marcella Markus - 104863)
-- Purpose:
--   Seeds Malaysian states, sample Admin & Member accounts, 5 Sarawak Craft
--   categories, 20 Sarawak Craft products, sample orders, and audit log history.
-- ============================================================================

USE mupokbeli_db;

-- Temporarily pause DB audit trigger while loading initial seed catalog
SET @skip_db_audit_trigger = 1;

-- ----------------------------------------------------------------------------
-- 1. Seed All 16 Malaysian States & Federal Territories (Section 5 Dropdown)
-- ----------------------------------------------------------------------------
INSERT INTO states (state_name, shipping_zone, base_shipping_rm) VALUES
('Sarawak', 'Sarawak', 8.00),
('Sabah', 'Sabah_Labuan', 14.00),
('W.P. Labuan', 'Sabah_Labuan', 14.00),
('Johor', 'Peninsular', 18.00),
('Kedah', 'Peninsular', 18.00),
('Kelantan', 'Peninsular', 18.00),
('Melaka', 'Peninsular', 18.00),
('Negeri Sembilan', 'Peninsular', 18.00),
('Pahang', 'Peninsular', 18.00),
('Perak', 'Peninsular', 18.00),
('Perlis', 'Peninsular', 18.00),
('Pulau Pinang', 'Peninsular', 18.00),
('Selangor', 'Peninsular', 18.00),
('Terengganu', 'Peninsular', 18.00),
('W.P. Kuala Lumpur', 'Peninsular', 18.00),
('W.P. Putrajaya', 'Peninsular', 18.00);

-- ----------------------------------------------------------------------------
-- 2. Seed All 8 Team Members + Dedicated Lecturer Test Accounts
-- Every account has its own uniquely salted PHP PASSWORD_BCRYPT hash:
--   * Team Accounts (8 members)        : Kraf@Sarawak2026
--   * Lecturer Admin (admin@mupokbeli.my)   : Admin@Mupok2026!
--   * Lecturer Member (member@mupokbeli.my) : Member@Mupok2026!
-- ----------------------------------------------------------------------------
INSERT INTO users (full_name, email, phone, address_line, postcode, city, state_id, password_hash, role) VALUES
-- Administrators (user_id 1..3)
('Marcella Markus', 'marcella.104863@mupokbeli.my', '0128765432', 'Lot 88, Jalan Datuk Mohammad Musa', '94300', 'Kota Samarahan', 1, '$2y$10$AxVwfANsjLXTrmDwhTbXreqULBlBlCZtSkW.oLzx3Z.FZNz1tq3Na', 'admin'),
('Hafiq Rashdan Bin Rashidi', 'hafiq.104284@mupokbeli.my', '0138899123', 'No. 14, Carpenter Street Heritage Row', '93000', 'Kuching', 1, '$2y$10$G.uRpMyfSKIdrIsx01xuKe0JE1MfdeZoT6FjaedcLBxC0LdaCr/h6', 'admin'),
('MupokBeli Lecturer Admin', 'admin@mupokbeli.my', '0128002026', 'UNIMAS Faculty of Computer Science and IT', '94300', 'Kota Samarahan', 1, '$2y$10$xlfWRt7iEeEQM3pOGKgcYuMvrn92f6jWuu0/v6UzKUR/RJ0E94MVO', 'admin'),

-- Registered Members - Team Members & Lecturer Member Account (user_id 4..10)
('Dhanushini A/P Balan', 'dhanushini.103867@mupokbeli.my', '0198123456', 'Lot 12, Jalan Muara Tuang, Taman Desa Ilmu', '94300', 'Kota Samarahan', 1, '$2y$10$/uowFdSXowtRJT0FDXbafeNuT/R9McY8kPJ0e7.RuTJJCkIupR2/.', 'member'),
('Michelle Lahung Kerdua', 'michelle.104956@mupokbeli.my', '01123456789', 'Unit B-10-04, Residensi Universiti, Seksyen 13', '40100', 'Shah Alam', 13, '$2y$10$Q/nETOAwhTZRVzI90WadYuJH.XK4lYmfMEBkUsTtZ6N6I3IKkga2e', 'member'),
('Zechariah Vieri Anak Sari', 'zechariah.106772@mupokbeli.my', '0145678901', 'No. 25, Jalan Tun Jugah, Tabuan Jaya', '93350', 'Kuching', 1, '$2y$10$A8xt9EcMbQxHJ28JwU7QW.yqS77IUMHAiCiH4kJJ5xZ.fAsxT5OcC', 'member'),
('Mohammad Haziq Iman Bin Rosli', 'haziq.105015@mupokbeli.my', '0168234567', 'Lot 402, Lorong Desa Senadin 3A', '98000', 'Miri', 1, '$2y$10$wTTmxyU81cJ11SGz9HTf3.oGf1BpkR93KajFsZX.UwK26VVWXReby', 'member'),
('Mickellen Rengga Anak James Jamit', 'mickellen.104966@mupokbeli.my', '0178345678', 'No. 19, Lorong Pahlawan 7, Jaya Li Hua', '96000', 'Sibu', 1, '$2y$10$.bcoVkFRoYFosZiW41dJ/OqCuAJKG34X9waXTSrmwtZyKS4fZ6n7W', 'member'),
('Muhammad Nabil bin Has', 'nabil.105258@mupokbeli.my', '0138456789', 'Lot 77, Taman Sri Perkasa, Matang Jaya', '93050', 'Kuching', 1, '$2y$10$7Sq12eVNXPDf5STPTpOFAO4gUKTLbAH6nOOG.LTqBlwAqqJKel8cq', 'member'),
('MupokBeli Lecturer Member', 'member@mupokbeli.my', '0198002026', 'Lot 15, Taman Samarindah Baru', '94300', 'Kota Samarahan', 1, '$2y$10$MuQKlRBMeBpkJ50dZkKH4uwNelCDU2j4sNnAQ8Gy2l7y8jkltx.ey', 'member');

-- ----------------------------------------------------------------------------
-- 3. Seed 5 Sarawak Traditional Craft Categories (Brief requires >= 4)
-- ----------------------------------------------------------------------------
INSERT INTO categories (category_name, category_slug, description) VALUES
('Pua Kumbu & Woven Textiles', 'pua-kumbu-textiles', 'Handwoven Iban cotton textiles, ikat table runners, and Songket Sarawak accessories.'),
('Sarawak Traditional Beadwork', 'sarawak-beadwork', 'Authentic Orang Ulu, Bidayuh, and Iban glass and ceramic beaded necklaces, bracelets, and collars.'),
('Rattan & Bemban Basketry', 'rattan-bemban-basketry', 'Hand-plaited Penan Ajat totes, Bidayuh Tambok backpacks, and Bemban reed mats.'),
('Borneo Wood & Hornbill Carvings', 'borneo-wood-carvings', 'Intricate Kenyah, Kayan, and Iban hardwood shields, Sape miniatures, and wall motifs.'),
('Sarawak Heritage Pottery & Souvenirs', 'sarawak-pottery-souvenirs', 'Traditional tribal motif clay jars, vase ceramics, and handcrafted cultural keepsakes.');

-- ----------------------------------------------------------------------------
-- 4. Seed 20 Authentic Sarawak Craft Products (Brief requires >= 20)
-- Every item strictly satisfies Section 5 field rules:
--   * Name 3-100 chars, unique per category
--   * Description 20-1000 chars
--   * Price > 0 up to 99,999.99 (2 decimal places)
--   * Stock 0-9,999
-- ----------------------------------------------------------------------------
INSERT INTO products (category_id, product_name, description, price, stock, image_file, is_available) VALUES
-- Category 1: Pua Kumbu & Woven Textiles (4 items)
(1, 'Pua Kumbu Ikat Table Runner', 'Handwoven natural-dyed cotton table runner featuring traditional Iban Bungai Nuing motifs from Kapit artisans.', 189.90, 15, 'pua-kumbu-01.webp', 1),
(1, 'Pua Kumbu Ceremonial Wall Tapestry', 'Large heritage ikat cloth woven using traditional backstrap loom techniques with deep engkerabai brown and terracotta dyes.', 450.00, 4, 'pua-kumbu-02.webp', 1),
(1, 'Songket Sarawak Gold Thread Shawl', 'Elegant Malay Sarawak hand-embroidered shawl woven with fine metallic gold threads in classic pucuk rebung patterns.', 320.00, 8, 'songket-shawl-01.webp', 1),
(1, 'Pua Motif Cotton Cushion Cover Pair', 'Set of two 45cm square cushion covers crafted from thick woven cotton inspired by Kapit river vine patterns.', 78.50, 25, 'pua-cushion-01.webp', 1),

-- Category 2: Sarawak Traditional Beadwork (4 items)
(2, 'Iban Marik Empang Beaded Collar', 'Vibrant hand-stitched traditional Iban ceremonial shoulder collar crafted with thousands of fine glass seed beads.', 280.00, 6, 'marik-empang-01.webp', 1),
(2, 'Orang Ulu Ceramic Bead Necklace', 'Hand-painted Lawas and Ba Kelalan clay ceramic beads strung with brass spacers in classic Dayak geometric motifs.', 65.00, 30, 'orang-ulu-beads-01.webp', 1),
(2, 'Bidayuh Pangiah Coin & Bead Choker', 'Traditional Bidayuh highland choker combining red, yellow, and black glass beads with decorative brass charms.', 135.00, 12, 'bidayuh-pangiah-01.webp', 1),
(2, 'Kenyah Tree of Life Beaded Wristband', 'Adjustable woven seed-bead bracelet showcasing the iconic Kenyah Kayu Aren (Tree of Life) motif in navy and gold.', 32.00, 45, 'kenyah-wristband-01.webp', 1),

-- Category 3: Rattan & Bemban Basketry (4 items)
(3, 'Penan Woven Ajat Market Tote', 'Durable black-and-natural split rattan market bag handwoven by Penan women weavers in Baram, Miri.', 95.00, 20, 'penan-ajat-01.webp', 1),
(3, 'Bidayuh Tambok Rattan Backpack', 'Authentic cylindrical rattan and bark-strap carrying basket traditionally used in Padawan villages, ideal as home decor.', 145.00, 9, 'bidayuh-tambok-01.webp', 1),
(3, 'Sarawak Bemban Reed Floor Mat', 'Cooling natural bemban reed mat woven with intricate geometric Sarawakian borders for living spaces.', 160.00, 11, 'bemban-mat-01.webp', 1),
(3, 'Melanau Terendak Sun Hat Wall Decor', 'Iconic conical Melanau sun hat finely woven from sago palm leaf strips with colorful Mukah embroidery.', 88.00, 14, 'melanau-terendak-01.webp', 1),

-- Category 4: Borneo Wood & Hornbill Carvings (4 items)
(4, 'Miniature Carved Sape Display Lute', 'Hand-carved 45cm decorative wooden replica of the Orang Ulu Sape boat lute painted with swirling Belaga motifs.', 210.00, 7, 'mini-sape-01.webp', 1),
(4, 'Kenyah Kalong Hardwood Wall Shield', 'Carved local hardwood decorative miniature shield featuring traditional protective Dayak curl reliefs.', 265.00, 3, 'kenyah-shield-01.webp', 1),
(4, 'Kenyalang Hornbill Wooden Desk Sculpture', 'Hand-carved and hand-painted Rhinoceros Hornbill figurine mounted on a polished Borneo timber base.', 155.00, 10, 'hornbill-carving-01.webp', 1),
(4, 'Engkeramba Carved Hardwood Bookends', 'Pair of heavy carved Sarawakian timber bookends shaped with classic longhouse pillar scroll patterns.', 128.00, 16, 'carved-bookends-01.webp', 1),

-- Category 5: Sarawak Heritage Pottery & Souvenirs (4 items)
(5, 'Sarawak Tribal Motif Terracotta Vase', 'Hand-thrown Kuching terracotta clay jar etched and glazed with traditional Dayak spiral motifs—our signature MupokBeli piece.', 115.00, 18, 'sarawak-vase-01.webp', 1),
(5, 'Mini Tajau Dragon Glazed Ceramic Jar', 'Decorative 22cm glazed stoneware jar inspired by heirloom Borneo Tajau vessels with embossed relief detailing.', 140.00, 2, 'mini-tajau-01.webp', 1),
(5, 'Dayak Shield & Sape Brass Keychain Set', 'Gift box of three antique-finish brass keychains sculpted after Sarawak cultural icons: Sape, Terendak, and Hornbill.', 29.90, 60, 'brass-keychain-01.webp', 1),
(5, 'Kuching Heritage Clay Coaster Set', 'Set of four kiln-fired ceramic drink coasters imprinted with Pua Kumbu and Orang Ulu relief patterns.', 48.00, 35, 'clay-coasters-01.webp', 1);

-- Re-enable DB audit triggers!
SET @skip_db_audit_trigger = 0;

-- ----------------------------------------------------------------------------
-- 5. Seed Sample Orders & Line Items (For Live Dashboard & Audit Log Demo)
-- ----------------------------------------------------------------------------
INSERT INTO orders (
    order_number, user_id, recipient_name, recipient_phone, delivery_address,
    postcode, city, state_id, subtotal_amount, shipping_fee, discount_amount,
    total_amount, payment_method, payment_reference, order_status, created_at
) VALUES
('MB-20261128-0001', 4, 'Dhanushini A/P Balan', '0198123456', 'Lot 12, Jalan Muara Tuang, Taman Desa Ilmu', '94300', 'Kota Samarahan', 1, 254.90, 0.00, 0.00, 254.90, 'SPayGlobal', 'SPAY-998120', 'Completed', '2026-11-28 10:15:00'),
('MB-20261201-0002', 6, 'Zechariah Vieri Anak Sari', '0145678901', 'No. 25, Jalan Tun Jugah, Tabuan Jaya', '93350', 'Kuching', 1, 95.00, 8.00, 0.00, 103.00, 'DuitNow_QR', 'DNQR-441209', 'Processing', '2026-12-01 14:30:00'),
('MB-20261203-0003', 5, 'Michelle Lahung Kerdua', '01123456789', 'Unit B-10-04, Residensi Universiti, Seksyen 13', '40100', 'Shah Alam', 13, 325.00, 0.00, 0.00, 325.00, 'FPX_Online_Banking', 'FPX-775431', 'Confirmed', '2026-12-03 19:45:00');

INSERT INTO order_items (order_id, product_id, product_name_snapshot, unit_price, quantity, line_total) VALUES
(1, 1, 'Pua Kumbu Ikat Table Runner', 189.90, 1, 189.90),
(1, 6, 'Orang Ulu Ceramic Bead Necklace', 65.00, 1, 65.00),
(2, 9, 'Penan Woven Ajat Market Tote', 95.00, 1, 95.00),
(3, 14, 'Kenyah Kalong Hardwood Wall Shield', 265.00, 1, 265.00),
(3, 19, 'Dayak Shield & Sape Brass Keychain Set', 30.00, 2, 60.00);

-- ----------------------------------------------------------------------------
-- 6. Seed Realistic Sample Admin Audit Logs (Demonstrating Price, Stock & Order Status)
-- ----------------------------------------------------------------------------
INSERT INTO audit_logs (
    admin_id, action_type, entity_type, entity_id, target_label,
    field_changed, old_value, new_value, source_channel, ip_address, remarks, created_at
) VALUES
(1, 'PRICE_CHANGE', 'product', 19, 'Dayak Shield & Sape Brass Keychain Set', 'price', 'RM 30.00', 'RM 29.90', 'PHP_APP', '127.0.0.1', 'Year-end Sarawak craft promotional adjustment', '2026-12-02 09:20:00'),
(1, 'STOCK_CHANGE', 'product', 18, 'Mini Tajau Dragon Glazed Ceramic Jar', 'stock', '8', '2', 'PHP_APP', '127.0.0.1', 'Physical stock recount at Kuching studio', '2026-12-02 11:05:00'),
(2, 'ORDER_STATUS_CHANGE', 'order', 1, 'MB-20261128-0001', 'order_status', 'Processing', 'Completed', 'PHP_APP', '127.0.0.1', 'Delivered via Pos Laju tracking PL882910MY', '2026-11-30 16:40:00'),
(2, 'ORDER_STATUS_CHANGE', 'order', 2, 'MB-20261201-0002', 'order_status', 'Confirmed', 'Processing', 'PHP_APP', '127.0.0.1', 'Craft packed with protective bubble wrap', '2026-12-02 15:12:00');
