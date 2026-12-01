<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/admin_content.php';
require_admin_login();
header('Cache-Control: no-store');

$pdo = get_db_connection();
$sections = content_sections();
$section = $_GET['section'] ?? 'news';
$action = $_GET['action'] ?? 'list';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_string($section) || !isset($sections[$section]) || !in_array($action, ['list', 'new', 'edit', 'confirm'], true)) {
    http_response_code(404);
    exit('Sayfa bulunamadı.');
}
[$heading, $fields, $order] = $sections[$section];
$listUrl = 'index.php?section=' . $section;
$record = [];
if (in_array($action, ['edit', 'confirm'], true)) {
    $stmt = $pdo->prepare("SELECT * FROM `$section` WHERE id = ?");
    $stmt->execute([$id ?: 0]);
    $record = $stmt->fetch();
    if (!$record) {
        http_response_code(404);
        exit('Kayıt bulunamadı.');
    }
}
$categories = $section === 'news'
    ? $pdo->query('SELECT id, name FROM categories ORDER BY display_order, id')->fetchAll(PDO::FETCH_KEY_PAIR)
    : [];
$values = $record ?: ['is_active' => 1, 'display_order' => 10, 'published_at' => date('Y-m-d H:i:00')];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !verify_csrf_token($token)) {
        http_response_code(403);
        exit('Güvenlik doğrulaması başarısız oldu. Sayfayı yenileyiniz.');
    }
    if ($action === 'confirm' && ($_POST['confirm'] ?? '') === 'yes') {
        $stmt = $pdo->prepare("DELETE FROM `$section` WHERE id = ?");
        $stmt->execute([$id]);
        set_flash('success', 'Kayıt silindi.');
        redirect($listUrl);
    }
    if (!in_array($action, ['new', 'edit'], true)) {
        http_response_code(405);
        exit('Bu işlem desteklenmiyor.');
    }

    $values = content_values($fields, $categories, $_POST, $errors);
    $newImage = null;
    if ($section === 'news') {
        $file = $_FILES['image'] ?? [];
        if (isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            if (($_POST['image_rights'] ?? '') !== '1') {
                $errors['image'] = 'Görselin kullanım hakkını doğrulayınız.';
            } elseif (!$errors) {
                $newImage = upload_image($file, PUBLIC_PATH . '/uploads/news', $errors);
            }
        } elseif (!$record) {
            $errors['image'] = 'Bir haber görseli yükleyiniz.';
        }
    }
    if (!$errors) {
        $data = $values;
        try {
            if ($section !== 'menus' && !$record) {
                $data['slug'] = generate_unique_slug($pdo, $section, $data['title']);
            }
            if ($newImage !== null) {
                $data['image_url'] = 'uploads/news/' . $newImage;
            }
            $columns = array_keys($data);
            if ($record) {
                $assignments = implode(', ', array_map(static fn($column) => "`$column` = ?", $columns));
                $stmt = $pdo->prepare("UPDATE `$section` SET $assignments WHERE id = ?");
                $stmt->execute([...array_values($data), $id]);
            } else {
                $columnList = '`' . implode('`, `', $columns) . '`';
                $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                $stmt = $pdo->prepare("INSERT INTO `$section` ($columnList) VALUES ($placeholders)");
                $stmt->execute(array_values($data));
            }
            set_flash('success', 'Kayıt kaydedildi.');
            redirect($listUrl);
        } catch (PDOException $error) {
            if ($newImage !== null) {
                unlink(PUBLIC_PATH . '/uploads/news/' . $newImage);
            }
            $errors['save'] = 'Kayıt kaydedilemedi. Lütfen tekrar deneyiniz.';
        }
    }
    http_response_code(422);
}

$admin = get_logged_in_admin();
$pageTitle = $heading;
require ROOT_PATH . '/templates/admin_header.php';
?>
<main class="container page-content admin-main">
    <div class="admin-heading">
        <h1 class="section-title"><?= e($heading) ?></h1>
        <?php if ($action === 'list'): ?><a class="admin-button" href="<?= e($listUrl) ?>&amp;action=new">Yeni kayıt</a><?php endif; ?>
    </div>
    <?php foreach (get_flash_messages() as $message): ?>
        <p class="admin-notice" role="status"><?= e($message['message']) ?></p>
    <?php endforeach; ?>
    <?php if ($action === 'list'): ?>
        <ul class="admin-records">
            <?php foreach ($pdo->query("SELECT * FROM `$section` ORDER BY $order") as $row): ?>
                <li>
                    <div>
                        <strong><?= e($row['title']) ?></strong>
                        <p><?php if ($section === 'news'): ?>
                            <?= e($categories[$row['category_id']] ?? '') ?> · <?= e(format_date_tr($row['published_at'])) ?><?= $row['is_featured'] ? ' · Öne çıkan' : '' ?>
                        <?php elseif ($section === 'menus'): ?>
                            <?= e($row['url']) ?> · Sıra <?= (int)$row['display_order'] ?> · <?= $row['is_active'] ? 'Etkin' : 'Gizli' ?>
                        <?php else: ?>
                            <?= e(format_date_tr($row['event_date'], 'd F Y')) ?> · <?= e(substr($row['event_time'], 0, 5)) ?> · <?= e($row['location']) ?>
                        <?php endif; ?></p>
                    </div>
                    <div class="admin-actions">
                        <a href="<?= e($listUrl) ?>&amp;action=edit&amp;id=<?= (int)$row['id'] ?>">Düzenle</a>
                        <a class="admin-danger" href="<?= e($listUrl) ?>&amp;action=confirm&amp;id=<?= (int)$row['id'] ?>">Sil</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php elseif ($action === 'confirm'): ?>
        <form method="post" class="admin-form">
            <?= csrf_field() ?>
            <h2>Silme onayı</h2>
            <p>“<?= e($record['title']) ?>” silinsin mi? Bu işlem geri alınamaz.</p>
            <div class="admin-actions">
                <button class="admin-button danger" name="confirm" value="yes">Silme işlemini onayla</button>
                <a href="<?= e($listUrl) ?>">Vazgeç</a>
            </div>
        </form>
    <?php else: ?>
        <form method="post" enctype="multipart/form-data" class="admin-form">
            <?= csrf_field() ?>
            <h2><?= $record ? 'Kaydı düzenle' : 'Yeni kayıt' ?></h2>
            <?php if ($errors): ?><ul class="admin-errors" role="alert">
                <?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
            </ul><?php endif; ?>
            <?php foreach ($fields as $name => [$label, $type, $limit]): ?>
                <?php
                    $value = (string)($values[$name] ?? '');
                    if ($type === 'datetime-local') {
                        $value = str_replace(' ', 'T', substr($value, 0, 16));
                    }
                ?>
                <label class="<?= $type === 'checkbox' ? 'admin-check' : 'admin-field' ?>">
                    <?php if ($type === 'checkbox'): ?>
                        <input type="checkbox" name="<?= e($name) ?>" value="1" <?= $value === '1' ? 'checked' : '' ?>>
                        <?= e($label) ?>
                    <?php else: ?>
                        <?= e($label) ?>
                        <?php if ($type === 'textarea'): ?>
                            <textarea name="<?= e($name) ?>" rows="<?= $name === 'summary' ? 3 : 8 ?>" maxlength="<?= $limit ?>" required><?= e($value) ?></textarea>
                        <?php elseif ($type === 'category'): ?>
                            <select name="<?= e($name) ?>" required>
                                <option value="">Seçiniz</option>
                                <?php foreach ($categories as $key => $text): ?>
                                    <option value="<?= (int)$key ?>" <?= (string)$key === $value ? 'selected' : '' ?>><?= e($text) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="<?= e($type === 'link' ? 'text' : $type) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>"
                                <?= $limit ? 'maxlength="' . $limit . '"' : '' ?> <?= $type === 'number' ? 'min="0" max="9999"' : '' ?> <?= $name !== 'source_url' ? 'required' : '' ?>>
                        <?php endif; ?>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
            <?php if ($section === 'news'): ?>
                <label class="admin-field">
                    Görsel (JPG, PNG veya WebP, en fazla 3 MB)<?= $record ? ' · Boş bırakılırsa mevcut görsel korunur.' : '' ?>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" <?= $record ? '' : 'required' ?>>
                </label>
                <label class="admin-check"><input type="checkbox" name="image_rights" value="1"> Bu görseli kullanma hakkım var.</label>
            <?php endif; ?>
            <div class="admin-actions">
                <button class="admin-button">Kaydet</button>
                <a href="<?= e($listUrl) ?>">Vazgeç</a>
            </div>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
