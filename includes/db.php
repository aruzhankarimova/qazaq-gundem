<?php
/**
 * Qazaq Gündem - Veritabanı Bağlantı Modülü (Database Connection)
 * PDO Singleton Deseni ve Güvenli Yapılandırma
 */

declare(strict_types=1);

/**
 * Veritabanı bağlantısını döndürür (Singleton deseni).
 *
 * @return PDO
 * @throws RuntimeException
 */
function get_db_connection(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $configFile = dirname(__DIR__) . '/config/config.php';

    if (!file_exists($configFile)) {
        throw new RuntimeException('Sistem yapılandırma dosyası (config.php) bulunamadı. Lütfen kurulum adımlarını kontrol ediniz.');
    }

    $config = require $configFile;

    if (!isset($config['db']) || !is_array($config['db'])) {
        throw new RuntimeException('Geçersiz veritabanı yapılandırması.');
    }

    $dbConfig = $config['db'];
    $host     = $dbConfig['host'] ?? '127.0.0.1';
    $port     = (int)($dbConfig['port'] ?? 8889);
    $dbname   = $dbConfig['dbname'] ?? 'qazaq_gundem_db';
    $username = $dbConfig['username'] ?? 'qazaq_app';
    $password = $dbConfig['password'] ?? '';
    $charset  = $dbConfig['charset'] ?? 'utf8mb4';

    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE utf8mb4_unicode_ci",
    ];

    try {
        $pdo = new PDO($dsn, $username, $password, $options);
        
        // Kazakistan saati (UTC+5) ile MySQL oturum zamanını eşitle
        $pdo->exec("SET time_zone = '+05:00'");
        
        return $pdo;
    } catch (PDOException $e) {
        // Güvenlik: Veritabanı şifresini veya hassas DSN bilgilerini dışarıya sızdırma!
        error_log('[DB Connection Error] ' . $e->getMessage());
        throw new RuntimeException('Veritabanı sunucusuna bağlanırken teknik bir hata oluştu. Lütfen sistem yöneticisi ile iletişime geçiniz.');
    }
}
