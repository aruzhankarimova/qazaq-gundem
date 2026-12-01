<?php
/**
 * Qazaq Gündem - Ortak Alt Bilgi Şablonu (Footer Template)
 * Kazak Milli Deseni (Қошқар мүйіз) ve Dinamik Kategori Bağlantıları
 */

declare(strict_types=1);

// Alt menü için aktif kategorileri getir
$footerCatStmt = $pdo->query('
    SELECT name, slug 
    FROM `categories` 
    ORDER BY `display_order` ASC, `id` ASC 
');
$footerCategories = $footerCatStmt->fetchAll();
?>

<footer class="site-footer">
    <!-- Kazak Milli Deseni Şeridi (Ornament Frieze) -->
    <div class="ornament-divider" role="img" aria-label="Koçboynuzu (Қошқар мүйіз) motifinden esinlenen süsleme"></div>

    <div class="container footer-main">
        <div class="footer-grid">
            <!-- Kolon 1: Portal Hakkında -->
            <div class="footer-col">
                <h3>Qazaq Gündem</h3>
                <p class="footer-desc">
                    Kazakistan'a Açılan Pencere. Orta Asya'nın kalbi Kazakistan'dan en güncel haberler, 
                    ekonomi analizleri, kültür-sanat etkinlikleri ve zengin turizm rotaları Türkçe olarak okuyucularımızla buluşuyor.
                </p>
                <div style="font-size: 12px; color: var(--color-gold);">
                    &bull; Astana &bull; Almatı &bull; Çimkent &bull; Türkistan
                </div>
            </div>

            <!-- Kolon 2: Kategoriler (Dinamik) -->
            <div class="footer-col">
                <h3>Kategoriler</h3>
                <ul class="footer-links">
                    <?php foreach ($footerCategories as $fCat): ?>
                        <li>
                            <a href="kategori.php?slug=<?= e($fCat['slug']) ?>">
                                <?= e($fCat['name']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Kolon 3: Hızlı Bağlantılar -->
            <div class="footer-col">
                <h3>Portalı Keşfedin</h3>
                <ul class="footer-links">
                    <li><a href="index.php">Ana Sayfa</a></li>
                    <li><a href="etkinlikler.php">Tüm Etkinlikler</a></li>
                    <li><a href="admin/login.php">Yönetim Paneli Girişi</a></li>
                </ul>
              
            </div>
        </div>
    </div>

    <!-- Telif ve Alt Çubuk -->
    <div class="footer-bottom">
        <div class="container">
            Qazaq Gündem &copy; <?= date('Y') ?> &bull; Kazakistan'a Açılan Pencere &bull; Türkçe haber ve etkinlik portalı.
        </div>
    </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
