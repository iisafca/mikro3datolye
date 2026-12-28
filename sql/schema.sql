-- Mikro 3D Atölye veritabanı şeması.
-- Not: admin.php yeni tabloları ve sütunları ilk girişte kendisi oluşturur; bu dosya belge ve sıfırdan kurulum içindir.

CREATE TABLE IF NOT EXISTS products(
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, category VARCHAR(80) NOT NULL DEFAULT 'Genel',
 price DECIMAL(10,2) NOT NULL DEFAULT 0, description TEXT, image VARCHAR(80), shopier_url VARCHAR(300),
 active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 seo_title VARCHAR(70) NULL,
 shopier_id VARCHAR(20) NULL, shp_state VARCHAR(10) NULL, shp_data TEXT NULL) CHARSET=utf8mb4;   -- seo_title: isteğe bağlı Google başlığı (boşsa ürün adı)
-- Shopier eşitleme (panel-shopier.php): shopier_id = Shopier ürün numarası; shp_state = new (onay bekliyor) / ignored (siteye alınmadı) / gone (Shopier'den kalktı, bildirim bekliyor) / off (kalktı, görüldü);
-- shp_data = son eşitlemede Shopier'de görülen ad, fiyat, açıklama özeti ve ilk fotoğraf (yalnız Shopier'de değişen alanlar siteye yazılır).
-- settings: shp_v, shp_last (son eşitleme), shp_upd (güncellenen ürün adları), shp_err (son hata).
-- settings: ozelgun_mod (oto|kapali), ozelgun_gun (kaç gün önce, varsayılan 14), ozelgun_kapali (kullanılmayan temalar, virgüllü), ozelgun_erken (şimdiden açılan tema|son gün), ozelgun_not_<tema> (üst şerit yazısı). Eski yilbasi/yilbasi_not yalnız ozelgun_mod yokken okunur. Bkz. site/ozelgun.php.

-- Ürün galerisi ve müşteri yorumları (panel-vitrin.php). product_images.src = Shopier adresi; file boşsa kayıt gösterilmez ama silinen fotoğraf geri gelmesin diye durur.
CREATE TABLE IF NOT EXISTS product_images(
 id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, file VARCHAR(80) NOT NULL DEFAULT '', src VARCHAR(255) NULL,
 sort INT NOT NULL DEFAULT 0, INDEX(product_id)) CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS reviews(
 id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NULL, source VARCHAR(30) NOT NULL DEFAULT 'Dolap', author VARCHAR(60) NOT NULL DEFAULT '',
 body VARCHAR(1000) NOT NULL DEFAULT '', image VARCHAR(80) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0,
 active TINYINT(1) NOT NULL DEFAULT 1) CHARSET=utf8mb4;

-- Stok: filament ve diğer malzemeler. Birim maliyet = pack_price / pack_size (örn. 650 ₺ / 1000 g).
CREATE TABLE IF NOT EXISTS materials(
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, kind VARCHAR(60) NOT NULL DEFAULT 'Filament',
 color VARCHAR(60), hex VARCHAR(7) NULL, unit VARCHAR(20) NOT NULL DEFAULT 'g', qty DECIMAL(12,2) NOT NULL DEFAULT 0,
 min_qty DECIMAL(12,2) NOT NULL DEFAULT 0, pack_price DECIMAL(10,2) NOT NULL DEFAULT 0, pack_size DECIMAL(12,2) NOT NULL DEFAULT 1000,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) CHARSET=utf8mb4;

-- Panel ayarları (elektrik birim fiyatı, yazıcı gücü).
CREATE TABLE IF NOT EXISTS settings(k VARCHAR(40) PRIMARY KEY, v VARCHAR(255) NOT NULL) CHARSET=utf8mb4;

-- settings: ofis_anahtar (plaza ofisi okuma anahtarının sha256 özeti), ofis_tarih. Bkz. site/panel-ofis.php, site/ofis-veri.php.
-- Panel ayarlarındaki maliyet oranları: kwh_price, printer_watt, printer_price, printer_life (saat), maint_hour (₺/sa), labor_rate (₺/sa), fail_pct (%).

-- Baskılar. Maliyetler kayıt anındaki fiyatlarla saklanır; sonradan değişen filament fiyatı ya da oranlar eski kayıtları etkilemez.
-- Tam maliyet = material + power + machine (amortisman + bakım) + labor (labor_min × ücret) + risk (fire payı) + extra.
CREATE TABLE IF NOT EXISTS prints(
 id INT AUTO_INCREMENT PRIMARY KEY, printed_on DATE NOT NULL, title VARCHAR(150) NOT NULL, qty INT NOT NULL DEFAULT 1,
 hours DECIMAL(6,2) NOT NULL DEFAULT 0, labor_min DECIMAL(8,2) NOT NULL DEFAULT 0,
 material_cost DECIMAL(10,2) NOT NULL DEFAULT 0, power_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
 machine_cost DECIMAL(10,2) NOT NULL DEFAULT 0, labor_cost DECIMAL(10,2) NOT NULL DEFAULT 0, risk_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
 extra_cost DECIMAL(10,2) NOT NULL DEFAULT 0, sale_price DECIMAL(10,2) NOT NULL DEFAULT 0, status VARCHAR(20) NOT NULL DEFAULT 'ok',
 deducted TINYINT(1) NOT NULL DEFAULT 0, notes TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(printed_on)) CHARSET=utf8mb4;

-- Bir baskıda kullanılan malzemeler (renkler). Ad ve renk, malzeme silinse de kalsın diye kopyalanır.
CREATE TABLE IF NOT EXISTS print_materials(
 id INT AUTO_INCREMENT PRIMARY KEY, print_id INT NOT NULL, material_id INT NULL, name VARCHAR(150) NOT NULL, color VARCHAR(60),
 hex VARCHAR(7), unit VARCHAR(20) NOT NULL DEFAULT 'g', amount DECIMAL(12,2) NOT NULL DEFAULT 0, cost DECIMAL(10,2) NOT NULL DEFAULT 0,
 INDEX(print_id)) CHARSET=utf8mb4;

-- Satışlar. Kâr = adet × birim fiyat − komisyon − kargo − adet × birim maliyet.
CREATE TABLE IF NOT EXISTS sales(
 id INT AUTO_INCREMENT PRIMARY KEY, sold_on DATE NOT NULL, print_id INT NULL, title VARCHAR(150) NOT NULL, qty INT NOT NULL DEFAULT 1,
 unit_price DECIMAL(10,2) NOT NULL DEFAULT 0, unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0, fee DECIMAL(10,2) NOT NULL DEFAULT 0,
 shipping DECIMAL(10,2) NOT NULL DEFAULT 0, channel VARCHAR(30) NOT NULL DEFAULT 'Diğer', customer VARCHAR(120), notes TEXT,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(sold_on), INDEX(print_id)) CHARSET=utf8mb4;

-- Bağlantılar sayfası (/linkler, ürünlerle gönderilen QR kod buraya açılır). Panelin "Linkler" sekmesinden yönetilir.
-- Sayfanın alt yazısı ve notu settings tablosunda: lk_sub, lk_note.
CREATE TABLE IF NOT EXISTS links(
 id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(60) NOT NULL, subtitle VARCHAR(100) NOT NULL DEFAULT '',
 url VARCHAR(500) NOT NULL, icon VARCHAR(20) NOT NULL DEFAULT 'link', color VARCHAR(20) NOT NULL DEFAULT 'b-sun',
 sort INT NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1) CHARSET=utf8mb4;

-- Rehber yazıları (/rehber/...). Panelin "Yazılar" sekmesinden yönetilir. body: paneldeki kısa yazım biçimi (## başlık, - madde, **kalın**, [metin](link)).
CREATE TABLE IF NOT EXISTS posts(
 id INT AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(80) NOT NULL, title VARCHAR(160) NOT NULL, description VARCHAR(300) NOT NULL DEFAULT '',
 body MEDIUMTEXT, image VARCHAR(80) NULL, published TINYINT(1) NOT NULL DEFAULT 0, published_on DATE NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY(slug), INDEX(published,published_on)) CHARSET=utf8mb4;
