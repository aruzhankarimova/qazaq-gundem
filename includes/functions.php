<?php
/**
 * Qazaq Gündem - Çekirdek Güvenlik ve Yardımcı Fonksiyonlar (Core Functions)
 * XSS Koruması, CSRF Koruması, Doğrulama (Validation), Görsel Yükleme ve Yardımcılar
 */

declare(strict_types=1);

// =====================================================================
// 1. XSS KORUMASI (Cross-Site Scripting Protection)
// =====================================================================

/**
 * HTML gövde metinleri için güvenli çıktı üretir.
 *
 * @param string|null $value
 * @return string
 */
function e(?string $value): string
{
    if ($value === null) {
        return '';
    }
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * HTML öznitelikleri (attribute: title, alt, placeholder) için güvenli çıktı üretir.
 *
 * @param string|null $value
 * @return string
 */
function attr(?string $value): string
{
    return e($value);
}

/**
 * URL adreslerini doğrular ve javascript:, data:, vbscript: gibi tehlikeli şemaları engeller.
 *
 * @param string|null $url
 * @param bool $allowRelative Bağıl URL'lere (ör. index.php, kategori.php?slug=ekonomi) izin verilsin mi?
 * @return string Güvenli URL veya '#'
 */
function safe_url(?string $url, bool $allowRelative = true): string
{
    if ($url === null || trim($url) === '') {
        return '#';
    }

    $trimmed = trim($url);

    // Bağıl adres kontrolü
    if ($allowRelative && !str_starts_with($trimmed, '//')) {
        // Güvenli yerel bağlantılar: index.php, /haber, kategori.php vb.
        if (preg_match('/^[a-zA-Z0-9_\-\.\/\?=&%#]+$/', $trimmed) && !preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $trimmed)) {
            return e($trimmed);
        }
    }

    // Mutlak URL kontrolü (yalnızca http ve https)
    $scheme = parse_url($trimmed, PHP_URL_SCHEME);
    if ($scheme !== null && in_array(strtolower($scheme), ['http', 'https'], true)) {
        if (filter_var($trimmed, FILTER_VALIDATE_URL) !== false) {
            return e($trimmed);
        }
    }

    return '#';
}

// =====================================================================
// 2. CSRF KORUMASI (Cross-Site Request Forgery Protection)
// =====================================================================

/**
 * Oturum için güvenli bir CSRF belirteci (token) üretir veya mevcut olanı döndürür.
 *
 * @return string
 */
function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string)$_SESSION['csrf_token'];
}

/**
 * HTML formları için gizli CSRF girdi alanını üretir.
 *
 * @return string
 */
function csrf_field(): string
{
    $token = csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

/**
 * Formdan gelen CSRF belirtecini zamanlama saldırılarına dayanıklı (timing-safe) biçimde doğrular.
 *
 * @param string|null $token
 * @return bool
 */
function verify_csrf_token(?string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals((string)$_SESSION['csrf_token'], (string)$token);
}

// =====================================================================
// 3. SUNUCU TARAFLI DOĞRULAMA (Server-Side Validation)
// =====================================================================

/**
 * Zorunlu alan kontrolü.
 */
function validate_required(mixed $value, string $fieldKey, string $fieldLabel, array &$errors): bool
{
    if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && empty($value))) {
        $errors[$fieldKey] = "{$fieldLabel} alanı zorunludur.";
        return false;
    }
    return true;
}

/**
 * Dize uzunluğu kontrolü.
 */
function validate_length(string $value, int $min, int $max, string $fieldKey, string $fieldLabel, array &$errors): bool
{
    $len = mb_strlen(trim($value), 'UTF-8');
    if ($len < $min || $len > $max) {
        $errors[$fieldKey] = "{$fieldLabel} {$min} ile {$max} karakter arasında olmalıdır.";
        return false;
    }
    return true;
}

/**
 * Tamsayı doğrulaması.
 */
function validate_integer(mixed $value, string $fieldKey, string $fieldLabel, array &$errors, ?int $min = null, ?int $max = null): bool
{
    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
        $errors[$fieldKey] = "{$fieldLabel} geçerli bir tamsayı olmalıdır.";
        return false;
    }

    $val = (int)$value;
    if ($min !== null && $val < $min) {
        $errors[$fieldKey] = "{$fieldLabel} en az {$min} olmalıdır.";
        return false;
    }
    if ($max !== null && $val > $max) {
        $errors[$fieldKey] = "{$fieldLabel} en fazla {$max} olabilir.";
        return false;
    }

    return true;
}

/**
 * Tarih biçimi doğrulaması (YYYY-MM-DD).
 */
function validate_date(string $value, string $fieldKey, string $fieldLabel, array &$errors, string $format = 'Y-m-d'): bool
{
    $d = DateTime::createFromFormat($format, trim($value));
    if (!$d || $d->format($format) !== trim($value)) {
        $errors[$fieldKey] = "{$fieldLabel} geçerli bir tarih biçiminde (ör. 2026-12-31) olmalıdır.";
        return false;
    }
    return true;
}

/**
 * Saat biçimi doğrulaması (HH:MM veya HH:MM:SS).
 */
function validate_time(string $value, string $fieldKey, string $fieldLabel, array &$errors): bool
{
    $trimmed = trim($value);
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $trimmed)) {
        $errors[$fieldKey] = "{$fieldLabel} geçerli bir saat biçiminde (ör. 14:30) olmalıdır.";
        return false;
    }
    return true;
}

/**
 * Web adresi (URL) doğrulaması.
 */
function validate_url(string $value, string $fieldKey, string $fieldLabel, array &$errors, bool $allowRelative = false): bool
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return true;
    }

    if ($allowRelative && !str_starts_with($trimmed, '//')) {
        if (preg_match('/^[a-zA-Z0-9_\-\.\/\?=&%#]+$/', $trimmed) && !preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $trimmed)) {
            return true;
        }
    }

    $scheme = parse_url($trimmed, PHP_URL_SCHEME);
    if ($scheme !== null && in_array(strtolower($scheme), ['http', 'https'], true)) {
        if (filter_var($trimmed, FILTER_VALIDATE_URL) !== false) {
            return true;
        }
    }

    $errors[$fieldKey] = "{$fieldLabel} geçerli bir web adresi (http:// veya https://) olmalıdır.";
    return false;
}

/**
 * E-posta doğrulaması.
 */
function validate_email(string $value, string $fieldKey, string $fieldLabel, array &$errors): bool
{
    $trimmed = trim($value);
    if (filter_var($trimmed, FILTER_VALIDATE_EMAIL) === false) {
        $errors[$fieldKey] = "{$fieldLabel} geçerli bir e-posta adresi olmalıdır.";
        return false;
    }
    return true;
}

// =====================================================================
// 4. GÜVENLİ GÖRSEL YÜKLEME (Secure Image Upload)
// =====================================================================

/**
 * Yüklenen görseli doğrular, MIME tipini ve piksel boyutlarını denetler,
 * rastgele güvenli dosya adı üreterek hedef klasöre kaydeder.
 *
 * @param array $file $_FILES['image'] dizisi
 * @param string $destinationDir Hedef klasörün mutlak yolu
 * @param array &$errors Hata mesajlarının ekleneceği dizi
 * @param int $maxBytes Azami dosya boyutu (varsayılan: 3 MB)
 * @param array $allowedMimes İzin verilen MIME tipleri
 * @return string|null Başarılı ise dosya adı, aksi halde null
 */
function upload_image(
    array $file,
    string $destinationDir,
    array &$errors,
    int $maxBytes = 3145728, // 3MB
    array $allowedMimes = ['image/jpeg', 'image/png', 'image/webp']
): ?string {
    // 1. Temel PHP yükleme hata kontrolü
    if (!isset($file['error']) || is_array($file['error'])) {
        $errors['image'] = 'Geçersiz dosya parametresi.';
        return null;
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        $errors['image'] = 'Lütfen bir görsel dosyası seçiniz.';
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['image'] = 'Dosya yüklenirken bir hata oluştu (Kod: ' . (int)$file['error'] . ').';
        return null;
    }

    // 2. Boyut kontrolü
    if ($file['size'] > $maxBytes) {
        $maxMb = round($maxBytes / (1024 * 1024), 1);
        $errors['image'] = "Dosya boyutu {$maxMb} MB sınırını aşamaz.";
        return null;
    }

    if (!is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
        $errors['image'] = 'Geçerli bir HTTP yüklemesi bulunamadı.';
        return null;
    }

    // 3. Gerçek MIME tipi kontrolü (finfo ile dosya başlığı okunur, istemciye güvenilmez)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);

    if (!in_array($realMime, $allowedMimes, true)) {
        $errors['image'] = 'Yalnızca JPG, PNG ve WebP formatında görseller kabul edilir.';
        return null;
    }

    // 4. Görsel bütünlüğü kontrolü (getimagesize ile bozuk veya zararlı içerik engellenir)
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false || $imageInfo[0] > 5000 || $imageInfo[1] > 5000 || $imageInfo[0] * $imageInfo[1] > 12000000) {
        $errors['image'] = 'Yüklenen dosya geçerli bir görsel değil.';
        return null;
    }

    // 5. Uzantı eşleme
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $ext = $extensions[$realMime] ?? 'jpg';

    // 6. Kriptografik rastgele güvenli dosya adı üretimi
    $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
    $targetPath = rtrim($destinationDir, '/') . '/' . $randomName;

    // Hedef klasörün varlığını denetle
    if (!is_dir($destinationDir)) {
        if (!mkdir($destinationDir, 0755, true) && !is_dir($destinationDir)) {
            $errors['image'] = 'Yükleme klasörü oluşturulamadı.';
            return null;
        }
    }

    // Görseli piksel verisinden yeniden üret; yüklenen dosya doğrudan sunulmaz.
    $bytes = file_get_contents($file['tmp_name']);
    $image = $bytes === false ? false : @imagecreatefromstring($bytes);
    if ($image === false) {
        $errors['image'] = 'Görsel çözümlenemedi.';
        return null;
    }
    imagesavealpha($image, true);
    $output = tmpfile();
    if ($output === false) {
        $errors['image'] = 'Görsel işlenemedi.';
        return null;
    }
    try {
        $encoded = match ($realMime) {
            'image/jpeg' => imagejpeg($image, $output, 88),
            'image/png' => imagepng($image, $output),
            'image/webp' => imagewebp($image, $output, 88),
            default => false,
        };
        $size = ftell($output);
        if (!$encoded || !$size || $size > $maxBytes) {
            $errors['image'] = 'İşlenen görsel 3 MB sınırını aşıyor veya kaydedilemedi.';
            return null;
        }
        rewind($output);
        $target = fopen($targetPath, 'xb');
        if ($target === false) {
            $errors['image'] = 'Görsel kaydedilemedi.';
            return null;
        }
        $written = stream_copy_to_stream($output, $target);
        fclose($target);
        if ($written !== $size) {
            unlink($targetPath);
            $errors['image'] = 'Görsel eksiksiz kaydedilemedi.';
            return null;
        }
    } finally {
        fclose($output);
    }

    return $randomName;
}

// =====================================================================
// 5. YARDIMCI VE BİÇİMLENDİRME FONKSİYONLARI (Helpers)
// =====================================================================

/**
 * Türkçe ve Kazakça karakterleri destekleyen ÇПУ (Slug) üretici.
 *
 * @param string $text
 * @return string
 */
function slugify(string $text): string
{
    // Türkçe ve Kazakça harf dönüşüm haritası
    $map = [
        // Türkçe
        'ç' => 'c', 'Ç' => 'c',
        'ğ' => 'g', 'Ğ' => 'g',
        'ı' => 'i', 'I' => 'i', 'İ' => 'i',
        'ö' => 'o', 'Ö' => 'o',
        'ş' => 's', 'Ş' => 's',
        'ü' => 'u', 'Ü' => 'u',
        // Kazakça Kiril
        'ә' => 'a', 'Ә' => 'a',
        'ғ' => 'g', 'Ғ' => 'g',
        'қ' => 'q', 'Қ' => 'q',
        'ң' => 'n', 'Ң' => 'n',
        'ө' => 'o', 'Ө' => 'o',
        'ұ' => 'u', 'Ұ' => 'u',
        'ү' => 'u', 'Ү' => 'u',
        'һ' => 'h', 'Һ' => 'h',
        'і' => 'i', 'І' => 'i',
    ];

    $text = strtr($text, $map);

    // Küçük harfe çevir
    $text = mb_strtolower($text, 'UTF-8');

    // Harf ve rakam dışındaki karakterleri tire ile değiştir
    $text = preg_replace('/[^a-z0-9\-]+/u', '-', $text);

    // Tekrarlanan tireleri temizle
    $text = preg_replace('/-+/', '-', $text);

    // Baş ve sondaki tireleri kırp
    return trim($text, '-');
}

/**
 * Veritabanında çakışmaları önleyen benzersiz slug üretir (örn. baslik, baslik-2, baslik-3).
 *
 * @param PDO $pdo
 * @param string $table Tablo adı (news veya events)
 * @param string $title Başlık
 * @param int|null $excludeId Güncelleme sırasında hariç tutulacak mevcut ID
 * @return string
 */
function generate_unique_slug(PDO $pdo, string $table, string $title, ?int $excludeId = null): string
{
    if (!in_array($table, ['news', 'events'], true)) {
        throw new InvalidArgumentException('Geçersiz içerik tablosu.');
    }
    $baseSlug = rtrim(substr(slugify($title), 0, 235), '-');
    if ($baseSlug === '') {
        $baseSlug = 'icerik-' . bin2hex(random_bytes(4));
    }

    $slug = $baseSlug;
    $counter = 1;

    $sql = "SELECT id FROM `{$table}` WHERE `slug` = :slug";
    if ($excludeId !== null) {
        $sql .= " AND `id` != :exclude_id";
    }

    $stmt = $pdo->prepare($sql);

    while (true) {
        $params = [':slug' => $slug];
        if ($excludeId !== null) {
            $params[':exclude_id'] = $excludeId;
        }

        $stmt->execute($params);
        if ($stmt->fetch() === false) {
            // Çakışma yok, bu slug kullanılabilir
            return $slug;
        }

        $counter++;
        $slug = "{$baseSlug}-{$counter}";
    }
}

/**
 * Tarihi Türkçe ay isimleriyle biçimlendirir.
 *
 * @param string $datetime
 * @param string $format
 * @return string
 */
function format_date_tr(string $datetime, string $format = 'd F Y, H:i'): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }

    $monthsEn = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];
    $monthsTr = [
        'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran',
        'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'
    ];

    $daysEn = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $daysTr = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];

    $formatted = date($format, $timestamp);
    $formatted = str_replace($monthsEn, $monthsTr, $formatted);
    return str_replace($daysEn, $daysTr, $formatted);
}

/**
 * Etkinlik kartları için gün ve Türkçe büyük harfli ay döndürür.
 *
 * @param string $date (YYYY-MM-DD)
 * @return array ['day' => '16', 'month' => 'ARALIK']
 */
function format_event_badge(string $date): array
{
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return ['day' => '--', 'month' => '---'];
    }

    $monthsTrUpper = [
        1 => 'OCAK', 2 => 'ŞUBAT', 3 => 'MART', 4 => 'NİSAN',
        5 => 'MAYIS', 6 => 'HAZİRAN', 7 => 'TEMMUZ', 8 => 'AĞUSTOS',
        9 => 'EYLÜL', 10 => 'EKİM', 11 => 'KASIM', 12 => 'ARALIK'
    ];

    $day = date('d', $timestamp);
    $monthNum = (int)date('n', $timestamp);

    return [
        'day'   => $day,
        'month' => $monthsTrUpper[$monthNum] ?? '---'
    ];
}

// =====================================================================
// 6. FLASH MESAJLARI VE YÖNLENDİRME (Flash Messages & Redirect)
// =====================================================================

/**
 * Kullanıcıya tek seferlik bildirim mesajı ayarlar (success, error, warning, info).
 */
function set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Bekleyen tüm bildirim mesajlarını alır ve temizler.
 */
function get_flash_messages(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Sayfayı belirtilen adrese yönlendirir ve betik çalışmasını durdurur.
 */
function redirect(string $url): void
{
    header("Location: {$url}");
    exit;
}
