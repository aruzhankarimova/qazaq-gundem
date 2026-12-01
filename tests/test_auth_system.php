<?php
/**
 * Qazaq Gündem - Yönetici Kimlik Doğrulama ve Güvenlik Testleri (Auth Test Suite)
 * Pozitif ve negatif tüm senaryoları simüle eder ve geçici verileri temizler.
 */

declare(strict_types=1);

// CLI testlerinde header'ların gönderilmesini engellemek için çıktı arabelleğe almayı başlat
ob_start();

require_once dirname(__DIR__) . '/includes/auth.php';

$passed = 0;
$failed = 0;

function assert_test(string $name, bool $condition, string $details = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$name}" . ($details ? " ({$details})" : '') . PHP_EOL;
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($details ? " -> {$details}" : '') . PHP_EOL;
    }
}

echo "=====================================================================" . PHP_EOL;
echo "QAZAQ GÜNDEM - YÖNETİCİ KİMLİK DOĞRULAMA (AUTH) TESTLERİ" . PHP_EOL;
echo "=====================================================================" . PHP_EOL;

$pdo = get_db_connection();
if (getenv('QAZAQ_TEST_ISOLATED') !== 'yes'
    || !$pdo->query("SELECT @@skip_networking AND CURRENT_USER() = 'qa_app@localhost'")->fetchColumn()) {
    fwrite(STDERR, "Yalnızca izole MySQL ortamında çalıştırınız.\n");
    exit(1);
}


// ---------------------------------------------------------------------
// TEST 1: Yetkisiz Doğrudan Erişim Denetimi
// ---------------------------------------------------------------------
echo PHP_EOL . "1. YETKİSİZ ERİŞİM ENGELİ TESTİ" . PHP_EOL;
// Oturumu sıfırla
$_SESSION = [];
assert_test('Oturum açılmamışken is_admin_logged_in() false döndürür', is_admin_logged_in() === false);
assert_test('Oturum açılmamışken get_logged_in_admin() null döndürür', get_logged_in_admin() === null);

// ---------------------------------------------------------------------
// TEST 2: Boş Alan Doğrulaması
// ---------------------------------------------------------------------
echo PHP_EOL . "2. BOŞ ALAN GİRİŞİ DENETİMİ" . PHP_EOL;
$resEmpty = attempt_admin_login($pdo, '', '');
assert_test('Boş kullanıcı adı ve parola reddedildi', 
    $resEmpty['success'] === false && str_contains($resEmpty['error'] ?? '', 'giriniz'),
    $resEmpty['error'] ?? ''
);

// ---------------------------------------------------------------------
// TEST 3: SQL Injection Saldırı Girişimi Testi
// ---------------------------------------------------------------------
echo PHP_EOL . "3. SQL INJECTION SALDIRI GİRİŞİMİ TESTİ" . PHP_EOL;
$sqlInjectionPayloads = [
    "' OR '1'='1",
    "admin' --",
    "' UNION SELECT 1, 'admin', 'hash', 'Admin', 'a@b.kz' --",
    "'; DROP TABLE users; --"
];

foreach ($sqlInjectionPayloads as $payload) {
    $resSql = attempt_admin_login($pdo, $payload, 'rastgele_sifre', '10.0.0.99');
    assert_test("SQL Injection etkisizleştirildi: {$payload}", 
        $resSql['success'] === false && $resSql['error'] === 'Geçersiz kullanıcı adı veya parola.'
    );
}

// ---------------------------------------------------------------------
// TEST 4: Var Olmayan Kullanıcı ile Giriş Denemesi
// ---------------------------------------------------------------------
echo PHP_EOL . "4. VAR OLMAYAN KULLANICI DENETİMİ" . PHP_EOL;
$resNonExistent = attempt_admin_login($pdo, 'hayali_kullanici_xyz', 'Sifre123!', '10.0.0.98');
assert_test('Var olmayan kullanıcı jenerik hata mesajı aldı (Kullanıcı ifşası önlendi)', 
    $resNonExistent['success'] === false && $resNonExistent['error'] === 'Geçersiz kullanıcı adı veya parola.'
);

// ---------------------------------------------------------------------
// TEST 5: Kaba Kuvvet (Brute-Force / Rate Limiting) Koruması Testi
// ---------------------------------------------------------------------
echo PHP_EOL . "5. BRUTE-FORCE KORUMASI VE RATE LIMITING TESTİ" . PHP_EOL;
$testIp = '192.168.100.55';
reset_failed_logins($testIp);

// 5 ardışık hatalı deneme yap
for ($i = 1; $i <= 5; $i++) {
    attempt_admin_login($pdo, 'test_user_throttle', 'yanlis_parola', $testIp);
}

// 6. deneme kilitli olmalı
$resThrottled = attempt_admin_login($pdo, 'test_user_throttle', 'herhangi_bir_parola', $testIp);
assert_test('5 hatalı denemeden sonra 6. deneme kilitlendi', 
    $resThrottled['success'] === false && str_contains($resThrottled['error'] ?? '', 'Çok fazla hatalı giriş'),
    $resThrottled['error'] ?? ''
);

// Test throttle dosyasını temizle
reset_failed_logins($testIp);
reset_failed_logins('10.0.0.99');
reset_failed_logins('10.0.0.98');

// ---------------------------------------------------------------------
// TEST 6: Geçici Test Yöneticisi ile Pozitif Giriş Senaryosu
// ---------------------------------------------------------------------
echo PHP_EOL . "6. POZİTİF GİRİŞ VE PASSWORD_VERIFY() TESTİ" . PHP_EOL;
$tempUsername = 'temp_admin_' . bin2hex(random_bytes(4));
$tempPlainPass = 'TestPass_2026_Secure!';
$tempHash = password_hash($tempPlainPass, PASSWORD_BCRYPT);
$tempEmail = "{$tempUsername}@test.kz";
$tempFullName = "Test Yönetici";

// Geçici yöneticiyi ekle
$stmt = $pdo->prepare('
    INSERT INTO `users` (`username`, `password_hash`, `full_name`, `email`)
    VALUES (:u, :p, :f, :e)
');
$stmt->execute([
    ':u' => $tempUsername,
    ':p' => $tempHash,
    ':f' => $tempFullName,
    ':e' => $tempEmail,
]);
$tempUserId = (int)$pdo->lastInsertId();

assert_test('Geçici test yöneticisi oluşturuldu', $tempUserId > 0, "ID: {$tempUserId}");

// Negatif: Doğru kullanıcı, yanlış parola
$resWrongPass = attempt_admin_login($pdo, $tempUsername, 'TamamenYanlisSifre');
assert_test('Doğru kullanıcı adı + Yanlış parola reddedildi', 
    $resWrongPass['success'] === false && $resWrongPass['error'] === 'Geçersiz kullanıcı adı veya parola.'
);

// Pozitif: Doğru kullanıcı, doğru parola
$oldSessionId = session_id();
$resSuccess = attempt_admin_login($pdo, $tempUsername, $tempPlainPass);
$newSessionId = session_id();

assert_test('Doğru kimlik bilgileri ile giriş başarılı', $resSuccess['success'] === true);
assert_test('Oturum ID yenilendi (Session Fixation Koruması)', $oldSessionId !== $newSessionId);
assert_test('Oturum durumu aktif (is_admin_logged_in)', is_admin_logged_in() === true);

$loggedInAdmin = get_logged_in_admin();
assert_test('get_logged_in_admin() doğru verileri döndürdü', 
    $loggedInAdmin !== null && 
    $loggedInAdmin['id'] === $tempUserId && 
    $loggedInAdmin['username'] === $tempUsername
);

// ---------------------------------------------------------------------
// TEST 7: Güvenli Çıkış (Logout) ve Sonrası Erişim Denetimi
// ---------------------------------------------------------------------
echo PHP_EOL . "7. GÜVENLİ ÇIKIŞ (LOGOUT) VE ERİŞİM KONTROLÜ TESTİ" . PHP_EOL;
admin_logout();

assert_test('Çıkış sonrası is_admin_logged_in() false döndürür', is_admin_logged_in() === false);
assert_test('Çıkış sonrası get_logged_in_admin() null döndürür', get_logged_in_admin() === null);
assert_test('Çıkış sonrası $_SESSION değişkenleri temizlendi', empty($_SESSION['admin_user_id']));

// ---------------------------------------------------------------------
// TEST 8: Temizlik ve İzolasyon (Cleanup)
// ---------------------------------------------------------------------
echo PHP_EOL . "8. TEST VERİLERİNİN GÜVENLİ TEMİZLİĞİ" . PHP_EOL;
$delStmt = $pdo->prepare('DELETE FROM `users` WHERE `id` = :id');
$delStmt->execute([':id' => $tempUserId]);

$countCheck = $pdo->query('SELECT COUNT(*) AS total FROM `users`')->fetch();
assert_test('Geçici test kullanıcısı veritabanından tamamen silindi', (int)$countCheck['total'] === 0);

// Genel throttle temizliği
reset_failed_logins('127.0.0.1');

echo PHP_EOL . "=====================================================================" . PHP_EOL;
echo "AUTH TEST SONUCU: Toplam: " . ($passed + $failed) . " | Başarılı: {$passed} | Başarısız: {$failed}" . PHP_EOL;
echo "=====================================================================" . PHP_EOL;

ob_end_flush();

if ($failed > 0) {
    exit(1);
}
