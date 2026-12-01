<?php
/**
 * Qazaq Gündem - Haber Detay Sayfası (News Article Detail)
 * Öğretmen Kriteri: Ziyaretçi bir haber başlığına tıkladığında haberin tam metnini,
 * görselini, kategorisini ve yayın tarihini görebilmelidir.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pdo = get_db_connection();

$slug = trim((string)($_GET['slug'] ?? ''));
$id   = (int)($_GET['id'] ?? 0);

if ($slug === '' && $id <= 0) {
    redirect('index.php');
}

// 1. Haberi Getir
$sql = '
    SELECT n.id, n.title, n.slug, n.summary, n.content, n.image_url,
           n.source_name, n.source_url, n.published_at,
           c.id AS category_id, c.name AS category_name, c.slug AS category_slug
    FROM `news` n
    JOIN `categories` c ON n.category_id = c.id
    WHERE ' . ($slug !== '' ? 'n.slug = :slug' : 'n.id = :id') . '
    LIMIT 1
';

$stmt = $pdo->prepare($sql);
if ($slug !== '') {
    $stmt->execute([':slug' => $slug]);
} else {
    $stmt->execute([':id' => $id]);
}
$news = $stmt->fetch();

if (!$news) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

$pageTitle = $news['title'];
$pageDescription = $news['summary'];

// 2. İlgili Haberleri Getir (Aynı kategoriden 3 haber)
$relatedStmt = $pdo->prepare('
    SELECT n.id, n.title, n.slug, n.image_url, n.published_at, n.source_name,
           c.name AS category_name
    FROM `news` n
    JOIN `categories` c ON n.category_id = c.id
    WHERE n.category_id = :cat_id AND n.id != :cur_id
    ORDER BY n.published_at DESC
    LIMIT 3
');
$relatedStmt->execute([
    ':cat_id' => $news['category_id'],
    ':cur_id' => $news['id']
]);
$relatedNews = $relatedStmt->fetchAll();

require_once dirname(__DIR__) . '/templates/header.php';
?>

<main class="container page-content" id="main-content">
    <!-- Ekmek Kırıntısı (Breadcrumbs) -->
    <nav class="breadcrumb" aria-label="Sayfa yolu">
        <a href="index.php">Ana Sayfa</a>
        <span>&rsaquo;</span>
        <a href="kategori.php?slug=<?= e($news['category_slug']) ?>">
            <?= e($news['category_name']) ?>
        </a>
        <span>&rsaquo;</span>
        <span style="color: var(--color-navy); font-weight: 600;">Haber Detayı</span>
    </nav>

    <div class="layout-grid detail-layout">
        <!-- Sol: Makale İçeriği -->
        <article class="article-container">
            <header class="article-header">
                <span class="badge badge-gold" style="font-size: 12px; margin-bottom: 14px;">
                    <?= e($news['category_name']) ?>
                </span>
                <h1 class="article-title"><?= e($news['title']) ?></h1>

                <div class="article-meta">
                    <span class="meta-item">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        Yayın Tarihi: <strong><?= format_date_tr($news['published_at'], 'd F Y, H:i') ?></strong>
                    </span>
                    <span class="meta-item">
                        Kaynak: <strong><?= e($news['source_name']) ?></strong>
                    </span>
                </div>
            </header>

            <!-- Kısa Özet / Spot -->
            <p class="article-lead">
                <?= e($news['summary']) ?>
            </p>

            <!-- Ana Görsel (Öğretmen kriteri) -->
            <figure style="margin-bottom: 28px;">
                <img src="<?= e(editorial_image($news['image_url'])) ?>"
                     alt="<?= e(editorial_photo($news['image_url'])['caption'] ?? (is_uploaded_news_image($news['image_url']) ? 'Haber görseli' : 'Temsili görsel')) ?>"
                     class="article-featured-img"
                     onerror="this.onerror=null;this.src='assets/images/default-news.svg'">
                <?php $photo = editorial_photo($news['image_url']); ?>
                <?php if ($photo): ?>
                    <figcaption>
                        Temsili görsel · <?= e($photo['caption']) ?>
                        <a href="<?= safe_url($photo['source'], false) ?>" rel="noopener noreferrer"><?= e($photo['author']) ?></a> ·
                        <?php if ($photo['license_url']): ?>
                            <a href="<?= safe_url($photo['license_url'], false) ?>" rel="noopener noreferrer"><?= e($photo['license']) ?></a>
                        <?php else: ?>
                            <?= e($photo['license']) ?>
                        <?php endif; ?>
                    </figcaption>
                <?php elseif (!is_uploaded_news_image($news['image_url'])): ?>
                    <figcaption>Temsili görsel · Qazaq Gündem için hazırlanan özgün çizim.</figcaption>
                <?php endif; ?>
            </figure>

            <!-- Tam Metin İçeriği (Öğretmen kriteri) -->
            <div class="article-body">
                <?php
                    // Paragraflara bölerek şık tipografi ile göster
                    $paragraphs = explode("\n", (string)$news['content']);
                    foreach ($paragraphs as $para) {
                        $trimmed = trim($para);
                        if ($trimmed !== '') {
                            echo '<p>' . e($trimmed) . '</p>';
                        }
                    }
                ?>
            </div>

            <!-- Kaynak Bilgilendirme Kutusu -->
            <div class="article-source-box">
                <strong>Haber Kaynağı:</strong> <?= e($news['source_name']) ?>
                <?php if (!str_starts_with($news['title'], '[DEMO]') && !empty($news['source_url']) && safe_url($news['source_url'], false) !== '#'): ?>
                    &bull; <a href="<?= safe_url($news['source_url'], false) ?>" target="_blank" rel="noopener noreferrer">
                        Orijinal Kaynağı Görüntüle
                    </a>
                <?php endif; ?>
            </div>
        </article>

        <!-- Sağ: İlgili Haberler ve Yan Bilgi -->
        <aside class="sidebar-column">
            <div class="events-sidebar">
                <h3 class="sidebar-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="8" y1="6" x2="21" y2="6"></line>
                        <line x1="8" y1="12" x2="21" y2="12"></line>
                        <line x1="8" y1="18" x2="21" y2="18"></line>
                        <line x1="3" y1="6" x2="3.01" y2="6"></line>
                        <line x1="3" y1="12" x2="3.01" y2="12"></line>
                        <line x1="3" y1="18" x2="3.01" y2="18"></line>
                    </svg>
                    İlgili Haberler
                </h3>

                <?php if (empty($relatedNews)): ?>
                    <p style="font-size: 13px; color: var(--color-text-muted);">Bu kategoride henüz başka bir haber bulunmamaktadır.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <?php foreach ($relatedNews as $rel): ?>
                            <article style="border-bottom: 1px solid var(--color-border); padding-bottom: 12px;">
                                <h4 style="font-size: 14px; font-weight: 700; line-height: 1.35; margin-bottom: 6px;">
                                    <a href="haber.php?slug=<?= e($rel['slug']) ?>" style="color: var(--color-navy);">
                                        <?= e($rel['title']) ?>
                                    </a>
                                </h4>
                                <div style="font-size: 11px; color: var(--color-text-muted);">
                                    <?= format_date_tr($rel['published_at'], 'd F Y') ?> &bull; <?= e($rel['source_name']) ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/templates/footer.php'; ?>
