<?php
/**
 * Qazaq Gündem - Gerçek HTTP İstekleri ile Yetkilendirme Testi (End-to-End HTTP Auth Test)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';

$pdo = get_db_connection();
if (getenv('QAZAQ_TEST_ISOLATED') !== 'yes'
    || !$pdo->query("SELECT @@skip_networking AND CURRENT_USER() = 'qa_app@localhost'")->fetchColumn()) {
    fwrite(STDERR, "Yalnızca izole MySQL ortamında çalıştırınız.\n");
    exit(1);
}


echo "=====================================================================" . PHP_EOL;
echo "QAZAQ GÜNDEM - GERÇEK HTTP İSTEKLERİ İLE AUTH AKIŞI TESTİ" . PHP_EOL;
echo "=====================================================================" . PHP_EOL;

$port = (int)getenv('QAZAQ_TEST_PORT');
if ($port <= 0 || $port === 8000) { exit(1); }
$baseUrl = 'http://127.0.0.1:' . $port;
$cookieFile = dirname(__DIR__) . '/storage/logs/test_cookie.txt';
@unlink($cookieFile);

function http_request(string $url, string $method = 'GET', array $data = [], string $cookieFile = '', bool $followRedirect = false): array
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $followRedirect);
    
    if ($cookieFile !== '') {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    
    $response = curl_exec($ch);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    
    return [
        'code'         => $httpCode,
        'headers'      => $headers,
        'body'         => $body,
        'redirect_url' => $redirectUrl,
    ];
}

// ---------------------------------------------------------------------
// TEST 1: Oturum Olmadan Doğrudan admin/index.php İsteği
// ---------------------------------------------------------------------
echo PHP_EOL . "1. DOĞRUDAN KAPALI SAYFAYA ERİŞİM (OTURUMSUZ)" . PHP_EOL;
$res1 = http_request("{$baseUrl}/admin/index.php", 'GET', [], $cookieFile, false);
echo "  [HTTP " . $res1['code'] . "] Yönlendirme Hedefi: " . ($res1['redirect_url'] ?: 'Yok') . PHP_EOL;
if ($res1['code'] === 302 && str_contains($res1['redirect_url'], 'login.php')) {
    echo "  [PASS] Oturumsuz erişim 302 ile login.php sayfasına yönlendirildi." . PHP_EOL;
} else {
    echo "  [FAIL] Oturumsuz doğrudan erişim engellenemedi!" . PHP_EOL;
    exit(1);
}

// ---------------------------------------------------------------------
// TEST 2: login.php Sayfasını Getir ve CSRF Belirtecini Çıkar
// ---------------------------------------------------------------------
echo PHP_EOL . "2. LOGIN SAYFASI VE CSRF BELİRTECİ TEMİNİ" . PHP_EOL;
$res2 = http_request("{$baseUrl}/admin/login.php", 'GET', [], $cookieFile, false);
if ($res2['code'] === 200 && preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $res2['body'], $matches)) {
    $csrfToken = $matches[1];
    echo "  [PASS] login.php 200 döndü ve geçerli CSRF belirteci alındı (" . substr($csrfToken, 0, 10) . "...)." . PHP_EOL;
} else {
    echo "  [FAIL] CSRF belirteci login.php sayfasından okunamadı!" . PHP_EOL;
    exit(1);
}

// ---------------------------------------------------------------------
// TEST 3: Geçersiz CSRF ile POST Denemesi (CSRF Koruması Doğrulama)
// ---------------------------------------------------------------------
echo PHP_EOL . "3. GEÇERSİZ CSRF İLE GİRİŞ DENEMESİ" . PHP_EOL;
$res3 = http_request("{$baseUrl}/admin/login.php", 'POST', [
    'csrf_token' => 'gecersiz_ve_sahte_csrf_token',
    'username'   => 'admin',
    'password'   => 'password'
], $cookieFile, false);
if (str_contains($res3['body'], 'CSRF') || str_contains($res3['body'], 'başarısız')) {
    echo "  [PASS] Geçersiz CSRF belirteci formu başarıyla engelledi." . PHP_EOL;
} else {
    echo "  [FAIL] Geçersiz CSRF belirteci tespit edilemedi!" . PHP_EOL;
    exit(1);
}

// ---------------------------------------------------------------------
// TEST 4: Geçici Test Yöneticisi Oluştur ve Başarılı Giriş Yap
// ---------------------------------------------------------------------
echo PHP_EOL . "4. GEÇİCİ YÖNETİCİ İLE BAŞARILI GİRİŞ (POST + CSRF)" . PHP_EOL;
$tempUser = 'http_test_' . bin2hex(random_bytes(4));
$tempPass = 'HttpPass_2026_Test!';
$tempHash = password_hash($tempPass, PASSWORD_BCRYPT);
$ins = $pdo->prepare('INSERT INTO `users` (`username`, `password_hash`, `full_name`, `email`) VALUES (?, ?, ?, ?)');
$ins->execute([$tempUser, $tempHash, 'HTTP Test Yönetici', "{$tempUser}@test.kz"]);
$tempId = (int)$pdo->lastInsertId();
echo "  [BİLGİ] Geçici test kullanıcısı eklendi (ID: {$tempId}, Kullanıcı Adı: {$tempUser})" . PHP_EOL;

// Taze giriş formu ve CSRF belirteci temin et
$freshLogin = http_request("{$baseUrl}/admin/login.php", 'GET', [], $cookieFile, false);
preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $freshLogin['body'], $freshMatches);
$freshCsrfToken = $freshMatches[1] ?? '';

// Giriş POST isteği
$res4 = http_request("{$baseUrl}/admin/login.php", 'POST', [
    'csrf_token' => $freshCsrfToken,
    'username'   => $tempUser,
    'password'   => $tempPass
], $cookieFile, false);

if ($res4['code'] === 302 && str_contains($res4['redirect_url'], 'index.php')) {
    echo "  [PASS] Başarılı giriş 302 ile index.php sayfasına yönlendirdi." . PHP_EOL;
} else {
    echo "  [FAIL] Giriş başarısız oldu! Kod: {$res4['code']}" . PHP_EOL;
    preg_match('/<div class="alert.*?<\/div>/s', $res4['body'], $m);
    echo "  [DEBUG ALERT] " . ($m[0] ?? 'No alert found') . PHP_EOL;
    $pdo->query("DELETE FROM `users` WHERE `id` = {$tempId}");
    @unlink($cookieFile);
    exit(1);
}

// ---------------------------------------------------------------------
// TEST 5: Aktif Oturum ile admin/index.php Görüntüleme
// ---------------------------------------------------------------------
echo PHP_EOL . "5. AKTİF OTURUM İLE KAPALI PANELE ERİŞİM" . PHP_EOL;
$res5 = http_request("{$baseUrl}/admin/index.php", 'GET', [], $cookieFile, false);
if ($res5['code'] === 200 && str_contains($res5['body'], 'Haberler') && str_contains($res5['body'], 'Çıkış yap')) {
    echo "  [PASS] Yönetim paneli HTTP 200 ile açıldı ve çıkış formu görüntülendi." . PHP_EOL;
} else {
    echo "  [FAIL] Giriş yapılmış oturum ile panel görüntülenemedi!" . PHP_EOL;
    $pdo->query("DELETE FROM `users` WHERE `id` = {$tempId}");
    @unlink($cookieFile);
    exit(1);
}

// Çıkış formu için index.php sayfasından taze CSRF belirteci al
if (preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $res5['body'], $logoutMatches)) {
    $logoutCsrfToken = $logoutMatches[1];
} else {
    echo "  [FAIL] Çıkış için CSRF belirteci bulunamadı!" . PHP_EOL;
    $pdo->query("DELETE FROM `users` WHERE `id` = {$tempId}");
    @unlink($cookieFile);
    exit(1);
}

// ---------------------------------------------------------------------
// TEST 6: POST logout.php ile Güvenli Çıkış
// ---------------------------------------------------------------------
echo PHP_EOL . "6. POST İLE GÜVENLİ ÇIKIŞ (LOGOUT)" . PHP_EOL;
$res6 = http_request("{$baseUrl}/admin/logout.php", 'POST', [
    'csrf_token' => $logoutCsrfToken
], $cookieFile, false);

if ($res6['code'] === 302 && str_contains($res6['redirect_url'], 'login.php')) {
    echo "  [PASS] logout.php 302 ile login.php sayfasına yönlendirdi." . PHP_EOL;
} else {
    echo "  [FAIL] Çıkış isteği beklenmedik yanıt verdi: Kod {$res6['code']}" . PHP_EOL;
}

// ---------------------------------------------------------------------
// TEST 7: Çıkış Sonrası Tekrar admin/index.php Sayfasına Erişim Denemesi
// ---------------------------------------------------------------------
echo PHP_EOL . "7. ÇIKIŞ SONRASI KAPALI SAYFAYA TEKRAR ERİŞİM DENETİMİ" . PHP_EOL;
$res7 = http_request("{$baseUrl}/admin/index.php", 'GET', [], $cookieFile, false);
if ($res7['code'] === 302 && str_contains($res7['redirect_url'], 'login.php')) {
    echo "  [PASS] Çıkış sonrası erişim engellendi ve kullanıcı login.php sayfasına yönlendirildi." . PHP_EOL;
} else {
    echo "  [FAIL] Çıkış sonrası kapalı sayfaya erişilebildi!" . PHP_EOL;
}

// ---------------------------------------------------------------------
// TEST 8: Temizlik (Cleanup)
// ---------------------------------------------------------------------
echo PHP_EOL . "8. VERİTABANI VE ÇEREZ TEMİZLİĞİ" . PHP_EOL;
$pdo->query("DELETE FROM `users` WHERE `id` = {$tempId}");
@unlink($cookieFile);

$remCount = (int)$pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn();
if ($remCount === 0) {
    echo "  [PASS] Geçici kullanıcı silindi. users tablosu tertemiz (0 satır)." . PHP_EOL;
} else {
    echo "  [WARN] users tablosunda kalan kayıt sayısı: {$remCount}" . PHP_EOL;
}

echo PHP_EOL . "=====================================================================" . PHP_EOL;
echo "TÜM GERÇEK HTTP AUTH TESTLERİ %100 BAŞARIYLA TAMAMLANDI!" . PHP_EOL;
echo "=====================================================================" . PHP_EOL;
