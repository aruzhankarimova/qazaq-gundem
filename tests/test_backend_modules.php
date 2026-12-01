<?php
/**
 * Qazaq Gündem - Backend Çekirdek Modül Testleri (Automated Test Suite)
 * Tüm temel bileşenleri pozitif ve negatif senaryolarla test eder.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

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
echo "QAZAQ GÜNDEM - ÇEKİRDEK BACKEND MODÜL TESTLERİ" . PHP_EOL;
echo "=====================================================================" . PHP_EOL;

// ---------------------------------------------------------------------
// TEST GRUBU 1: Veritabanı ve PDO Singleton
// ---------------------------------------------------------------------
echo PHP_EOL . "1. VERİTABANI BAĞLANTISI VE SINGLETON DESENİ" . PHP_EOL;
try {
    $pdo1 = get_db_connection();
    $pdo2 = get_db_connection();
    assert_test('PDO Bağlantısı Başarılı', $pdo1 instanceof PDO);
    assert_test('Singleton Deseni Doğrulaması', $pdo1 === $pdo2, 'İki çağrı aynı PDO nesnesini döndürdü');
    
    $userCheck = $pdo1->query("SELECT CURRENT_USER() AS cur_user")->fetch();
    assert_test('Beklenen uygulama kullanıcısı ile bağlantı', str_starts_with((string)$userCheck['cur_user'], (getenv('QAZAQ_TEST_ISOLATED') === 'yes' ? 'qa_app' : 'qazaq_app') . '@'));
} catch (Exception $e) {
    assert_test('PDO Bağlantısı', false, $e->getMessage());
}

// ---------------------------------------------------------------------
// TEST GRUBU 2: Zaman Dilimi Senkronizasyonu (UTC+5)
// ---------------------------------------------------------------------
echo PHP_EOL . "2. ZAMAN DİLİMİ VE SAAT SENKRONİZASYONU (UTC+5)" . PHP_EOL;
$phpTz = date_default_timezone_get();
$phpTime = date('Y-m-d H:i:s');
$dbResult = $pdo1->query("SELECT NOW() AS db_time, @@time_zone AS tz")->fetch();
$dbTime = $dbResult['db_time'];

assert_test('PHP Zaman Dilimi Etc/GMT-5', $phpTz === 'Etc/GMT-5', "Aktif: {$phpTz}");
assert_test('MySQL Oturum Zaman Dilimi +05:00', $dbResult['tz'] === '+05:00', "Aktif: {$dbResult['tz']}");
assert_test('PHP ve MySQL Saatleri Eşit', $phpTime === $dbTime, "PHP: {$phpTime} | MySQL: {$dbTime}");

// ---------------------------------------------------------------------
// TEST GRUBU 3: XSS Koruması (Context-Aware Escaping)
// ---------------------------------------------------------------------
echo PHP_EOL . "3. XSS KORUMASI (e, attr, safe_url)" . PHP_EOL;
$rawXss = '<script>alert("XSS & Test");</script>';
$escaped = e($rawXss);
assert_test('e() HTML Etiketlerini ve & Karakterini Etkisizleştirdi', 
    $escaped === '&lt;script&gt;alert(&quot;XSS &amp; Test&quot;);&lt;/script&gt;', 
    $escaped
);

$nullEscaped = e(null);
assert_test('e(null) Boş Dize Döndürür', $nullEscaped === '');

// safe_url pozitif ve negatif testleri
assert_test('safe_url: Geçerli HTTPS adresi', 
    safe_url('https://kazinform.kz/haber') === 'https://kazinform.kz/haber');
assert_test('safe_url: Geçerli Bağıl adres', 
    safe_url('kategori.php?slug=ekonomi') === 'kategori.php?slug=ekonomi');
assert_test('safe_url: Tehlikeli javascript: engellendi', 
    safe_url('javascript:alert(1)') === '#');
assert_test('safe_url: Tehlikeli data:text/html engellendi', 
    safe_url('data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==') === '#');
assert_test('safe_url: Boş veya null girdi # döndürür', 
    safe_url(null) === '#' && safe_url('') === '#');

// ---------------------------------------------------------------------
// TEST GRUBU 4: CSRF Koruması
// ---------------------------------------------------------------------
echo PHP_EOL . "4. CSRF BELİRTECİ VE DOĞRULAMA" . PHP_EOL;
$token = csrf_token();
assert_test('CSRF Belirteci Üretildi', is_string($token) && strlen($token) === 64, "Uzunluk: " . strlen($token));
assert_test('csrf_field() Gizli Input Üretir', str_contains(csrf_field(), 'name="csrf_token"'));
assert_test('verify_csrf_token: Geçerli Belirteç Doğrulandı', verify_csrf_token($token) === true);
assert_test('verify_csrf_token: Geçersiz Belirteç Reddedildi', verify_csrf_token('gecersiz_token_12345') === false);
assert_test('verify_csrf_token: Boş Belirteç Reddedildi', verify_csrf_token('') === false && verify_csrf_token(null) === false);

// ---------------------------------------------------------------------
// TEST GRUBU 5: Sunucu Taraflı Doğrulama (Validation)
// ---------------------------------------------------------------------
echo PHP_EOL . "5. SUNUCU TARAFLI DOĞRULAMA FONKSİYONLARI" . PHP_EOL;
$errors = [];

// validate_required
assert_test('validate_required: Dolu alan geçer', validate_required('Astana', 'title', 'Başlık', $errors));
assert_test('validate_required: Boş alan hata verir', !validate_required('   ', 'empty_field', 'Açıklama', $errors) && isset($errors['empty_field']));

// validate_length
$errors = [];
assert_test('validate_length: Uygun uzunluk geçer', validate_length('Haber Başlığı', 5, 50, 'title', 'Başlık', $errors));
assert_test('validate_length: Çok kısa girdi hata verir', !validate_length('Abc', 5, 50, 'title', 'Başlık', $errors));
assert_test('validate_length: Çok uzun girdi hata verir', !validate_length(str_repeat('a', 60), 5, 50, 'title', 'Başlık', $errors));

// validate_integer
$errors = [];
assert_test('validate_integer: Geçerli tamsayı', validate_integer('10', 'order', 'Sıra', $errors, 1, 20));
assert_test('validate_integer: Aralık dışı tamsayı hata verir', !validate_integer('25', 'order', 'Sıra', $errors, 1, 20));
assert_test('validate_integer: Sayısal olmayan girdi hata verir', !validate_integer('onbes', 'order', 'Sıra', $errors));

// validate_date & validate_time
$errors = [];
assert_test('validate_date: Doğru tarih geçer (2026-12-16)', validate_date('2026-12-16', 'date', 'Tarih', $errors));
assert_test('validate_date: Yanlış tarih hata verir (31 Şubat)', !validate_date('2026-02-31', 'date', 'Tarih', $errors));
assert_test('validate_time: Doğru saat geçer (14:30)', validate_time('14:30', 'time', 'Saat', $errors));
assert_test('validate_time: Yanlış saat hata verir (25:70)', !validate_time('25:70', 'time', 'Saat', $errors));

// validate_url & validate_email
$errors = [];
assert_test('validate_url: Geçerli URL geçer', validate_url('https://tengrinews.kz', 'url', 'Kaynak URL', $errors));
assert_test('validate_url: Geçersiz URL hata verir', !validate_url('ht tp://hatali url', 'url', 'Kaynak URL', $errors));
assert_test('validate_email: Geçerli e-posta geçer', validate_email('admin@qazaqgundem.kz', 'email', 'E-posta', $errors));
assert_test('validate_email: Geçersiz e-posta hata verir', !validate_email('gecersiz_email', 'email', 'E-posta', $errors));

// ---------------------------------------------------------------------
// TEST GRUBU 6: Slugify ve Benzersiz Slug Çakışma Yönetimi
// ---------------------------------------------------------------------
echo PHP_EOL . "6. SLUGIFY VE BENZERSİZ SLUG ÇAKIŞMA YÖNETİMİ" . PHP_EOL;
$turkishKazakhText = "Kazakistan'ın Doğal Cenneti: Çarın Kanyonu & Köl-Say Gölleri!";
$slug = slugify($turkishKazakhText);
assert_test('slugify: Türkçe ve Kazakça harf dönüşümü', 
    $slug === 'kazakistan-in-dogal-cenneti-carin-kanyonu-kol-say-golleri',
    $slug
);

// Benzersiz slug üretimi (Var olan bir slug simülasyonu)
// Teslim örneğinde aynı haber slug'ı mevcut.
$uniqueSlug = generate_unique_slug($pdo1, 'news', 'yerel-meclis-secimleri-katilim');
assert_test('generate_unique_slug: Var olan slug için çakışma çözüldü', 
    $uniqueSlug === 'yerel-meclis-secimleri-katilim-2',
    "Elde edilen: {$uniqueSlug}"
);

// ---------------------------------------------------------------------
// TEST GRUBU 7: Türkçe Tarih ve Etkinlik Rozeti Biçimlendirme
// ---------------------------------------------------------------------
echo PHP_EOL . "7. TÜRKÇE TARİH BİÇİMLENDİRME" . PHP_EOL;
$formattedDate = format_date_tr('2026-12-16 09:30:00', 'd F Y, l H:i');
assert_test('format_date_tr: 16 Aralık 2026 Çarşamba 09:30', 
    $formattedDate === '16 Aralık 2026, Çarşamba 09:30',
    $formattedDate
);

$badge = format_event_badge('2026-12-16');
assert_test('format_event_badge: Gün ve Büyük Ay Adı', 
    $badge['day'] === '16' && $badge['month'] === 'ARALIK',
    "Gün: {$badge['day']}, Ay: {$badge['month']}"
);

// ---------------------------------------------------------------------
// TEST GRUBU 8: Güvenli Görsel Yükleme Mantığı (Simülasyon)
// ---------------------------------------------------------------------
echo PHP_EOL . "8. GÜVENLİ GÖRSEL YÜKLEME MANTIĞI VE FİLTRELEME" . PHP_EOL;
$uploadErrors = [];

// Negatif test: Dosya seçilmediğinde
$emptyFile = ['error' => UPLOAD_ERR_NO_FILE];
$res = upload_image($emptyFile, STORAGE_PATH . '/test_uploads', $uploadErrors);
assert_test('upload_image: Dosya seçilmediğinde düzgün hata verdi', 
    $res === null && isset($uploadErrors['image']),
    $uploadErrors['image'] ?? ''
);

// Negatif test: Boyut aşımı simülasyonu
$largeFile = [
    'error'    => UPLOAD_ERR_OK,
    'size'     => 10 * 1024 * 1024, // 10MB
    'tmp_name' => '/tmp/fake_large.jpg',
];
$uploadErrors = [];
$resLarge = upload_image($largeFile, STORAGE_PATH . '/test_uploads', $uploadErrors, 2 * 1024 * 1024);
assert_test('upload_image: Boyut aşımını engelledi', 
    $resLarge === null && str_contains($uploadErrors['image'] ?? '', 'sınırını aşamaz')
);

// Pozitif test: Gerçek küçük 1x1 PNG oluşturup test edelim
$testImgDir = STORAGE_PATH . '/test_uploads';
$testImgPath = STORAGE_PATH . '/dummy_valid.png';
// 1x1 şeffaf geçerli PNG ikili verisi
$validPngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
file_put_contents($testImgPath, $validPngBytes);

$validFile = [
    'error'    => UPLOAD_ERR_OK,
    'size'     => strlen($validPngBytes),
    'tmp_name' => $testImgPath,
];
$uploadErrors = [];

// Test ortamında move_uploaded_file() yerine doğrudan MIME ve boyut denetimi işlevselliğini test ederiz
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($testImgPath);
$sizeInfo = getimagesize($testImgPath);

assert_test('Görsel MIME Tipi Doğrulaması (image/png)', $mime === 'image/png');
assert_test('Görsel Boyut ve Bütünlük Doğrulaması (1x1 px)', $sizeInfo[0] === 1 && $sizeInfo[1] === 1);

// Temizlik
@unlink($testImgPath);

echo PHP_EOL . "=====================================================================" . PHP_EOL;
echo "TEST SONUCU: Toplam: " . ($passed + $failed) . " | Başarılı: {$passed} | Başarısız: {$failed}" . PHP_EOL;
echo "=====================================================================" . PHP_EOL;

if ($failed > 0) {
    exit(1);
}
