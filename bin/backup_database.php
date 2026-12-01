<?php
/** Yerel, özel ve tutarlı MySQL yedeği. Parolalar komut satırına veya çıktıya yazılmaz. */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

umask(0077);
$root = dirname(__DIR__);
$dir = $root . '/.backups';
$credentials = null;
$partial = null;
$manifestPartial = null;
$completed = false;
$exitCode = 1;
$process = null;
$pipes = [];

// Yalnızca bu çalıştırmanın oluşturduğu geçici dosyaları temizle.
$cleanup = static function () use (&$credentials, &$partial, &$manifestPartial): bool {
    $ok = true;
    foreach ([$credentials, $partial, $manifestPartial] as $path) {
        if ($path !== null && is_file($path) && !unlink($path)) {
            $ok = false;
        }
    }
    return $ok;
};
// finally normal/işlenmiş hata akışını kapsar; shutdown ek bir korumadır.
register_shutdown_function(static function () use ($cleanup): void { $cleanup(); });

try {
    if (!is_dir($dir) && !mkdir($dir, 0700)) {
        throw new RuntimeException('Özel yedek dizini oluşturulamadı.');
    }
    if (is_link($dir) || !chmod($dir, 0700)) {
        throw new RuntimeException('Yedek dizini izinleri doğrulanamadı.');
    }
    $config = require $root . '/config/config.php';
    $db = $config['db'];
    if ($db['username'] !== 'qazaq_app' || $db['dbname'] !== 'qazaq_gundem_db') {
        throw new RuntimeException('Beklenen uygulama hesabı veya veritabanı bulunamadı.');
    }
    $stem = $dir . '/qazaq_gundem_' . gmdate('Ymd_His') . '_' . bin2hex(random_bytes(3));
    $partial = $stem . '.sql.partial';
    $manifestPartial = $stem . '.manifest.json.partial';
    $credentials = tempnam($dir, '.mysql-');
    if ($credentials === false) {
        $credentials = null;
        throw new RuntimeException('Geçici kimlik bilgisi dosyası oluşturulamadı.');
    }
    if (!chmod($credentials, 0600)) {
        throw new RuntimeException('Geçici dosya izinleri ayarlanamadı.');
    }
    $escape = static fn($value) => '"' . str_replace(
        ["\\", '"', "\n", "\r"], ["\\\\", '\\"', '\\n', '\\r'], (string)$value
    ) . '"';
    $options = "[client]\n";
    foreach (['host'=>'host', 'port'=>'port', 'username'=>'user', 'password'=>'password'] as $key=>$option) {
        $options .= $option . '=' . $escape($db[$key]) . "\n";
    }
    if (file_put_contents($credentials, $options) !== strlen($options)) {
        throw new RuntimeException('Geçici yapılandırma yazılamadı.');
    }
    unset($options, $config);
    $command = [
        '/Applications/MAMP/Library/bin/mysql80/bin/mysqldump',
        '--defaults-extra-file=' . $credentials, '--protocol=TCP',
        '--single-transaction', '--skip-lock-tables', '--no-tablespaces',
        '--set-gtid-purged=OFF', '--column-statistics=0', '--hex-blob',
        '--default-character-set=utf8mb4', '--databases', $db['dbname'],
    ];
    $process = proc_open($command, [0=>['pipe','r'], 1=>['file',$partial,'x'], 2=>['pipe','w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Yedek işlemi başlatılamadı.');
    }
    fclose($pipes[0]); unset($pipes[0]);
    // Ham hata çıktısı kimlik bilgisi içerebilir; kullanıcıya yazdırılmaz.
    stream_get_contents($pipes[2]);
    fclose($pipes[2]); unset($pipes[2]);
    $status = proc_close($process); $process = null;
    if ($status !== 0) {
        throw new RuntimeException('mysqldump başarısız; eksik yedek temizlenecek.');
    }
    if (!chmod($partial, 0600)) {
        throw new RuntimeException('Yedek izinleri ayarlanamadı.');
    }
    $sql = file_get_contents($partial);
    if ($sql === false || !str_contains($sql, '-- Dump completed on')) {
        throw new RuntimeException('Yedek tamamlanma işareti bulunamadı.');
    }
    $tables = ['users', 'categories', 'news', 'events', 'menus'];
    foreach ($tables as $table) {
        if (!str_contains($sql, 'CREATE TABLE `' . $table . '`')) {
            throw new RuntimeException('Yedekte gerekli tablo bulunamadı.');
        }
    }
    require $root . '/includes/db.php';
    $pdo = get_db_connection();
    $pdo->exec('START TRANSACTION READ ONLY');
    $snapshot = [];
    foreach ($tables as $table) {
        $rows = $pdo->query('SELECT * FROM `' . $table . '` ORDER BY id')->fetchAll();
        $snapshot[$table] = ['rows'=>count($rows), 'sha256'=>hash('sha256', json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR))];
    }
    $pdo->rollBack();
    $manifest = ['sql'=>basename($stem . '.sql'), 'sha256'=>hash_file('sha256', $partial), 'tables'=>$snapshot];
    $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (file_put_contents($manifestPartial, $json) !== strlen($json) || !chmod($manifestPartial, 0600)) {
        throw new RuntimeException('Yedek doğrulama kaydı yazılamadı.');
    }
    // Parola dosyası silinmeden tamamlanmış bir yedek yayımlanmaz.
    if (!unlink($credentials)) {
        throw new RuntimeException('Geçici kimlik bilgisi dosyası temizlenemedi.');
    }
    $credentials = null;
    if (!rename($manifestPartial, $stem . '.manifest.json')) {
        throw new RuntimeException('Yedek doğrulama kaydı tamamlanamadı.');
    }
    $manifestPartial = $stem . '.manifest.json';
    if (!rename($partial, $stem . '.sql')) {
        throw new RuntimeException('Yedek tamamlanamadı.');
    }
    $partial = null; $manifestPartial = null;
    $completed = true;
    $exitCode = 0;
    echo json_encode(['backup'=>$stem . '.sql', 'bytes'=>filesize($stem . '.sql'), 'sha256'=>$manifest['sha256'], 'tables'=>array_map(static fn($v)=>$v['rows'], $snapshot), 'directory_mode'=>'0700', 'file_mode'=>'0600'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $error) {
    // Dış istisnaların mesajları sır içerebilir; yalnızca genel durum yazılır.
    fwrite(STDERR, "Yedek başarısız. Tamamlanmamış dosyalar temizleniyor; parolalar gösterilmedi.\n");
} finally {
    if (is_resource($process)) {
        proc_terminate($process);
        foreach ($pipes as $pipe) { if (is_resource($pipe)) { fclose($pipe); } }
        proc_close($process);
    }
    if (!$cleanup()) {
        fwrite(STDERR, "UYARI: .backups içindeki geçici dosyaların temizliği tamamlanamadı.\n");
        $exitCode = 1;
    }
}
exit($exitCode);
