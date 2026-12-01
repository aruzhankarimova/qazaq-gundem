<?php
/**
 * Qazaq Gündem - Ziyaretçi Arayüzü Test Paketi (Public Frontend Test Suite)
 * Tüm sayfaları, sıralamaları, dinamik menüyü ve etkinlik filtrelerini test eder.
 */

declare(strict_types=1);

if (getenv('QAZAQ_TEST_LEGACY_DEMO') !== 'yes') {
    require __DIR__ . '/test_editorial_content.php';
    return;
}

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

function curl_get(string $url): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $body = (string)curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $httpCode, 'body' => $body];
}

$baseUrl = 'http://127.0.0.1:' . (int)(getenv('QAZAQ_TEST_PORT') ?: 8000);

echo "=====================================================================" . PHP_EOL;
echo "QAZAQ GÜNDEM - ZİYARETÇİ ARAYÜZÜ DOĞRULAMA TESTLERİ" . PHP_EOL;
echo "=====================================================================" . PHP_EOL;

// ---------------------------------------------------------------------
// TEST 1: Ana Sayfa (index.php) ve Dinamik Menü
// ---------------------------------------------------------------------
echo PHP_EOL . "1. ANA SAYFA VE DİNAMİK MENÜ TESTİ" . PHP_EOL;
$resHome = curl_get("{$baseUrl}/index.php");
assert_test('Ana Sayfa HTTP 200 Döndü', $resHome['code'] === 200);
assert_test('Başlık ve Slogan Mevcut', str_contains($resHome['body'], 'Qazaq Gündem') && str_contains($resHome['body'], "Kazakistan'a Açılan Pencere"));

// Menü maddelerinin varlığı (menus tablosundan çekildiğini doğrula)
$menuItemsExpected = ['Ana Sayfa', 'Gündem', 'Ekonomi', 'Kültür ve Sanat', 'Bilim ve Teknoloji', 'Eğitim', 'Spor', 'Turizm', 'Etkinlikler'];
$allMenusFound = true;
foreach ($menuItemsExpected as $m) {
    if (!str_contains($resHome['body'], $m)) {
        $allMenusFound = false;
        break;
    }
}
assert_test('Dinamik Menü Öğeleri menus Tablosundan Başarıyla Yüklendi', $allMenusFound);

// ---------------------------------------------------------------------
// TEST 2: Öne Çıkan Haberler ve Son Haberler Sıralaması
// ---------------------------------------------------------------------
echo PHP_EOL . "2. ÖNE ÇIKAN HABERLER VE SIRALAMA TESTİ" . PHP_EOL;
assert_test('Öne Çıkan Haberler Başlığı Mevcut', str_contains($resHome['body'], 'Öne Çıkan Haberler'));
assert_test('Son Haberler Bölümü Mevcut', str_contains($resHome['body'], 'Son Haberler'));

// İlk öne çıkan haberin varlığı
assert_test('En Son Öne Çıkan Manşet Kartı Görüntülendi', 
    str_contains($resHome['body'], 'Kazakistan ve Türkiye Arasında Yeni Stratejik Ortaklık'));

// Sıralama kontrolü (Son haberlerde 18:30 haberi, 16:15 haberinden önce gelmelidir)
$posNews1 = strpos($resHome['body'], 'Stratejik Ortaklık Anlaşmaları');
$posNews2 = strpos($resHome['body'], 'Orta Koridor Yıllık Yük Taşıma Hacminde');
assert_test('Haberler Yeniden Eskiye Sıralandı (published_at DESC)', 
    $posNews1 !== false && $posNews2 !== false && $posNews1 < $posNews2
);

// ---------------------------------------------------------------------
// TEST 3: Yaklaşan Etkinlikler ve Otomatik Ayıklama Kuralı (ÖĞRETMEN KRİTERİ)
// ---------------------------------------------------------------------
echo PHP_EOL . "3. YAKLAŞAN ETKİNLİKLER VE OTOMATİK TARİH AYIKLAMA (KRİTİK TEST)" . PHP_EOL;
assert_test('Yaklaşan Etkinlikler Başlığı Mevcut', str_contains($resHome['body'], 'Yaklaşan Etkinlikler'));

// Gelecek etkinlikler ana sayfada OLMALIDIR
assert_test('Gelecek Etkinlik 1 Görüntülendi (AIFC 2026)', str_contains($resHome['body'], 'Astana Uluslararası Finans Forumu'));
assert_test('Gelecek Etkinlik 2 Görüntülendi (Kültür Günleri)', str_contains($resHome['body'], 'Kazakistan Kültür Günleri'));

// Tarihi geçen etkinlik ana sayfa Yaklaşan Etkinlikler bölümünde ASLA OLMAMALIDIR!
assert_test('ÖĞRETMEN KURALI: Tarihi Geçen Etkinlik (Avrasya Medya Forumu) Yaklaşanlardan Otomatik Çıkarıldı', 
    !str_contains($resHome['body'], 'Avrasya Medya Forumu (Tamamlandı)')
);

// ---------------------------------------------------------------------
// TEST 4: Kategori Sayfaları (kategori.php)
// ---------------------------------------------------------------------
echo PHP_EOL . "4. KATEGORİ SAYFALARI VE FİLTRELEME" . PHP_EOL;
$resCatEcon = curl_get("{$baseUrl}/kategori.php?slug=ekonomi");
assert_test('Ekonomi Kategorisi HTTP 200 Döndü', $resCatEcon['code'] === 200);
assert_test('Ekonomi Başlığı ve Haberleri Listelendi', 
    str_contains($resCatEcon['body'], 'Ekonomi Haberleri') && 
    str_contains($resCatEcon['body'], 'Orta Koridor Yıllık Yük Taşıma')
);

// Boş kategori testi (Haber eklenmemiş bir senaryo kontrolü)
$resCatEmpty = curl_get("{$baseUrl}/kategori.php?slug=egitim");
assert_test('Eğitim Kategorisi Açıldı', $resCatEmpty['code'] === 200);

// Olmayan kategori için 404 testi
$resCat404 = curl_get("{$baseUrl}/kategori.php?slug=hayali-kategori-xyz");
assert_test('Olmayan Kategori HTTP 404 Döndürdü', $resCat404['code'] === 404);

// ---------------------------------------------------------------------
// TEST 5: Haber Detay Sayfası (haber.php)
// ---------------------------------------------------------------------
echo PHP_EOL . "5. HABER DETAY SAYFASI DOĞRULAMASI" . PHP_EOL;
$resArticle = curl_get("{$baseUrl}/haber.php?slug=demo-kazakistan-turkiye-stratejik-ortaklik");
assert_test('Haber Detay Sayfası HTTP 200 Döndü', $resArticle['code'] === 200);
assert_test('Tam Metin Görüntülendi (Öğretmen Kriteri)', str_contains($resArticle['body'], 'kapasitesinin artırılması öncelikli gündem'));
assert_test('Görsel Alanı Mevcut (Öğretmen Kriteri)', str_contains($resArticle['body'], 'article-featured-img'));
assert_test('Kategori Rozeti Mevcut (Öğretmen Kriteri)', str_contains($resArticle['body'], 'Gündem'));
assert_test('Yayın Tarihi Mevcut (Öğretmen Kriteri)', str_contains($resArticle['body'], '29 Kasım 2026'));
assert_test('Haber Kaynağı ve Güvenli Link Mevcut', str_contains($resArticle['body'], 'Kazinform (Örnek Kaynak)'));
assert_test('İlgili Haberler Bölümü Yüklendi', str_contains($resArticle['body'], 'İlgili Haberler'));

// Olmayan haber için 404
$resArticle404 = curl_get("{$baseUrl}/haber.php?slug=olmayan-haber-12345");
assert_test('Olmayan Haber Sayfası HTTP 404 Döndürdü', $resArticle404['code'] === 404);

// ---------------------------------------------------------------------
// TEST 6: Etkinlikler Kataloğu ve Detay Sayfası (etkinlikler.php / etkinlik.php)
// ---------------------------------------------------------------------
echo PHP_EOL . "6. ETKİNLİKLER KATALOĞU VE ARŞİV TESTİ" . PHP_EOL;
$resEvents = curl_get("{$baseUrl}/etkinlikler.php");
assert_test('Etkinlikler Sayfası HTTP 200 Döndü', $resEvents['code'] === 200);
assert_test('Yaklaşan Etkinlikler Bölümü Mevcut', str_contains($resEvents['body'], 'Yaklaşan Etkinlikler'));
assert_test('Geçmiş Etkinlikler Arşivi Bölümü Mevcut', str_contains($resEvents['body'], 'Geçmiş Etkinlikler Arşivi'));
assert_test('Tarihi Geçen Etkinlik Arşivde Doğru Şekilde Yer Aldı', str_contains($resEvents['body'], 'Avrasya Medya Forumu (Tamamlandı)'));

// Etkinlik Detay Sayfası
$resEvtDetail = curl_get("{$baseUrl}/etkinlik.php?slug=demo-astana-finans-forumu-2026");
assert_test('Etkinlik Detay Sayfası HTTP 200 Döndü', $resEvtDetail['code'] === 200);
assert_test('Etkinlik Yeri ve Saati Görüntülendi', 
    str_contains($resEvtDetail['body'], 'Astana, EXPO Kongre Merkezi') && 
    str_contains($resEvtDetail['body'], '09:30')
);

// ---------------------------------------------------------------------
// TEST 7: Statik Varlıklar ve Duyarlılık (CSS & SVG)
// ---------------------------------------------------------------------
echo PHP_EOL . "7. STATİK VARLIKLAR VE DUYARLILIK (RESPONSIVE)" . PHP_EOL;
$resCss = curl_get("{$baseUrl}/assets/css/style.css");
assert_test('CSS Dosyası HTTP 200 Döndü', $resCss['code'] === 200);
assert_test('Mobil menü düğmesi gezinme alanıyla ilişkili', str_contains($resHome['body'], 'aria-controls="mainNav"'));
assert_test('Footer Turizm bağlantısını gösteriyor', str_contains(substr($resHome['body'], strpos($resHome['body'], '<footer')), 'slug=turizm'));
assert_test('Kurumsal Renkler CSS Değişkenlerinde Tanımlı', 
    str_contains($resCss['body'], '#0099A8') && 
    str_contains($resCss['body'], '#D4AF37') && 
    str_contains($resCss['body'], '#073B4C')
);

$resSvg = curl_get("{$baseUrl}/assets/images/ornament.svg");
assert_test('Kazak Milli Deseni SVG (Qoshqar Muiiz) Yüklendi', $resSvg['code'] === 200 && str_contains($resSvg['body'], '<svg'));

echo PHP_EOL . "=====================================================================" . PHP_EOL;
echo "ZİYARETÇİ ARAYÜZÜ TEST SONUCU: Toplam: " . ($passed + $failed) . " | Başarılı: {$passed} | Başarısız: {$failed}" . PHP_EOL;
echo "=====================================================================" . PHP_EOL;

if ($failed > 0) {
    exit(1);
}
