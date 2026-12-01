<?php
/** Yeni seçkinin salt okunur HTTP doğrulaması. */
declare(strict_types=1);

$base = 'http://127.0.0.1:' . (int)(getenv('QAZAQ_TEST_PORT') ?: 8000);
$root = dirname(__DIR__);
require $root . '/includes/media.php';
$manifest = editorial_sources();
$checks = 0;
function editorial_check(bool $valid, string $message): void
{
    global $checks;
    if (!$valid) {
        fwrite(STDERR, "Başarısız: $message\n");
        exit(1);
    }
    $checks++;
}
function editorial_get(string $url): array
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    return [$status, (string)$body];
}
$seenImages = [];
foreach (['gundem', 'ekonomi', 'kultur-sanat', 'bilim-teknoloji', 'egitim', 'spor', 'turizm'] as $category) {
    [$status, $body] = editorial_get("$base/kategori.php?slug=$category");
    editorial_check($status === 200, $category);
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="UTF-8">' . $body);
    $query = new DOMXPath($doc);
    $verified = 0;
    foreach ($query->query('//main//article[contains(@class,"news-card")]') as $article) {
        $image = $query->evaluate('string(.//img/@src)', $article);
        if (!isset($manifest['photos'][$image])) {
            continue;
        }
        editorial_check(!isset($seenImages[$image]), "Benzersiz görsel $image");
        $seenImages[$image] = true;
        $verified++;
        [$imageStatus, $bytes] = editorial_get("$base/$image");
        editorial_check($imageStatus === 200 && str_starts_with($bytes, "\xff\xd8\xff"), "JPEG $image");
        $url = $query->evaluate('string(.//h2/a/@href)', $article);
        [$detailStatus, $detail] = editorial_get("$base/$url");
        editorial_check($detailStatus === 200 && str_contains($detail, 'https://qazinform.com/news/')
            && str_contains($detail, 'Temsili görsel') && str_contains($detail, 'Kasım 2026')
            && str_contains($detail, $manifest['photos'][$image]['license'])
            && str_contains($detail, htmlspecialchars($manifest['photos'][$image]['source'], ENT_QUOTES)), "Haber ve fotoğraf kaynakları $url");
    }
    editorial_check($verified === 2, "İki kaynaklı haber: $category");
}
foreach ($manifest['events'] as $slug => $source) {
    [$status, $body] = editorial_get("$base/etkinlik.php?slug=$slug");
    editorial_check($status === 200 && str_contains($body, 'Aralık 2026')
        && str_contains($body, htmlspecialchars($source, ENT_QUOTES))
        && str_contains($body, 'Kazakistan Saati'), "Etkinlik kaynağı ve saati $slug");
}
[$status, $home] = editorial_get("$base/");
editorial_check($status === 200 && str_contains($home, 'Öne Çıkan Haberler'), 'Ana sayfa');
echo "$checks editoryal HTTP kontrolü başarılı (14 haber, 14 JPEG, 4 etkinlik).\n";
