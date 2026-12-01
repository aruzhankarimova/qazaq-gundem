<?php
/**
 * Qazaq Gündem - 404 Sayfa Bulunamadı (Custom 404 Page)
 */

declare(strict_types=1);

if (!headers_sent()) {
    http_response_code(404);
}

$pageTitle = "404 - Sayfa Bulunamadı";
$pageDescription = "Aradığınız sayfa silinmiş veya adresi değişmiş olabilir.";

require_once dirname(__DIR__) . '/templates/header.php';
?>

<main id="main-content" class="container" style="padding-top: 60px; padding-bottom: 80px; text-align: center;">
    <div style="max-width: 540px; margin: 0 auto; background: var(--color-white); border-radius: var(--radius-lg); padding: clamp(20px, 5vw, 48px); border: 1px solid var(--color-border); box-shadow: var(--shadow-sm);">
        <div style="font-size: 72px; font-weight: 800; color: var(--color-primary); line-height: 1; margin-bottom: 16px;">
            404
        </div>
        <h1 style="font-size: 24px; font-weight: 800; color: var(--color-navy); margin-bottom: 12px;">
            Aradığınız Sayfa Bulunamadı
        </h1>
        <p style="font-size: 15px; color: var(--color-text-muted); line-height: 1.6; margin-bottom: 28px;">
            Ulaşmaya çalıştığınız haber, etkinlik veya sayfa taşınmış, silinmiş ya da geçici olarak erişilemiyor olabilir.
        </p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <a href="index.php" style="background: var(--color-primary); color: #fff; padding: 12px 24px; border-radius: 8px; font-weight: 600; font-size: 14px;">
                Ana Sayfaya Dön
            </a>
            <a href="etkinlikler.php" style="background: var(--color-bg); color: var(--color-navy); border: 1px solid var(--color-border); padding: 12px 24px; border-radius: 8px; font-weight: 600; font-size: 14px;">
                Etkinlikler Takvimi
            </a>
        </div>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/templates/footer.php'; ?>
