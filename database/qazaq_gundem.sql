-- Qazaq Gündem teslim dosyası; yeni kurulum içindir.
SET NAMES utf8mb4;
SET time_zone = '+05:00';
-- =====================================================================
-- Qazaq Gündem - Veritabanı Şeması
-- Proje: Web Tabanlı Programlama Dersi Haber Portalı
-- Karakter Seti: UTF-8 (utf8mb4) / utf8mb4_unicode_ci
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `qazaq_gundem_db`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `qazaq_gundem_db`;

-- ---------------------------------------------------------------------
-- 1. Tablo: users (Yöneticiler)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Tablo: categories (Kategoriler)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL,
    `display_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_slug` (`slug`),
    KEY `idx_categories_order` (`display_order` ASC, `id` ASC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Tablo: news (Haberler)
-- Görsel (image_url) öğretmen yönergesi gereği zorunludur (NOT NULL).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `news` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `summary` VARCHAR(500) NOT NULL,
    `content` MEDIUMTEXT NOT NULL,
    `image_url` VARCHAR(255) NOT NULL,
    `source_name` VARCHAR(100) NOT NULL,
    `source_url` VARCHAR(255) NULL DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `published_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_news_slug` (`slug`),
    KEY `idx_news_featured_published` (`is_featured`, `published_at` DESC, `id` DESC),
    KEY `idx_news_published` (`published_at` DESC, `id` DESC),
    KEY `idx_news_category` (`category_id`, `published_at` DESC),
    CONSTRAINT `fk_news_category`
        FOREIGN KEY (`category_id`)
        REFERENCES `categories` (`id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Tablo: events (Etkinlikler)
-- Tarih ve saat ayrılmıştır. Sargable indeks araması için bileşik indeks mevcuttur.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `events` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `event_date` DATE NOT NULL,
    `event_time` TIME NOT NULL,
    `location` VARCHAR(255) NOT NULL,
    `image_url` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_events_slug` (`slug`),
    KEY `idx_events_datetime` (`event_date` ASC, `event_time` ASC, `id` ASC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Tablo: menus (Dinamik Navigasyon Menüsü)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `menus` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(100) NOT NULL,
    `url` VARCHAR(255) NOT NULL,
    `display_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `target` VARCHAR(20) NOT NULL DEFAULT '_self',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_menus_active_order` (`is_active`, `display_order` ASC, `id` ASC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;
-- =====================================================================
-- Qazaq Gündem - Başlangıç Verileri (Kategoriler ve Menü)
-- =====================================================================

USE `qazaq_gundem_db`;

-- 1. Kategoriler (Categories)
INSERT INTO `categories` (`id`, `name`, `slug`, `display_order`) VALUES
(1, 'Gündem', 'gundem', 1),
(2, 'Ekonomi', 'ekonomi', 2),
(3, 'Kültür ve Sanat', 'kultur-sanat', 3),
(4, 'Bilim ve Teknoloji', 'bilim-teknoloji', 4),
(5, 'Eğitim', 'egitim', 5),
(6, 'Spor', 'spor', 6),
(7, 'Turizm', 'turizm', 7)
ON DUPLICATE KEY UPDATE id=id;

-- 2. Dinamik Navigasyon Menüsü (Menus)
INSERT INTO `menus` (`id`, `title`, `url`, `display_order`, `is_active`, `target`) VALUES
(1, 'Ana Sayfa', 'index.php', 1, 1, '_self'),
(2, 'Gündem', 'kategori.php?slug=gundem', 2, 1, '_self'),
(3, 'Ekonomi', 'kategori.php?slug=ekonomi', 3, 1, '_self'),
(4, 'Kültür ve Sanat', 'kategori.php?slug=kultur-sanat', 4, 1, '_self'),
(5, 'Bilim ve Teknoloji', 'kategori.php?slug=bilim-teknoloji', 5, 1, '_self'),
(6, 'Eğitim', 'kategori.php?slug=egitim', 6, 1, '_self'),
(7, 'Spor', 'kategori.php?slug=spor', 7, 1, '_self'),
(8, 'Turizm', 'kategori.php?slug=turizm', 8, 1, '_self'),
(9, 'Etkinlikler', 'etkinlikler.php', 9, 1, '_self')
ON DUPLICATE KEY UPDATE id=id;

-- 30 Kasım 2026 editoryal seçkisi. Satırlar slug ile korunur; mevcut kayıtlar silinmez.
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'gundem'),'Kazakistan’da yerel meclis seçimlerine katılım yüzde 58,55 oldu','yerel-meclis-secimleri-katilim','Merkez Seçim Komisyonunun açıkladığı ilk verilere göre, 29 Kasım’daki erken yerel seçimlerde en yüksek katılım Türkistan bölgesinde kaydedildi.','Kazakistan’da 29 Kasım’da düzenlenen erken yerel meclis seçimlerinde sandığa katılım, Merkez Seçim Komisyonunun ilk verilerine göre ülke genelinde yüzde 58,55 oldu. Bu oran, bölge seçim komisyonlarından gelen veriler bir araya getirilerek hesaplandı.\n\nQazinform’un aktardığı verilere göre Türkistan bölgesi yüzde 77,58 ile ilk sırada yer aldı. Almatı kentinde ise katılım yüzde 37,70’te kaldı. Açıklanan rakamlar sandığa giden seçmenlerin oranını gösteriyor; adayların kazandığı sandalye sayısını göstermiyor.','assets/images/news/november-2026-01.jpg','Qazinform (Kazinform)','https://qazinform.com/news/voter-turnout-reaches-5855-in-snap-maslikhat-elections-30bf8a','2026-11-29 20:44:00',1) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'gundem'),'Tokayev kamu yönetimi reformu için komisyon kurdu','kamu-yonetimi-reform-komisyonu','Cumhurbaşkanlığı kararnamesiyle oluşturulan komisyon, kamu yönetiminde reform önceliklerini ve kapsamlı plan önerilerini değerlendirecek.','Kazakistan Cumhurbaşkanı Kasım Cömert Tokayev, kamu yönetimi sisteminin geliştirilmesine yönelik bir kararname imzaladı. Kararnameyle kurulan komisyon, reformun hangi alanlara öncelik vereceğini ve nasıl yürütüleceğini belirlemekle görevlendirildi.\n\nKomisyon ayrıca kamu yönetimine ilişkin kapsamlı reform planı hazırlanırken sunulan önerileri inceleyecek. Stratejik Planlama ve Reformlar Ajansı komisyonun çalışmalarını yürüten kurum olarak belirlendi. Kararname reformun hazırlık çerçevesini kuruyor; tek tek düzenlemelerin yürürlüğe girdiği anlamına gelmiyor.','assets/images/news/november-2026-02.jpg','Qazinform (Kazinform)','https://qazinform.com/news/president-tokayev-greenlights-new-commission-to-overhaul-public-administration-92b677','2026-11-26 10:22:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'ekonomi'),'Baiterek 2027’de ekonomiye 8 trilyon tenge destek planlıyor','baiterek-2027-ekonomi-destegi','Ulusal yatırım holdinginin 2027 planında imalat, altyapı, tarım ve konut yatırımları öne çıkıyor.','Kazakistan’ın ulusal yatırım holdingi Baiterek, 2027’de ekonomiyi desteklemek için 8 trilyon tenge finansman sağlamayı planlıyor. Başbakan Oljas Bektenov’un başkanlığındaki yönetim kurulu toplantısında holdingin yıllık bütçesi ve performans göstergeleri onaylandı.\n\nPlanlanan desteğin 1,17 trilyon tengesinin imalat, altyapı ve tarım sanayisindeki sabit sermaye yatırımlarına yönlendirilmesi bekleniyor. Holdingin katıldığı konut projelerinde ise yaklaşık 2,7 milyon metrekarelik alan hedefleniyor. Holding, yatırımlar için piyasalardan finansman sağlamayı ve ticari bankaların katılımını değerlendirmeyi sürdürecek.','assets/images/news/november-2026-03.jpg','Qazinform (Kazinform)','https://qazinform.com/news/baiterek-holding-to-allocate-175-billion-to-support-kazakhstans-economy-in-2027-900741/amp','2026-11-27 12:50:00',1) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'ekonomi'),'Kazakistan’ın dokuz aylık dış ticaret fazlası 20,1 milyar dolara ulaştı','kazakistan-dis-ticaret-fazlasi','Finansçılar Birliği analizine göre ihracatın ithalattan daha hızlı artması, yılın ilk dokuz ayında dış ticaret fazlasını büyüttü.','Qazinform’un Kazakistan Finansçılar Birliği Analiz Merkezinden aktardığı verilere göre, 2026’nın ocak–eylül döneminde dış ticaret hacmi yüzde 11,8 artarak 116,8 milyar dolara ulaştı. Dış ticaret fazlası ise yüzde 75,7 artışla 20,1 milyar dolar oldu.\n\nİhracat yüzde 18,1 artarken ithalattaki artış yüzde 4’te kaldı. İhracat artışına en büyük katkıyı mineral ürünler sağladı; metal ürünleri ile tarımsal ve hayvansal ürünler de artışa katkıda bulundu. Petrol üretimi ve ihracat miktarı gerilese de dünya fiyatları petrol ihracatı gelirlerini destekledi.','assets/images/news/november-2026-04.jpg','Qazinform (Kazinform)','https://qazinform.com/news/kazakhstans-trade-surplus-defies-oil-production-decline-a7f3a3/amp','2026-11-26 14:43:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'kultur-sanat'),'Astana Opera, Tomyris balesini ilk kez sahneledi','astana-opera-tomyris-balesi','Kazakistan’ın bağımsızlığının 35. yılı için hazırlanan bale, Massaget hükümdarı Tomyris’in öyküsünü müzik ve dansla anlatıyor.','Astana Opera, 26 ve 27 Kasım’da Tomyris balesinin dünya prömiyerine ev sahipliği yaptı. Tiyatronun kendi yaratıcı ekibinin hazırladığı ilk tam uzunlukta ulusal bale, seyirciyi MÖ altıncı yüzyılın bozkırına götürüyor. Öykünün merkezinde Massaget hükümdarı Tomyris ve oğlu Spargapises var.\n\nBesteci Hamit Şangaliyev ve koreograf Sultanbek Gumar, müzikle sahne hareketlerini birlikte geliştirdi. Bestede sıbızgı ve saz sırnay gibi geleneksel çalgılara yer verilirken kostümlerde Saka sanatının hayvan motiflerinden esinlenildi. Yapım, klasik bale öğelerini çağdaş koreografi ve Kazak dansıyla bir araya getiriyor.','assets/images/news/november-2026-05.jpg','Qazinform (Kazinform)','https://qazinform.com/news/from-the-great-steppe-to-the-world-stage-astana-opera-premieres-tomyris-6a47e9','2026-11-26 17:27:00',1) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'kultur-sanat'),'Kazak Sinema Günleri Milano’da üç filmle düzenlendi','milano-kazak-sinema-gunleri','16–19 Kasım’daki gösterim programı, Kazak sinemasından iki tarihî anlatı ile bir müzisyen biyografisini İtalyan seyirciyle buluşturdu.','Milano’da düzenlenen Kazak Sinema Günleri’nin açılışı CityLife Anteo sinemasında yapıldı. Açılışa Kazakistan’ın İtalya Büyükelçiliği ve Şaken Aymanov Kazakhfilm stüdyosundan temsilciler de katıldı.\n\nProgramda aile bağlarını ve dayanıklılığı konu alan Anaga aparar jol, hükümdar Tomyris’in öyküsünü anlatan Tomiris ve şarkıcı Amre Kaşaubayev’in yaşamına odaklanan Amre gösterildi. Qazinform’un Kültür ve Enformasyon Bakanlığından aktardığına göre seçki, Kazak sinemasını ve ülkenin kültürel mirasını İtalya’da tanıtmayı amaçladı.','assets/images/news/november-2026-06.jpg','Qazinform (Kazinform)','https://qazinform.com/news/milan-discovers-kazakhstan-through-cinema-155baf','2026-11-20 06:30:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'bilim-teknoloji'),'Al-Farabi Üniversitesi gazeteciler için Kazakça yapay zekâ aracı geliştirdi','kazakca-ai-qazmedia-gazetecilik','AI-QazMedia, gazetecilerin uzun metinleri özetlemesine ve arşivlerden derlediği bilgileri düzenlemesine yardımcı oluyor.','Al-Farabi Kazak Millî Üniversitesinden beş araştırmacı, gazetecilere yönelik Kazakça AI-QazMedia platformunu kullanıma açtı. Bilim ve Yükseköğretim Bakanlığının Qazinform’a aktardığı bilgilere göre platformun veri tabanında gazete ve dergi arşivleri de dâhil olmak üzere yaklaşık 300 bin makale bulunuyor.\n\nAraç, uzun metinlerin ana noktalarını çıkarabiliyor ve istenen bilgileri tabloya dönüştürebiliyor. Ekip ileride röportaj soruları hazırlamaya ve ses kayıtlarını yazıya aktarmaya yardımcı olacak özellikler eklemeyi planlıyor. Bu ses özellikleri henüz geliştirme planında.','assets/images/news/november-2026-07.jpg','Qazinform (Kazinform)','https://qazinform.com/news/researchers-unveil-kazakh-language-ai-model-for-journalists-b75569','2026-11-28 15:24:00',1) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'bilim-teknoloji'),'Kazakistan Kurultayı yasa taslağında yapay zekâdan yararlandı','kurultay-yapay-zeka-yasa-taslagi','AI-Quryltai sisteminin ilk uygulamalarından biri çocukların dijital ortamdaki güvenliğine ilişkin yasa taslağı oldu.','Kazakistan Parlamentosu Kurultay, yasa hazırlığına destek olmak üzere AI-Quryltai sistemini deniyor. Qazinform’un haberine göre sistem, çocukların dijital güvenliğine ilişkin taslak hazırlanırken mevcut risklerin ve uluslararası uygulamaların incelenmesinde kullanıldı.\n\nSistemin hukuk modülü, mevzuat hükümleri arasındaki ilişkileri ve olası tutarsızlıkları tarayabiliyor. Platform hâlen geliştirme ve pilot deneme aşamasında. Yasa metninin içeriğine karar verme ve uzman incelemesini yürütme sorumluluğu milletvekilleri ve ilgili uzmanlarda kalıyor.','assets/images/news/november-2026-08.jpg','Qazinform (Kazinform)','https://qazinform.com/news/kazakhstans-ai-quryltai-platform-to-support-lawmaking-at-every-stage-5bb3d1/amp','2026-11-25 19:48:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'egitim'),'Serikbayev Doğu Kazakistan Teknik Üniversitesi araştırma statüsü aldı','serikbayev-arastirma-universitesi','Öskemen’deki üniversite, yeni statüyle akademik programlarını araştırma ve sanayi ihtiyaçlarına göre geliştirebilecek.','Öskemen’de bulunan Serikbayev Doğu Kazakistan Teknik Üniversitesine araştırma üniversitesi statüsü verildi. Bilim ve Yükseköğretim Bakanlığına göre bu statü, eğitim programlarını güncellemek ve üniversitede geliştirilen teknolojilerin üretime aktarılmasını desteklemek için daha geniş yetki sağlıyor.\n\nÜniversite, AB’nin Horizon Europe programındaki TiBeRIUM projesinde titanyum ve berilyum için çevreye daha duyarlı işleme yöntemleri üzerine çalışıyor. Ekim ayında açılan Kritik Malzemeler ve Sürdürülebilir Metalurji Enstitüsü de kritik metaller, atık geri dönüşümü ve çevresel etkinin azaltılması konularına odaklanıyor.','assets/images/news/november-2026-09.jpg','Qazinform (Kazinform)','https://qazinform.com/news/kazakhstan-grants-research-university-status-to-ektu-25a917','2026-11-24 22:29:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'egitim'),'Astana 2027 sonuna kadar 21 yeni okul açmayı planlıyor','astana-yeni-okul-plani','Belediyenin planı, başkentte tek vardiyada yaklaşık 41 bin 500 öğrencilik ek kapasite yaratmayı hedefliyor.','Astana Belediye Başkanı Jenis Kasımbek, başkentteki okul kapasitesini artırmak için 2027 sonuna kadar 21 okul daha açmayı planladıklarını açıkladı. Yeni okulların tek vardiyada yaklaşık 41 bin 500 öğrenciye yer sağlaması hedefleniyor.\n\nKasımbek’in açıklamasına göre 2026’da dokuz okul inşa edilip açıldı; yıl sonuna kadar iki okulun daha açılması öngörülüyor. Belediye, yeni binaların yanı sıra öğretmen yetiştirmeyi de destekliyor. Planın amacı, öğrenci sayısındaki artış nedeniyle oluşan yer açığını azaltmak.','assets/images/news/november-2026-10.jpg','Qazinform (Kazinform)','https://qazinform.com/news/astana-plans-to-open-21-more-schools-by-end-of-2027-f79261','2026-11-25 16:07:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'spor'),'Batırhan Töleuğali Astana’da tekvando gümüşü kazandı','toleugali-tekvando-gumus-astana','Kazak sporcu, Dünya Tekvando Grand Prix Finali’nin erkekler 80 kilo kategorisinde ikinci oldu.','Batırhan Töleuğali, Astana’da düzenlenen 2026 Dünya Tekvando Grand Prix Finali’nde erkekler 80 kilo kategorisinde gümüş madalya kazandı. Turizm ve Spor Bakanlığından aktarılan bilgiye göre bu, ev sahibi Kazakistan’ın turnuvadaki ilk madalyasıydı.\n\nTöleuğali finale giden yolda 2025 dünya şampiyonu Brezilyalı Henrique Marques Rodrigues Fernandes’i yendi. Çeyrek finalde Artem Mytarev’i, yarı finalde Gürcistanlı Zurab Kintsurashvili’yi geçti. Altın madalya maçını İranlı Radin Zeinali kazandı.','assets/images/news/november-2026-11.jpg','Qazinform (Kazinform)','https://qazinform.com/news/batyrkhan-toleugali-wins-silver-medal-at-taekwondo-grand-prix-final-in-astana-52524e','2026-11-28 20:05:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'spor'),'Kazak judocular Taşkent’te beş madalya kazandı','taskent-kazak-judocular-bes-madalya','Kazakistan, Taşkent’te düzenlenen yıldızlar judo turnuvasını bir altın, iki gümüş ve iki bronz madalyayla tamamladı.','Kazakistan’ın yıldız judocuları, Taşkent’teki Saber Tashkent Grand Prix Cadets turnuvasında beş kez kürsüye çıktı. Qazinform’un Kazakistan Millî Olimpiyat Komitesinden aktardığı bilgilere göre takımın madalya dağılımı bir altın, iki gümüş ve iki bronz oldu.\n\nKazakistan’ın altın madalyası, kadınlar 40 kiloda mücadele eden Adiya Zhanakhmet’ten geldi. Özbekistan’ın başkentindeki turnuva, yıldız kategorisinde düzenlendi.','assets/images/news/november-2026-12.jpg','Qazinform (Kazinform)','https://qazinform.com/news/kazakh-judokas-pocket-5-medals-at-grand-prix-in-tashkent-b7bd96','2026-11-25 17:40:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'turizm'),'Almatı SuperSki için açılış hedefi Aralık 2028','almati-superski-acilis-hedefi','Kazakistan hükümeti, Almatı’daki yeni kayak merkezi projesinde teleferik temelleri ve tesis tasarımına ilişkin ilerlemeyi değerlendirdi.','Başbakan Oljas Bektenov, Kazakh Tourism Development yönetim kurulu toplantısında Almatı SuperSki projesinin Aralık 2028’de açılmasını hedeflediklerini belirtti. Hükümetin aktardığına göre teleferik hatlarının temel çalışmalarına başlandı; donanım projenin teknik ihtiyaçlarına göre üretiliyor.\n\nFransız POMA, projedeki 11 teleferik sistemini üstleniyor. Bazı yapı parçaları için Kazakistan’dan bir üretici seçildi. Dağ köyünün tasarımını geliştirmek üzere ise Danimarkalı Bjarke Ingels Group ile çalışılıyor. Aralık 2028, proje için açıklanan hedef tarih.','assets/images/news/november-2026-13.jpg','Qazinform (Kazinform)','https://qazinform.com/news/almaty-superski-resort-opening-date-revealed-fe2045/amp','2026-11-18 12:42:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO news (category_id,title,slug,summary,content,image_url,source_name,source_url,published_at,is_featured) VALUES ((SELECT id FROM categories WHERE slug = 'turizm'),'Astana Winter Park’ta 1,4 kilometrelik buz pateni rotası','astana-winter-park-buz-rotasi','Abu Dhabi Plaza önündeki kış parkı için açıklanan planda paten kiralama noktaları, ısıtmalı bölümler ve aile alanları bulunuyor.','Astana belediyesi, Abu Dhabi Plaza önündeki Astana Winter Park’ın ön açılışını duyurdu. 18 Kasım tarihli haberde ön açılış için o haftanın cumartesi günü işaret edildi. Parkın başlıca özelliği, şehir merkezindeki yapılar arasından geçen 1,4 kilometrelik buz pateni rotası.\n\nBelediyenin verdiği bilgiye göre buz yüzeyi yaklaşık 6 bin metrekare. Parkta ısıtmalı pavyonlar, paten kiralama noktaları ve aileler için dinlenme alanları bulunuyor. Buz yüzeyinde, hava ısındığında da pisti kullanılabilir tutmak üzere özel bir soğutma sistemi öngörülüyor.','assets/images/news/november-2026-14.jpg','Qazinform (Kazinform)','https://qazinform.com/news/astana-to-open-new-ice-park-with-14-km-skating-trail-7058cb','2026-11-18 22:38:00',0) ON DUPLICATE KEY UPDATE news.slug=news.slug;
INSERT INTO events (title,slug,description,event_date,event_time,location,image_url) VALUES ('ICCX Eurasia 2026','iccx-eurasia-2026','Beton ve prefabrik yapı sektörüne yönelik konferans ve sergi 2–3 Aralık’ta düzenlenecek. Organizasyon programına göre ilk gün kayıt ve sergi saat 09.00’da, açılış oturumu ise 09.30’da başlayacak.','2026-12-02','09:00:00','Royal Tulip Almaty, M. Ospanov Caddesi 401–2, Almatı',NULL) ON DUPLICATE KEY UPDATE events.slug=events.slug;
INSERT INTO events (title,slug,description,event_date,event_time,location,image_url) VALUES ('Abdraşev Senfoni Orkestrası Konseri','abdrashev-senfoni-almati-2026','T. Abdraşev adını taşıyan Kazakistan Devlet Akademik Senfoni Orkestrası, Almatı’daki Jambıl Filarmonisi’nde sahne alacak. Başlangıç saati etkinliğin bilet sayfasında 19.00 olarak ilan edildi.','2026-12-10','19:00:00','Jambıl Kazak Devlet Filarmonisi, Kaldayakov Caddesi 35, Almatı',NULL) ON DUPLICATE KEY UPDATE events.slug=events.slug;
INSERT INTO events (title,slug,description,event_date,event_time,location,image_url) VALUES ('Astana December Open 2026','astana-december-open-2026','QBERS ekibinin düzenlediği hız küpü yarışmasında katılımcı kaydı saat 10.00’da, ilk 3×3 turu ise 10.45’te başlayacak. Programda farklı küp türlerinde yarışmalar da var. Dünya Küp Birliğinin ilanına göre seyirci girişi ücretsiz.','2026-12-13','10:00:00','Algoritm Eğitim Merkezi, A 92, 5, Astana',NULL) ON DUPLICATE KEY UPDATE events.slug=events.slug;
INSERT INTO events (title,slug,description,event_date,event_time,location,image_url) VALUES ('Philharmonic New Year Fest: Christmas Time Is Here','philharmonic-new-year-fest-2026','Jambıl Kazak Devlet Filarmonisi’nin yıl sonu konseri 21 Aralık akşamı Almatı’da düzenlenecek. Etkinliğin bilet sayfasında konserin başlangıcı 19.00 olarak belirtiliyor.','2026-12-21','19:00:00','Jambıl Kazak Devlet Filarmonisi, Kaldayakov Caddesi 35, Almatı',NULL) ON DUPLICATE KEY UPDATE events.slug=events.slug;
COMMIT;
