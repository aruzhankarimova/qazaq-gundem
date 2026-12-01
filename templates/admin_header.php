<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Qazaq Gündem</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<header class="admin-header">
    <div class="container admin-header-row">
        <a class="brand-name" href="index.php">Qazaq <em>Gündem</em></a>
        <a href="../index.php" <?= isset($admin) ? 'target="_blank" rel="noopener"' : '' ?>>Ziyaretçi arayüzü</a>
        <?php if (isset($admin)): ?>
            <form method="post" action="logout.php">
                <?= csrf_field() ?>
                <button class="admin-button" type="submit">Çıkış yap</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if (isset($admin)): ?>
        <nav class="container admin-nav" aria-label="İçerik yönetimi">
            <?php foreach ($sections as $key => [$label]): ?>
                <a href="index.php?section=<?= e($key) ?>" <?= $key === $section ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</header>
