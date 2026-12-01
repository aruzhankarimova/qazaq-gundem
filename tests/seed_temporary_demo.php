<?php
/**
 * Qazaq Gündem - Geçici Demo Veri Yükleyici (Temporary Demo Seeder)
 * Tasarım ve Arayüz Testleri İçin Açıkça [DEMO] Olarak İşaretlenmiş Örnek İçerikler Ekler.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';

$pdo = get_db_connection();

echo "=== GEÇİCİ DEMO VERİLERİ YÜKLENİYOR ===" . PHP_EOL;

// Temizlik: Önceki demo verilerini temizle
$pdo->query("DELETE FROM `news` WHERE `title` LIKE '[DEMO]%'");
$pdo->query("DELETE FROM `events` WHERE `title` LIKE '[DEMO]%'");

// 1. Örnek Haberler (4 Öne Çıkan, 3 Normal)
$demoNews = [
    [
        'category_id'  => 1, // Gündem
        'title'        => "[DEMO] Kazakistan ve Türkiye Arasında Yeni Stratejik Ortaklık Anlaşmaları İmzalandı",
        'slug'         => "demo-kazakistan-turkiye-stratejik-ortaklik",
        'summary'      => "[DEMO İÇERİK] Astana'da düzenlenen zirvede iki kardeş ülke arasındaki ticaret hacmini 15 milyar dolara çıkarma hedefi belirlendi.",
        'content'      => "Bu içerik arayüz ve tasarım testleri için hazırlanmış geçici bir DEMO yayınıdır.\n\nAstana'da bir araya gelen heyetler; lojistik, enerji, tarım ve yüksek teknoloji alanlarında kapsamlı iş birliği protokollerine imza attı. Orta Koridor'un kapasitesinin artırılması öncelikli gündem maddesi oldu.",
        'image_url'    => "assets/images/default-news.svg",
        'source_name'  => "Kazinform (Örnek Kaynak)",
        'source_url'   => "https://www.inform.kz",
        'is_featured'  => 1,
        'published_at' => '2026-11-29 18:30:00',
    ],
    [
        'category_id'  => 2, // Ekonomi
        'title'        => "[DEMO] Orta Koridor Yıllık Yük Taşıma Hacminde Yeni Rekor Kırdı",
        'slug'         => "demo-orta-koridor-yuk-tasima-rekoru",
        'summary'      => "[DEMO İÇERİK] Hazar Denizi üzerinden geçen Trans-Hazar Uluslararası Taşımacılık Güzergahı yük trafiğinde %40 artış kaydetti.",
        'content'      => "Bu içerik arayüz ve tasarım testleri için hazırlanmış geçici bir DEMO yayınıdır.\n\nKazakistan Demiryolları (KTZ), Avrupa ile Asya arasındaki yük taşımacılığında transit sürelerin 14 güne kadar indirildiğini duyurdu.",
        'image_url'    => "assets/images/default-news.svg",
        'source_name'  => "Astana Times (Örnek Kaynak)",
        'source_url'   => "https://astanatimes.com",
        'is_featured'  => 1,
        'published_at' => '2026-11-29 16:15:00',
    ],
    [
        'category_id'  => 4, // Bilim ve Teknoloji
        'title'        => "[DEMO] Astana Hub Girişimleri Yapay Zekâ İhracatını İki Katına Çıkardı",
        'slug'         => "demo-astana-hub-yapay-zeka-ihracati",
        'summary'      => "[DEMO İÇERİK] Orta Asya'nın en büyük teknoparkı Astana Hub bünyesindeki Türk ve Kazak yazılımcılar küresel pazara açılıyor.",
        'content'      => "Bu içerik arayüz ve tasarım testleri için hazırlanmış geçici bir DEMO yayınıdır.\n\nDijital Kalkınma ve İnovasyon Bakanlığı verilerine göre, yerli yapay zekâ modelleri lojistik ve kamu hizmetlerinde aktif olarak uygulanmaya başlandı.",
        'image_url'    => "assets/images/default-news.svg",
        'source_name'  => "Tengrinews (Örnek Kaynak)",
        'source_url'   => "https://tengrinews.kz",
        'is_featured'  => 1,
        'published_at' => '2026-11-29 14:00:00',
    ],
    [
        'category_id'  => 3, // Kültür ve Sanat
        'title'        => "[DEMO] Dimash Kudaibergen Dünya Turnesi Kapsamında Yeni Konserlerini Duyurdu",
        'slug'         => "demo-dimash-kudaibergen-dunya-turnesi",
        'summary'      => "[DEMO İÇERİK] Dünyaca ünlü Kazak sanatçı Dimash Kudaibergen, geleneksel dombıra motiflerini modern orkestrayla buluşturuyor.",
        'content'      => "Bu içerik arayüz ve tasarım testleri için hazırlanmış geçici bir DEMO yayınıdır.\n\nKonser programında Almatı, İstanbul, Londra ve New York durakları yer alıyor. Sanatçı, Kazak müziğini dünya sahnelerine taşımaktan gurur duyduğunu belirtti.",
        'image_url'    => "assets/images/default-news.svg",
        'source_name'  => "Khabar 24 (Örnek Kaynak)",
        'source_url'   => "https://24.kz",
        'is_featured'  => 1,
        'published_at' => '2026-11-29 11:45:00',
    ],
    [
        'category_id'  => 7, // Turizm
        'title'        => "[DEMO] Çarın Kanyonu ve Köl-Say Gölleri Doğa Tutkunlarını Büyülüyor",
        'slug'         => "demo-carin-kanyonu-ve-kolsay-golleri",
        'summary'      => "[DEMO İÇERİK] Kazakistan'ın eşsiz jeolojik oluşumu Çarın Kanyonu, sonbahar sezonunda Türkiye'den gelen ziyaretçilerin gözdesi oldu.",
        'content'      => "Bu içerik arayüz ve tasarım testleri için hazırlanmış geçici bir DEMO yayınıdır.\n\nAlmatı bölgesinde yer alan milli parklar, modern eko-turizm altyapısı ve yürüyüş parkurları ile bölge turizmine büyük katkı sağlıyor.",
        'image_url'    => "assets/images/default-news.svg",
        'source_name'  => "Kazakh Tourism (Örnek)",
        'source_url'   => "https://kazakhstan.travel",
        'is_featured'  => 0,
        'published_at' => '2026-11-28 17:00:00',
    ],
    [
        'category_id'  => 5, // Eğitim
        'title'        => "[DEMO] Nazarbayev Üniversitesi Uluslararası Araştırma Sıralamalarında Yükseliyor",
        'slug'         => "demo-nazarbayev-universitesi-siralamasi",
        'summary'      => "[DEMO İÇERİK] Bilimsel yayın ve patent sayısında Avrasya bölgesinin lider kurumları arasına giren üniversite yeni burs programı açıkladı.",
        'content'      => "Bu içerik arayüz ve tasarım testleri için hazırlanmış geçici bir DEMO yayınıdır.\n\nMühendislik, tıp ve yapay zekâ laboratuvarları Türk üniversiteleri ile ortak akademik projelere hazırlanıyor.",
        'image_url'    => "assets/images/default-news.svg",
        'source_name'  => "Kazinform (Örnek Kaynak)",
        'source_url'   => "https://www.inform.kz",
        'is_featured'  => 0,
        'published_at' => '2026-11-28 12:30:00',
    ],
    [
        'category_id'  => 6, // Spor
        'title'        => "[DEMO] Kazakistan Milli Boks Takımı Dünya Şampiyonası Öncesi Kampa Girdi",
        'slug'         => "demo-kazakistan-boks-takimi-kampi",
        'summary'      => "[DEMO İÇERİK] Geleneksel olarak boks sporunun en başarılı ülkelerinden Kazakistan, hazırlık turnuvalarında tam kadro yer alacak.",
        'content'      => "Bu içerik arayüz ve tasarım testleri için hazırlanmış geçici bir DEMO yayınıdır.\n\nAlmatı'daki yüksek irtifa olimpik hazırlık merkezinde antrenmanlarını sürdüren milli sporcular altın madalya hedefliyor.",
        'image_url'    => "assets/images/default-news.svg",
        'source_name'  => "Sports.kz (Örnek Kaynak)",
        'source_url'   => "https://www.sports.kz",
        'is_featured'  => 0,
        'published_at' => '2026-11-27 15:20:00',
    ]
];

$insertNews = $pdo->prepare('
    INSERT INTO `news` (`category_id`, `title`, `slug`, `summary`, `content`, `image_url`, `source_name`, `source_url`, `is_featured`, `published_at`)
    VALUES (:category_id, :title, :slug, :summary, :content, :image_url, :source_name, :source_url, :is_featured, :published_at)
');

foreach ($demoNews as $item) {
    $insertNews->execute($item);
}
echo "  [OK] " . count($demoNews) . " adet örnek demo haber eklendi." . PHP_EOL;

// 2. Örnek Etkinlikler (3 Yaklaşan Gelecek Etkinlik, 1 Geçmiş Arşiv Etkinliği)
$demoEvents = [
    [
        'title'       => "[DEMO] Astana Uluslararası Finans Forumu (AIFC 2026)",
        'slug'        => "demo-astana-finans-forumu-2026",
        'description' => "[DEMO İÇERİK] Avrasya'nın finans merkezi Astana'da küresel yatırımcılar, bankacılık liderleri ve fintech girişimcileri bir araya geliyor.",
        'event_date'  => '2026-12-08',
        'event_time'  => '09:30:00',
        'location'    => "Astana, EXPO Kongre Merkezi",
        'image_url'   => "assets/images/default-news.svg",
    ],
    [
        'title'       => "[DEMO] Kazakistan Kültür Günleri ve Geleneksel El Sanatları Sergisi",
        'slug'        => "demo-kazakistan-kultur-gunleri-sergisi",
        'description' => "[DEMO İÇERİK] Geleneksel keçe işlemeciliği, altın işlemeli halılar ve kadim Türk dünyası takı tasarımcıları Almatı'da buluşuyor.",
        'event_date'  => '2026-12-14',
        'event_time'  => '14:00:00',
        'location'    => "Almatı, Cumhuriyet Sarayı",
        'image_url'   => "assets/images/default-news.svg",
    ],
    [
        'title'       => "[DEMO] Digital Bridge 2026: Avrasya İnovasyon Zirvesi",
        'slug'        => "demo-digital-bridge-inovasyon-zirvesi-2026",
        'description' => "[DEMO İÇERİK] Bölgenin en büyük teknoloji konferansı. 50'den fazla ülkeden 10 bin teknoloji meraklısı yapay zekâ geleceğini tartışıyor.",
        'event_date'  => '2026-12-22',
        'event_time'  => '10:00:00',
        'location'    => "Astana, QazExpo Congress",
        'image_url'   => "assets/images/default-news.svg",
    ],
    // GEÇMİŞ ETKİNLİK (Öğretmen kuralı: Yaklaşanlar bölümünde çıkmamalı, arşivde çıkmalıdır!)
    [
        'title'       => "[DEMO] Avrasya Medya Forumu (Tamamlandı)",
        'slug'        => "demo-avrasya-medya-forumu-gecmis",
        'description' => "[DEMO İÇERİK] Uluslararası gazeteciler ve dijital yayıncılar dezenformasyonla mücadele ve yeni medya etiğini ele aldı.",
        'event_date'  => '2026-11-10', // Geçmiş tarih
        'event_time'  => '11:00:00',
        'location'    => "Astana, Rixos President",
        'image_url'   => "assets/images/default-news.svg",
    ]
];

$insertEvent = $pdo->prepare('
    INSERT INTO `events` (`title`, `slug`, `description`, `event_date`, `event_time`, `location`, `image_url`)
    VALUES (:title, :slug, :description, :event_date, :event_time, :location, :image_url)
');

foreach ($demoEvents as $evt) {
    $insertEvent->execute($evt);
}
echo "  [OK] " . count($demoEvents) . " adet örnek demo etkinlik eklendi (3 yaklaşan, 1 geçmiş)." . PHP_EOL;

echo "=== GEÇİCİ DEMO VERİLERİ YÜKLENDİ ===" . PHP_EOL;
