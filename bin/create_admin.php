<?php
declare(strict_types=1);

/** Yönetici kaydı yalnızca yerel etkileşimli terminalden oluşturulur. */
if (PHP_SAPI !== 'cli' || !stream_isatty(STDIN)) {
    exit("Bu aracı etkileşimli bir terminalde çalıştırınız.\n");
}

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/db.php';

function admin_prompt(string $label): string
{
    fwrite(STDOUT, $label . ': ');
    $line = fgets(STDIN);
    if ($line === false) {
        throw new RuntimeException('Girdi okunamadı.');
    }
    return rtrim($line, "\r\n");
}

try {
    $username = trim(admin_prompt('Kullanıcı adı'));
    $fullname = trim(admin_prompt('Ad ve soyad'));
    $email = trim(admin_prompt('E-posta'));

    exec('stty -g < /dev/tty', $settings, $status);
    if ($status !== 0 || !isset($settings[0])) {
        throw new RuntimeException('Terminal ayarları okunamadı.');
    }
    exec('stty -echo < /dev/tty', $unused, $status);
    if ($status !== 0) {
        throw new RuntimeException('Parola girişi gizlenemedi.');
    }
    try {
        $password = admin_prompt('Parola (en az 12 karakter, en fazla 72 bayt)');
        echo PHP_EOL;
        $confirmation = admin_prompt('Parola tekrar');
    } finally {
        exec('stty ' . escapeshellarg($settings[0]) . ' < /dev/tty');
        echo PHP_EOL;
    }

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/D', $username)
        || $fullname === '' || mb_strlen($fullname) > 100
        || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")
        || !hash_equals($password, $confirmation)) {
        throw new RuntimeException('Bilgileri ve parola tekrarını kontrol ediniz.');
    }

    $pdo = get_db_connection();
    $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, email) VALUES (?, ?, ?, ?)');
    $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullname, $email]);
    echo "Yönetici oluşturuldu. /admin/login.php adresinden giriş yapabilirsiniz.\n";
} catch (PDOException $error) {
    fwrite(STDERR, "Kayıt oluşturulamadı. Kullanıcı adı ve e-postanın benzersiz olduğunu kontrol ediniz.\n");
    exit(1);
} catch (Throwable $error) {
    fwrite(STDERR, "Kayıt oluşturulamadı. Terminal, yapılandırma ve girilen bilgileri kontrol ediniz.\n");
    exit(1);
}
