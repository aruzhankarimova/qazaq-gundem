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
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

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
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`), `url`=VALUES(`url`), `display_order`=VALUES(`display_order`);
