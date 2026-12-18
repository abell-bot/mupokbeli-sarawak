-- ============================================================================
-- MUPOK BELI: extra sample orders for the Admin Dashboard demo (Member 8)
-- Run AFTER mupokbeli_complete_export.sql. Adds 18 orders (Oct-Dec 2026) so the
-- charts show a real trend. Safe to run ONCE (order numbers are unique).
-- Does not change product stock; these are historical demo orders.
-- ============================================================================
USE mupokbeli_db;
SET @skip_db_audit_trigger = 1;

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261005-0004',7,'Mohammad Haziq Iman Bin Rosli','0168234567','Lot 402, Lorong Desa Senadin 3A','98000','Miri',1,384.00,0.00,0.00,384.00,'DuitNow_QR','DUIT-500148','Completed','2026-10-05 10:20:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,3,'Songket Sarawak Gold Thread Shawl',320.00,1,320.00 FROM orders WHERE order_number='MB-20261005-0004';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,8,'Kenyah Tree of Life Beaded Wristband',32.00,2,64.00 FROM orders WHERE order_number='MB-20261005-0004';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261012-0005',4,'Dhanushini A/P Balan','0198123456','Lot 12, Jalan Muara Tuang, Taman Desa Ilmu','94300','Kota Samarahan',1,280.00,8.00,0.00,288.00,'SPayGlobal','SPAY-500185','Completed','2026-10-12 15:05:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,5,'Iban Marik Empang Beaded Collar',280.00,1,280.00 FROM orders WHERE order_number='MB-20261012-0005';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261019-0006',9,'Muhammad Nabil bin Has','0138456789','Lot 77, Taman Sri Perkasa, Matang Jaya','93050','Kuching',1,233.00,8.00,0.00,241.00,'FPX_Online_Banking','FPX-500222','Completed','2026-10-19 11:40:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,10,'Bidayuh Tambok Rattan Backpack',145.00,1,145.00 FROM orders WHERE order_number='MB-20261019-0006';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,12,'Melanau Terendak Sun Hat Wall Decor',88.00,1,88.00 FROM orders WHERE order_number='MB-20261019-0006';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261027-0007',5,'Michelle Lahung Kerdua','01123456789','Unit B-10-04, Residensi Universiti, Seksyen 13','40100','Shah Alam',13,379.80,18.00,0.00,397.80,'Dummy_Card','DUMM-500259','Completed','2026-10-27 20:10:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,1,'Pua Kumbu Ikat Table Runner',189.90,2,379.80 FROM orders WHERE order_number='MB-20261027-0007';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261103-0008',8,'Mickellen Rengga Anak James Jamit','0178345678','No. 19, Lorong Pahlawan 7, Jaya Li Hua','96000','Sibu',1,299.70,8.00,0.00,307.70,'DuitNow_QR','DUIT-500296','Completed','2026-11-03 09:30:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,13,'Miniature Carved Sape Display Lute',210.00,1,210.00 FROM orders WHERE order_number='MB-20261103-0008';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,19,'Dayak Shield & Sape Brass Keychain Set',29.90,3,89.70 FROM orders WHERE order_number='MB-20261103-0008';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261109-0009',10,'MupokBeli Lecturer Member','0198002026','Lot 15, Taman Samarindah Baru','94300','Kota Samarahan',1,450.00,0.00,0.00,450.00,'SPayGlobal','SPAY-500333','Cancelled','2026-11-09 13:15:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,2,'Pua Kumbu Ceremonial Wall Tapestry',450.00,1,450.00 FROM orders WHERE order_number='MB-20261109-0009';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261114-0010',6,'Zechariah Vieri Anak Sari','0145678901','No. 25, Jalan Tun Jugah, Tabuan Jaya','93350','Kuching',1,256.00,8.00,0.00,264.00,'FPX_Online_Banking','FPX-500370','Completed','2026-11-14 16:45:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,11,'Sarawak Bemban Reed Floor Mat',160.00,1,160.00 FROM orders WHERE order_number='MB-20261114-0010';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,20,'Kuching Heritage Clay Coaster Set',48.00,2,96.00 FROM orders WHERE order_number='MB-20261114-0010';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261118-0011',7,'Mohammad Haziq Iman Bin Rosli','0168234567','Lot 402, Lorong Desa Senadin 3A','98000','Miri',1,283.00,8.00,0.00,291.00,'Dummy_Card','DUMM-500407','Completed','2026-11-18 12:00:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,15,'Kenyalang Hornbill Wooden Desk Sculpture',155.00,1,155.00 FROM orders WHERE order_number='MB-20261118-0011';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,16,'Engkeramba Carved Hardwood Bookends',128.00,1,128.00 FROM orders WHERE order_number='MB-20261118-0011';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261122-0012',4,'Dhanushini A/P Balan','0198123456','Lot 12, Jalan Muara Tuang, Taman Desa Ilmu','94300','Kota Samarahan',1,265.00,8.00,0.00,273.00,'DuitNow_QR','DUIT-500444','Failed','2026-11-22 18:25:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,14,'Kenyah Kalong Hardwood Wall Shield',265.00,1,265.00 FROM orders WHERE order_number='MB-20261122-0012';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261125-0013',9,'Muhammad Nabil bin Has','0138456789','Lot 77, Taman Sri Perkasa, Matang Jaya','93050','Kuching',1,230.00,8.00,0.00,238.00,'SPayGlobal','SPAY-500481','Completed','2026-11-25 10:50:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,17,'Sarawak Tribal Motif Terracotta Vase',115.00,2,230.00 FROM orders WHERE order_number='MB-20261125-0013';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261204-0014',8,'Mickellen Rengga Anak James Jamit','0178345678','No. 19, Lorong Pahlawan 7, Jaya Li Hua','96000','Sibu',1,265.00,8.00,0.00,273.00,'FPX_Online_Banking','FPX-500518','Confirmed','2026-12-04 14:10:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,7,'Bidayuh Pangiah Coin & Bead Choker',135.00,1,135.00 FROM orders WHERE order_number='MB-20261204-0014';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,6,'Orang Ulu Ceramic Bead Necklace',65.00,2,130.00 FROM orders WHERE order_number='MB-20261204-0014';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261206-0015',5,'Michelle Lahung Kerdua','01123456789','Unit B-10-04, Residensi Universiti, Seksyen 13','40100','Shah Alam',13,320.00,18.00,0.00,338.00,'Dummy_Card','DUMM-500555','Processing','2026-12-06 19:35:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,3,'Songket Sarawak Gold Thread Shawl',320.00,1,320.00 FROM orders WHERE order_number='MB-20261206-0015';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261208-0016',10,'MupokBeli Lecturer Member','0198002026','Lot 15, Taman Samarindah Baru','94300','Kota Samarahan',1,252.00,8.00,0.00,260.00,'DuitNow_QR','DUIT-500592','Confirmed','2026-12-08 11:20:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,4,'Pua Motif Cotton Cushion Cover Pair',78.50,2,157.00 FROM orders WHERE order_number='MB-20261208-0016';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,9,'Penan Woven Ajat Market Tote',95.00,1,95.00 FROM orders WHERE order_number='MB-20261208-0016';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261210-0017',6,'Zechariah Vieri Anak Sari','0145678901','No. 25, Jalan Tun Jugah, Tabuan Jaya','93350','Kuching',1,140.00,8.00,0.00,148.00,'SPayGlobal',NULL,'Pending Payment','2026-12-10 09:05:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,18,'Mini Tajau Dragon Glazed Ceramic Jar',140.00,1,140.00 FROM orders WHERE order_number='MB-20261210-0017';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261212-0018',7,'Mohammad Haziq Iman Bin Rosli','0168234567','Lot 402, Lorong Desa Senadin 3A','98000','Miri',1,469.90,0.00,0.00,469.90,'FPX_Online_Banking','FPX-500666','Processing','2026-12-12 17:30:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,1,'Pua Kumbu Ikat Table Runner',189.90,1,189.90 FROM orders WHERE order_number='MB-20261212-0018';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,5,'Iban Marik Empang Beaded Collar',280.00,1,280.00 FROM orders WHERE order_number='MB-20261212-0018';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261214-0019',4,'Dhanushini A/P Balan','0198123456','Lot 12, Jalan Muara Tuang, Taman Desa Ilmu','94300','Kota Samarahan',1,450.00,0.00,0.00,450.00,'Dummy_Card','DUMM-500703','Confirmed','2026-12-14 13:40:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,2,'Pua Kumbu Ceremonial Wall Tapestry',450.00,1,450.00 FROM orders WHERE order_number='MB-20261214-0019';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261215-0020',9,'Muhammad Nabil bin Has','0138456789','Lot 77, Taman Sri Perkasa, Matang Jaya','93050','Kuching',1,315.80,0.00,0.00,315.80,'DuitNow_QR','DUIT-500740','Completed','2026-12-15 20:15:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,16,'Engkeramba Carved Hardwood Bookends',128.00,2,256.00 FROM orders WHERE order_number='MB-20261215-0020';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,19,'Dayak Shield & Sape Brass Keychain Set',29.90,2,59.80 FROM orders WHERE order_number='MB-20261215-0020';

INSERT INTO orders (order_number,user_id,recipient_name,recipient_phone,delivery_address,postcode,city,state_id,subtotal_amount,shipping_fee,discount_amount,total_amount,payment_method,payment_reference,order_status,created_at) VALUES ('MB-20261216-0021',8,'Mickellen Rengga Anak James Jamit','0178345678','No. 19, Lorong Pahlawan 7, Jaya Li Hua','96000','Sibu',1,224.00,8.00,0.00,232.00,'SPayGlobal','SPAY-500777','Confirmed','2026-12-16 10:25:00');
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,12,'Melanau Terendak Sun Hat Wall Decor',88.00,2,176.00 FROM orders WHERE order_number='MB-20261216-0021';
INSERT INTO order_items (order_id,product_id,product_name_snapshot,unit_price,quantity,line_total) SELECT order_id,20,'Kuching Heritage Clay Coaster Set',48.00,1,48.00 FROM orders WHERE order_number='MB-20261216-0021';

SET @skip_db_audit_trigger = 0;
