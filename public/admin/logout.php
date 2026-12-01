<?php
/**
 * Qazaq Gündem - Güvenli Çıkış İşleyicisi (Admin Logout)
 * Yalnızca POST ve Geçerli CSRF ile Oturumu Kapatır
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

// Yalnızca POST isteklerine izin ver (GET ile çıkış CSRF saldırılarına açıktır)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Yalnızca POST istekleri kabul edilir.";
    exit;
}

// CSRF Belirteci Doğrulaması
$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || !verify_csrf_token($token)) {
    http_response_code(403);
    echo "Güvenlik doğrulaması (CSRF) başarısız oldu.";
    exit;
}

// Oturumu güvenli bir biçimde sonlandır
admin_logout();

set_flash('success', 'Oturumunuz başarıyla kapatıldı.');
redirect('login.php');
