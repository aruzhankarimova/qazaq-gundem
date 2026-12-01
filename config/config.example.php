<?php
/**
 * Qazaq Gündem - Yapılandırma Şablonu (Configuration Template)
 * Bu dosyayı kopyalayarak config.php olarak kaydediniz ve veritabanı bilgilerinizi giriniz.
 */

return [
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 8889,
        'dbname'   => 'qazaq_gundem_db',
        'username' => 'qazaq_app',
        'password' => 'YOUR_SECURE_PASSWORD_HERE',
        'charset'  => 'utf8mb4',
    ],
    'app' => [
        'name'     => 'Qazaq Gündem',
        'slogan'   => "Kazakistan'a Açılan Pencere",
        'timezone' => 'Asia/Almaty',
        'base_url' => 'http://localhost:8000',
    ]
];
