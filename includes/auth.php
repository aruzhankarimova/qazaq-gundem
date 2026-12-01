<?php
/**
 * Qazaq Gündem - Yönetici Yetkilendirme ve Kimlik Doğrulama Modülü (Admin Authentication)
 * Oturum Yönetimi, Brute-Force Koruması, Şifre Doğrulama ve Sayfa Koruyucu (Guard)
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

// =====================================================================
// 1. OTURUM DURUMU KONTROLLERİ
// =====================================================================

/**
 * Yöneticinin oturum açıp açmadığını denetler.
 *
 * @return bool
 */
function is_admin_logged_in(): bool
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    return !empty($_SESSION['admin_logged_in']) &&
           $_SESSION['admin_logged_in'] === true &&
           !empty($_SESSION['admin_user_id']);
}

/**
 * Giriş yapmış yöneticinin temel bilgilerini döndürür.
 *
 * @return array|null
 */
function get_logged_in_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }

    return [
        'id'        => (int)$_SESSION['admin_user_id'],
        'username'  => (string)$_SESSION['admin_username'],
        'full_name' => (string)$_SESSION['admin_full_name'],
        'email'     => (string)($_SESSION['admin_email'] ?? ''),
    ];
}

/**
 * Sayfayı yalnızca oturum açmış yöneticilere sınırlar.
 * Oturum yoksa kullanıcıyı login.php sayfasına yönlendirir.
 *
 * @param string $loginUrl
 * @return void
 */
function require_admin_login(string $loginUrl = 'login.php'): void
{
    if (!is_admin_logged_in()) {
        set_flash('warning', 'Bu sayfayı görüntülemek için lütfen oturum açınız.');
        redirect($loginUrl);
    }
}

// =====================================================================
// 2. KABA KUVVET (BRUTE-FORCE) KORUMASI VE RATE LIMITING
// =====================================================================

/**
 * Belirtilen istemci için başarısız deneme durumunu denetler.
 * 15 dakika içinde en fazla 5 başarısız denemeye izin verilir.
 *
 * @param string $identifier IP adresi veya istemci kimliği
 * @return array ['allowed' => bool, 'wait_seconds' => int, 'remaining_attempts' => int]
 */
function check_login_throttle(string $identifier): array
{
    $hash = md5($identifier);
    $throttleFile = STORAGE_PATH . '/logs/throttle/' . $hash . '.json';
    $now = time();

    if (!file_exists($throttleFile)) {
        return ['allowed' => true, 'wait_seconds' => 0, 'remaining_attempts' => 5];
    }

    $content = @file_get_contents($throttleFile);
    $data = $content ? json_decode($content, true) : null;

    if (!is_array($data)) {
        throw new RuntimeException('Giriş koruması verisi okunamadı.');
    }

    $lockoutUntil = (int)($data['lockout_until'] ?? 0);
    $firstFailed  = (int)($data['first_failed'] ?? $now);
    $attempts     = (int)($data['attempts'] ?? 0);

    // Kilit süresi dolmuşsa veya pencere süresi (15 dk / 900 sn) geçmişse sıfırla
    if ($now >= $lockoutUntil && ($now - $firstFailed) > 900) {
        if (!unlink($throttleFile)) {
            throw new RuntimeException('Giriş denemesi sıfırlanamadı.');
        }
        return ['allowed' => true, 'wait_seconds' => 0, 'remaining_attempts' => 5];
    }

    // Aktif kilit kontrolü
    if ($now < $lockoutUntil) {
        $waitSeconds = $lockoutUntil - $now;
        return ['allowed' => false, 'wait_seconds' => $waitSeconds, 'remaining_attempts' => 0];
    }

    // Deneme sayısı 5'e ulaştıysa kilitle
    if ($attempts >= 5) {
        $data['lockout_until'] = $now + 900; // 15 dakika kilitle
        if (file_put_contents($throttleFile, json_encode($data, JSON_THROW_ON_ERROR)) === false) {
        throw new RuntimeException('Giriş denemesi kaydedilemedi.');
    }
        return ['allowed' => false, 'wait_seconds' => 900, 'remaining_attempts' => 0];
    }

    $remaining = max(0, 5 - $attempts);
    return ['allowed' => true, 'wait_seconds' => 0, 'remaining_attempts' => $remaining];
}

/**
 * Başarısız giriş denemesini kaydeder.
 */
function record_failed_login(string $identifier): void
{
    $hash = md5($identifier);
    $throttleDir = STORAGE_PATH . '/logs/throttle';
    if (!is_dir($throttleDir)) {
        @mkdir($throttleDir, 0755, true);
    }

    $throttleFile = $throttleDir . '/' . $hash . '.json';
    $now = time();

    $data = ['attempts' => 0, 'first_failed' => $now, 'lockout_until' => 0];

    if (file_exists($throttleFile)) {
        $content = @file_get_contents($throttleFile);
        $decoded = $content ? json_decode($content, true) : null;
        if (is_array($decoded)) {
            $data = $decoded;
        }
    }

    $data['attempts'] = (int)($data['attempts'] ?? 0) + 1;
    if (empty($data['first_failed'])) {
        $data['first_failed'] = $now;
    }

    if ($data['attempts'] >= 5) {
        $data['lockout_until'] = $now + 900; // 15 dakika
    }

    if (file_put_contents($throttleFile, json_encode($data, JSON_THROW_ON_ERROR)) === false) {
        throw new RuntimeException('Giriş denemesi kaydedilemedi.');
    }
}

/**
 * Başarılı giriş sonrasında deneme kaydını temizler.
 */
function reset_failed_logins(string $identifier): void
{
    $hash = md5($identifier);
    $throttleFile = STORAGE_PATH . '/logs/throttle/' . $hash . '.json';
    if (file_exists($throttleFile)) {
        if (!unlink($throttleFile)) {
            throw new RuntimeException('Giriş denemesi sıfırlanamadı.');
        }
    }
}

// =====================================================================
// 3. GİRİŞ VE ÇIKIŞ İŞLEMLERİ
// =====================================================================

/**
 * Yönetici girişini doğrular.
 *
 * @param PDO $pdo
 * @param string $username
 * @param string $password
 * @param string|null $clientIp
 * @return array ['success' => bool, 'error' => string|null, 'user' => array|null]
 */
function attempt_admin_login(PDO $pdo, string $username, string $password, ?string $clientIp = null): array
{
    $clientIp = $clientIp ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    $dir = STORAGE_PATH . '/logs/throttle';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Giriş koruması başlatılamadı.');
    }
    // Sabit kilit dosyası silinmez; ayrı oturumların aynı IP için yarışmasını önler.
    $lock = @fopen($dir . '/' . md5($clientIp) . '.lock', 'c');
    if ($lock === false) {
        throw new RuntimeException('Giriş koruması kullanılamıyor.');
    }
    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Giriş koruması kilitlenemedi.');
        }
        return attempt_admin_login_locked($pdo, $username, $password, $clientIp);
    } finally {
        fclose($lock);
    }
}

function attempt_admin_login_locked(PDO $pdo, string $username, string $password, string $clientIp): array
{
    $trimmedUsername = trim($username);

    // 1. Zorunlu alan kontrolü
    if ($trimmedUsername === '' || $password === '') {
        return [
            'success' => false,
            'error'   => 'Lütfen kullanıcı adı ve parolanızı giriniz.',
            'user'    => null,
        ];
    }

    // 2. Kaba kuvvet koruması kontrolü
    $throttle = check_login_throttle($clientIp);
    if (!$throttle['allowed']) {
        $minutes = ceil($throttle['wait_seconds'] / 60);
        return [
            'success' => false,
            'error'   => "Çok fazla hatalı giriş denemesi yapıldı. Lütfen {$minutes} dakika sonra tekrar deneyiniz.",
            'user'    => null,
        ];
    }

    // 3. Veritabanından kullanıcıyı parametreli sorgu ile getir (SQL Injection Koruması)
    $stmt = $pdo->prepare('
        SELECT id, username, password_hash, full_name, email
        FROM `users`
        WHERE `username` = :username
        LIMIT 1
    ');
    $stmt->execute([':username' => $trimmedUsername]);
    $user = $stmt->fetch();

    // 4. Parola doğrulaması (Kullanıcının var olup olmadığını açık etmemek için jenerik hata döndürülür)
    $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if (!password_verify($password, $hash) || !$user) {
        record_failed_login($clientIp);
        return [
            'success' => false,
            'error'   => 'Geçersiz kullanıcı adı veya parola.',
            'user'    => null,
        ];
    }

    // 5. Başarılı Giriş: Throttle kaydını sıfırla
    reset_failed_logins($clientIp);

    // 6. Oturum Sabitleme (Session Fixation) Koruması: Oturum kimliğini güvenli biçimde yenile
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    // Güvenlik Kuralı: session_regenerate_id başarısız olursa veya headerlar gönderilmişse girişe ASLA devam etme!
    if (headers_sent() || !@session_regenerate_id(true)) {
        error_log('[Güvenlik] session_regenerate_id başarısız oldu, yetkilendirme iptal edildi.');
        return [
            'success' => false,
            'error'   => 'Oturum güvenliği doğrulanamadığı için giriş işlemi durduruldu.',
            'user'    => null,
        ];
    }

    // 7. Oturum değişkenlerini ata
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_user_id']   = (int)$user['id'];
    $_SESSION['admin_username']  = (string)$user['username'];
    $_SESSION['admin_full_name'] = (string)$user['full_name'];
    $_SESSION['admin_email']     = (string)$user['email'];

    // Yeni bir CSRF belirteci ata
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return [
        'success' => true,
        'error'   => null,
        'user'    => [
            'id'        => (int)$user['id'],
            'username'  => (string)$user['username'],
            'full_name' => (string)$user['full_name'],
            'email'     => (string)$user['email'],
        ],
    ];
}

/**
 * Yönetici oturumunu güvenli bir şekilde sonlandırır.
 *
 * @return void
 */
function admin_logout(): void
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    // Oturum verilerini temizle
    $_SESSION = [];

    // Çerezleri sıfırla (Headerlar henüz gönderilmediyse)
    if (!headers_sent() && ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // Oturumu tamamen yok et ve yeni bir boş kimlik aç
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }

    if (!headers_sent()) {
        session_start();
        session_regenerate_id(true);
    }
}
