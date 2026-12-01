<?php
/**
 * Qazaq Gündem - Ortak Başlık Şablonu (Header Template)
 * Dinamik Menü Veritabanından (menus tablosu) Çekilir
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/media.php';

$pdo = get_db_connection();

// Dinamik menü öğelerini getir
$menuStmt = $pdo->query('
    SELECT title, url, target
    FROM `menus`
    WHERE `is_active` = 1
    ORDER BY `display_order` ASC, `id` ASC
');
$menuItems = $menuStmt->fetchAll();

// Güncel Kazakistan tarihi (UTC+5)
$currentDateTr = format_date_tr(date('Y-m-d H:i:s'), 'd F Y, l');
$astanaTime = date('H:i');

// Mevcut sayfa bilgisi
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$currentSlug = $_GET['slug'] ?? '';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?>Qazaq Gündem | Kazakistan'a Açılan Pencere</title>
    <meta name="description" content="<?= isset($pageDescription) ? attr($pageDescription) : "Kazakistan'ın en güncel haberleri, kültür-sanat etkinlikleri, ekonomi ve turizm rehberi." ?>">

    <!-- Google Fonts: Playfair Display (Editorial Headlines) + Plus Jakarta Sans (Clean Modern Body) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;0,900;1,600;1,700&family=Noto+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Ana Stil Dosyası -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<a class="skip-link" href="#main-content">İçeriğe geç</a>

<!-- 1. Üst Bilgi Çubuğu (Top Bar) -->
<div class="top-bar">
    <div class="container top-bar-inner">
        <div class="top-bar-date">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span><?= e($currentDateTr) ?></span>
        </div>

        <div class="top-bar-ticker">
            <span class="ticker-badge">ASTANA SAATİ</span>
            <span class="ticker-item">Astana: <strong><?= e($astanaTime) ?></strong> (UTC+5)</span>
            <span class="ticker-item" style="opacity: 0.5;">|</span>
            <span class="top-bar-slogan">Kazakistan'a Açılan Pencere</span>
        </div>
    </div>
</div>

<!-- 2. Ana Başlık ve Logo (Header) -->
<header class="site-header">
    <div class="container">
        <div class="brand-row">
            <a href="index.php" class="brand-link" title="Qazaq Gündem Ana Sayfa">
                <div class="brand-logo-icon">
                    <!-- Kazak Güneşi ve Kartal Motifli Vektörel Amblem -->
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#D4AF37" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="5" fill="#D4AF37"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                        <path d="M4 17c4-2 7-1 8 0 1-1 4-2 8 0-3 2-6 1-8 2-2-1-5 0-8-2z" fill="#0099A8" stroke="none"></path>
                    </svg>
                </div>
                <div class="brand-text">
                    <div class="brand-name">Qazaq <em>Gündem</em></div>
                    <p>Kazakistan'a Açılan Pencere</p>
                </div>
            </a>

            <!-- Header Sağ Alan: Gazete Sloganı & Bilgi -->
            <div class="header-extra">
                <div class="header-quote">
                    <strong>GÜNLÜK DİJİTAL BASIN</strong>
                    <span>Orta Asya &bull; Avrasya &bull; Türk Dünyası</span>
                </div>
            </div>

            <!-- Mobil Menü Açma Düğmesi -->
            <button class="mobile-menu-btn" id="mobileMenuToggle" type="button" aria-controls="mainNav" aria-label="Menüyü Aç/Kapat" aria-expanded="false">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
        </div>
    </div>

    <!-- 3. Dinamik Navigasyon Menüsü (Tek Satır) -->
    <nav class="main-nav" id="mainNav" aria-label="Ana gezinme">
        <div class="container">
            <ul class="nav-list">
                <?php foreach ($menuItems as $item): ?>
                    <?php
                        $itemUrl = $item['url'];
                        $isActive = false;
                        if ($currentScript === 'index.php' && ($itemUrl === 'index.php' || $itemUrl === '/')) {
                            $isActive = true;
                        } elseif ($currentScript === 'kategori.php' && str_contains($itemUrl, "slug={$currentSlug}")) {
                            $isActive = true;
                        } elseif ($currentScript === 'etkinlikler.php' && str_contains($itemUrl, 'etkinlikler.php')) {
                            $isActive = true;
                        }
                    ?>
                    <li class="nav-item">
                        <a href="<?= safe_url($item['url']) ?>"
                           target="<?= e($item['target']) ?>" rel="noopener noreferrer"
                           class="nav-link <?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <?= e($item['title']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>

                <!-- Yönetim Paneli Hızlı Bağlantısı -->
                <li class="nav-item admin-link">
                    <a href="admin/login.php" class="nav-link" title="Yönetim Paneli Girişi">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        YÖNETİM
                    </a>
                </li>
            </ul>
        </div>
    </nav>
</header>

