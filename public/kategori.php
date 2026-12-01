<?php
/**
 * Qazaq Gündem - Kategori Haberleri Sayfası (Category Page)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pdo = get_db_connection();

$slug = trim((string)($_GET['slug'] ?? ''));

if ($slug === '') {
    redirect('index.php');
}

// 1. Kategoriyi Getir
$catStmt = $pdo->prepare('SELECT id, name, slug FROM `categories` WHERE `slug` = :slug LIMIT 1');
$catStmt->execute([':slug' => $slug]);
$category = $catStmt->fetch();

if (!$category) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

$pageTitle = $category['name'] . " Haberleri";
$pageDescription = "Kazakistan {$category['name']} kategorisindeki en son haberler, gelişmeler ve analizler.";

// 2. Kategoriye Ait Haberleri Getir (Yeniden Eskiye)
$newsStmt = $pdo->prepare('
    SELECT n.id, n.title, n.slug, n.summary, n.image_url, n.published_at, n.source_name
    FROM `news` n
    WHERE n.category_id = :cat_id
    ORDER BY n.published_at DESC, n.id DESC
');
$newsStmt->execute([':cat_id' => $category['id']]);
$categoryNews = $newsStmt->fetchAll();

require_once dirname(__DIR__) . '/templates/header.php';
?>

<main class="container page-content" id="main-content">
    <!-- Ekmek Kırıntısı (Breadcrumb) -->
    <nav class="breadcrumb" aria-label="Sayfa yolu">
        <a href="index.php">Ana Sayfa</a>
        <span>&rsaquo;</span>
        <span>Kategoriler</span>
        <span>&rsaquo;</span>
        <span style="color: var(--color-navy); font-weight: 600;"><?= e($category['name']) ?></span>
    </nav>

    <div class="section-heading" style="margin-top: 8px;">
        <h1 class="section-title"><?= e($category['name']) ?> Haberleri</h1>
    </div>

    <?php if (empty($categoryNews)): ?>
        <div class="empty-state">
            <div class="empty-icon">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <h2 class="empty-title">Bu Kategoride Henüz Haber Bulunmuyor</h2>
            <p class="empty-desc">"<?= e($category['name']) ?>" kategorisinde henüz yayınlanmış bir haber içeriği bulunmamaktadır. Editörlerimiz içerik hazırlığına devam etmektedir.</p>
            <a href="index.php" style="display: inline-block; background: var(--color-primary); color: #fff; padding: 10px 20px; border-radius: 6px; font-weight: 600;">Ana Sayfaya Dön</a>
        </div>
    <?php else: ?>
        <div class="news-grid category-grid">
            <?php foreach ($categoryNews as $item): ?>
                <article class="news-card">
                    <div class="news-card-img-wrap">
                                    <?php if (!is_uploaded_news_image($item['image_url'])): ?><span class="media-caption">Temsili görsel</span><?php endif; ?>
                        <img src="<?= e(editorial_image($item['image_url'])) ?>"
                             alt="<?= is_uploaded_news_image($item['image_url']) ? 'Haber görseli' : 'Temsili görsel' ?>"
                             loading="lazy"
                             onerror="this.onerror=null;this.src='assets/images/default-news.svg'">
                    </div>
                    <div class="news-card-body">
                        <span class="badge" style="align-self: flex-start;">
                            <?= e($category['name']) ?>
                        </span>
                        <h2 class="news-card-title">
                            <a href="haber.php?slug=<?= e($item['slug']) ?>">
                                <?= e($item['title']) ?>
                            </a>
                        </h2>
                        <p class="news-card-summary">
                            <?= e($item['summary']) ?>
                        </p>
                        <div class="news-card-footer">
                            <span><?= format_date_tr($item['published_at'], 'd F Y, H:i') ?></span>
                            <span class="source-tag"><?= e($item['source_name']) ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once dirname(__DIR__) . '/templates/footer.php'; ?>
