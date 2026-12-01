<?php
/**
 * Qazaq Gündem - Yönetici Giriş Sayfası (Admin Login)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

// Eğer yönetici zaten oturum açmışsa doğrudan panele yönlendir
if (is_admin_logged_in()) {
    redirect('index.php');
}

$error = null;
$usernameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF Doğrulaması
    $submittedToken = $_POST['csrf_token'] ?? null;
    if (!is_string($submittedToken) || !verify_csrf_token($submittedToken)) {
        $error = 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyiniz.';
    } else {
        $usernameVal = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
        $passwordVal = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        try {
            $pdo = get_db_connection();
            $result = attempt_admin_login($pdo, $usernameVal, $passwordVal);

            if ($result['success']) {
                set_flash('success', 'Hoş geldiniz, Sayın ' . $result['user']['full_name'] . '.');
                redirect('index.php');
            } else {
                $error = $result['error'];
            }
        } catch (Exception $e) {
            $error = 'Giriş yapılırken teknik bir hata oluştu. Lütfen daha sonra tekrar deneyiniz.';
        }
    }
}

$flashMessages = get_flash_messages();
header('Cache-Control: no-store');
$pageTitle = 'Yönetim Paneli Girişi';
require ROOT_PATH . '/templates/admin_header.php';
?>
<main class="container page-content">
    <form method="post" class="admin-form admin-login">
        <h1 class="section-title">Yönetim Paneli Girişi</h1>
        <?php foreach ($flashMessages as $message): ?>
            <p class="admin-notice" role="status"><?= e($message['message']) ?></p>
        <?php endforeach; ?>
        <?php if ($error !== null): ?><p class="admin-errors" role="alert"><?= e($error) ?></p><?php endif; ?>
        <?= csrf_field() ?>
        <label class="admin-field">Kullanıcı adı
            <input name="username" autocomplete="username" maxlength="50" required value="<?= e($usernameVal) ?>">
        </label>
        <label class="admin-field">Parola
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="admin-button">Giriş yap</button>
    </form>
</main>
</body>
</html>
