<?php
/**
 * Qazaq Gündem - Çekirdek Başlatıcı (Application Bootstrap)
 * Oturum Yönetimi, Hata Yakalama, Zaman Dilimi ve Çekirdek Kütüphanelerin Yüklenmesi
 */

declare(strict_types=1);

// Temel dizin sabitleri
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');

// =====================================================================
// 1. ZAMAN DİLİMİ YAPILANDIRMASI (UTC+5 Kazakistan)
// =====================================================================
/**
 * Teknik Açıklama:
 * Kazakistan Cumhuriyeti, 1 Mart 2024 tarihi itibarıyla tüm ülke genelinde
 * tek bir zaman dilimine (UTC+5) geçmiştir. PHP 8.2.4 (Nisan 2023) sürümündeki
 * yerleşik tzdata veritabanı 'Asia/Almaty' bölgesini eski UTC+6 olarak kabul ettiğinden,
 * saat senkronizasyonu için kesin UTC+5 karşılığı olan 'Etc/GMT-5' tanımlanmıştır.
 * MySQL tarafında da 'SET time_zone = +05:00' çalıştırılarak tam saniye senkronizasyonu sağlanır.
 */
date_default_timezone_set('Etc/GMT-5');

// =====================================================================
// 2. GÜVENLİ OTURUM (Session) AYARLARI
// =====================================================================
if (session_status() === PHP_SESSION_NONE) {
    // Oturum dosyalarını proje içindeki güvenli storage/sessions dizininde sakla
    $sessionDir = STORAGE_PATH . '/sessions';
    if (!is_dir($sessionDir)) {
        @mkdir($sessionDir, 0700, true);
    }
    session_save_path($sessionDir);

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';

    session_set_cookie_params([
        'lifetime' => 0,              // Tarayıcı kapanınca sona erer
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,       // Yalnızca HTTPS üzerinden aktar (HTTPS aktifse)
        'httponly' => true,           // JavaScript üzerinden erişimi engelle (XSS önleme)
        'samesite' => 'Lax'           // CSRF saldırılarına karşı koruma
    ]);

    session_start();
}

// =====================================================================
// 3. MERKEZİ HATA VE İSTİSNA YÖNETİMİ (Error & Exception Handler)
// =====================================================================

// PHP hata log dosyasını storage/logs/error.log olarak belirle
$errorLogFile = STORAGE_PATH . '/logs/error.log';
ini_set('log_errors', '1');
ini_set('error_log', $errorLogFile);

// Hataları ekrana basmayı kapat (üretim/güvenlik kuralı)
// CLI testlerinde gerekirse açılabilir
if (php_sapi_name() === 'cli') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

/**
 * Yakalanmamış istisnalar için genel işleyici.
 * Hassas veritabanı parolalarını veya yolları ziyaretçiye asla sızdırmaz.
 */
set_exception_handler(function (Throwable $e) use ($errorLogFile) {
    $time = date('Y-m-d H:i:s');
    $logMessage = sprintf(
        "[%s] %s: %s in %s:%d\nStack Trace:\n%s\n---\n",
        $time,
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );

    @file_put_contents($errorLogFile, $logMessage, FILE_APPEND);

    if (php_sapi_name() === 'cli') {
        fwrite(STDERR, "[HATA] " . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    if (!headers_sent()) {
        http_response_code(500);
    }

    // Kullanıcı dostu, şık ve güvenli Türkçe hata ekranı
    echo '<!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Sistem Hatası - Qazaq Gündem</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #F8F5EE; color: #073B4C; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
            .card { background: #FFFFFF; border-radius: 12px; padding: 40px; max-width: 500px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); text-align: center; border-top: 4px solid #0099A8; }
            h1 { color: #073B4C; font-size: 24px; margin-bottom: 12px; }
            p { color: #666; line-height: 1.6; margin-bottom: 24px; }
            a { display: inline-block; background: #0099A8; color: #FFF; padding: 12px 24px; border-radius: 6px; text-decoration: none; font-weight: 600; }
            a:hover { background: #007f8c; }
        </style>
    </head>
    <body>
        <div class="card">
            <h1>Geçici Bir Teknik Aksaklık Oluştu</h1>
            <p>Sistemimizde beklenmeyen bir durum meydana geldi. Hata teknik ekibimiz tarafından kayıt altına alındı. Lütfen daha sonra tekrar deneyiniz.</p>
            <a href="index.php">Ana Sayfaya Dön</a>
        </div>
    </body>
    </html>';
    exit(1);
});

// =====================================================================
// 4. ÇEKİRDEK DOSYALARI DAHİL ET
// =====================================================================
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
