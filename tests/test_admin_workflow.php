<?php
/** Yalnızca izole MySQL ve ayrı HTTP sunucusunda çalıştırılır. */
declare(strict_types=1);

$port = filter_var(getenv('QAZAQ_TEST_PORT'), FILTER_VALIDATE_INT);
if (!$port || $port === 8000 || getenv('QAZAQ_TEST_ISOLATED') !== 'yes') {
    exit("İzole test sunucusu gerekli.\n");
}
require dirname(__DIR__) . '/includes/db.php';
$pdo = get_db_connection();
$sandbox = $pdo->query("SELECT @@skip_networking AND CURRENT_USER() = 'qa_app@localhost'")->fetchColumn();
if (!$sandbox || $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() != 0) {
    exit("Boş ve izole test veritabanı gerekli.\n");
}

$browser = curl_init();
curl_setopt($browser, CURLOPT_COOKIEFILE, '');
$visitor = curl_init();
$count = 0;
function check(bool $ok, string $message): void
{
    global $count;
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo 'PASS ' . ++$count . ' ' . $message . PHP_EOL;
}
function request(string $path, ?array $data = null, bool $admin = true): array
{
    global $browser, $visitor, $port;
    $handle = $admin ? $browser : $visitor;
    curl_setopt_array($handle, [
        CURLOPT_URL => "http://127.0.0.1:$port/$path",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_POST => $data !== null,
    ]);
    if ($data !== null) {
        curl_setopt($handle, CURLOPT_POSTFIELDS, $data);
    } else {
        curl_setopt($handle, CURLOPT_HTTPGET, true);
    }
    $body = curl_exec($handle);
    return [(int)curl_getinfo($handle, CURLINFO_RESPONSE_CODE), (string)$body];
}
function token(string $html): string
{
    if (!preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $match)) {
        throw new RuntimeException('CSRF alanı bulunamadı.');
    }
    return $match[1];
}

$password = bin2hex(random_bytes(16));
$pdo->prepare('INSERT INTO users (username,password_hash,full_name,email) VALUES (?,?,?,?)')
    ->execute(['qa_editor', password_hash($password, PASSWORD_DEFAULT), 'Test Editörü', 'qa@example.invalid']);
check(request('admin/index.php')[0] === 302, 'Ziyaretçi yönetim paneline giremez');
$login = token(request('admin/login.php')[1]);
check(request('admin/login.php', ['csrf_token'=>$login, 'username'=>'qa_editor', 'password'=>$password])[0] === 302, 'Yönetici girişi');
$csrf = token(request('admin/index.php')[1]);
check($login !== $csrf, 'Girişte CSRF yenilendi');
check(request('admin/index.php?action=new', ['title'=>'QA'])[0] === 403, 'CSRF eksikse kayıt engellendi');

$publishDate = new DateTimeImmutable('now', new DateTimeZone('Etc/GMT-5'));
$news = [
    'csrf_token'=>$csrf, 'title'=>'[DEMO] QA Haber', 'summary'=>'Deneme özeti',
    'content'=>'Deneme haber içeriği', 'category_id'=>'1', 'source_name'=>'Örnek içerik',
    'source_url'=>'', 'published_at'=>$publishDate->format('Y-m-d\TH:i'),
    'is_featured'=>'1', 'image_rights'=>'1',
];
check(request('admin/index.php?action=new', $news)[0] === 422, 'Görsel zorunlu');
$fixture = tmpfile();
$filename = stream_get_meta_data($fixture)['uri'];
$image = imagecreatetruecolor(32, 20);
imagepng($image, $filename);
$fake = ['image'=>new CURLFile(__FILE__, 'image/png', 'test.png')];
check(request('admin/index.php?action=new', $news + $fake)[0] === 422, 'Geçersiz görsel reddedildi');
check(request('admin/index.php?action=new', $news + ['image'=>new CURLFile($filename, 'image/png', 'test.png')])[0] === 302, 'HTTP multipart PNG yükleme ve haber ekleme');
fclose($fixture);
$row = $pdo->query("SELECT id,slug,image_url FROM news WHERE title='[DEMO] QA Haber'")->fetch();
$id = $row['id'];
$article = 'haber.php?slug=' . $row['slug'];
check(str_contains(request('index.php', null, false)[1], '[DEMO] QA Haber'), 'Haber ziyaretçi ana sayfasında');
check(str_contains(request($article, null, false)[1], $row['image_url'])
    && str_starts_with(request($row['image_url'], null, false)[1], "\x89PNG"), 'Fiziksel görsel ve haber detayı');
$news['title'] = '[DEMO] QA Haber düzenlendi';
$news['is_featured'] = '0';
check(request("admin/index.php?action=edit&id=$id", $news)[0] === 302, 'Görseli koruyarak haberi düzenle');
$pdo->exec("UPDATE news SET is_featured=0 WHERE id <> " . (int)$id);
$home = request('index.php', null, false)[1];
check(str_contains($home, 'Şu anda öne çıkan haber bulunmuyor.') && str_contains($home, $news['title']), 'Boş öne çıkanlar ve bağımsız son haberler');

$menu = ['csrf_token'=>$csrf, 'title'=>'QA Duyurular', 'url'=>'etkinlikler.php', 'display_order'=>'0', 'is_active'=>'1'];
$menuPath = 'admin/index.php?section=menus';
check(request($menuPath . '&action=new', $menu)[0] === 302, 'Menü ekle');
$menuId = $pdo->query("SELECT id FROM menus WHERE title='QA Duyurular'")->fetchColumn();
$site = request('index.php', null, false)[1];
check(strpos($site, 'QA Duyurular') < strpos($site, 'GÜNDEM') || preg_match('/QA Duyurular.*?Ana Sayfa/s', $site) === 1, 'Yeni menü ilk sırada');
$menu['display_order'] = '90';
check(request("$menuPath&action=edit&id=$menuId", $menu)[0] === 302, 'Menü sırasını düzenle');
$site = request('index.php', null, false)[1];
check(preg_match('/Ana Sayfa.*?QA Duyurular/s', substr($site, strpos($site, 'id="mainNav"'))) === 1, 'Menü sırası ziyaretçiye yansıdı');

$eventPath = 'admin/index.php?section=events';
$event = ['csrf_token'=>$csrf, 'title'=>'[DEMO] QA Etkinlik', 'description'=>'Deneme etkinliği',
    'event_date'=>$publishDate->modify('+1 day')->format('Y-m-d'), 'event_time'=>'12:00', 'location'=>'Deneme salonu'];
check(request($eventPath . '&action=new', $event)[0] === 302, 'Yaklaşan etkinlik ekle');
$eventId = $pdo->query("SELECT id FROM events WHERE title='[DEMO] QA Etkinlik'")->fetchColumn();
check(str_contains(request('index.php', null, false)[1], $event['title']), 'Yaklaşan etkinlik ziyaretçi ana sayfasında');
$event['event_date'] = $publishDate->modify('-1 day')->format('Y-m-d');
check(request("$eventPath&action=edit&id=$eventId", $event)[0] === 302, 'Etkinliği düzenle');
check(!str_contains(request('index.php', null, false)[1], $event['title'])
    && str_contains(request('etkinlikler.php', null, false)[1], $event['title']), 'Geçen etkinlik arşive geçti');

foreach (['news'=>$id, 'menus'=>$menuId, 'events'=>$eventId] as $table=>$recordId) {
    $path = "admin/index.php?section=$table&action=confirm&id=$recordId";
    check(str_contains(request($path)[1], 'Silme onayı')
        && request($path, ['csrf_token'=>$csrf])[0] === 405, "$table onaysız silinemez");
    check(request($path, ['csrf_token'=>$csrf, 'confirm'=>'yes'])[0] === 302
        && request($path)[0] === 404, "$table onaylı silme");
}
check(request($article, null, false)[0] === 404, 'Silinen haber ziyaretçiye sunulmuyor');
check(request('admin/logout.php', ['csrf_token'=>$csrf])[0] === 302
    && request('admin/index.php')[0] === 302, 'Çıkış ve oturum koruması');
echo "$count kontrol başarılı.\n";
