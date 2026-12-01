<?php
/**
 * Qazaq Gündem - Etkinlik Detay Sayfası (Event Detail Page)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$pdo = get_db_connection();

$slug = trim((string)($_GET['slug'] ?? ''));
$id   = (int)($_GET['id'] ?? 0);

if ($slug === '' && $id <= 0) {
    redirect('etkinlikler.php');
}

$sql = 'SELECT id, title, slug, description, event_date, event_time, location, image_url, created_at FROM `events` WHERE ' . ($slug !== '' ? 'slug = :slug' : 'id = :id') . ' LIMIT 1';
$stmt = $pdo->prepare($sql);
if ($slug !== '') {
    $stmt->execute([':slug' => $slug]);
} else {
    $stmt->execute([':id' => $id]);
}
$event = $stmt->fetch();

if (!$event) {
    http_response_code(404);
    require_once __DIR__ . '/404.php';
    exit;
}

$pageTitle = $event['title'];
$pageDescription = mb_substr(strip_tags((string)$event['description']), 0, 160, 'UTF-8');
$badge = format_event_badge($event['event_date']);

require_once dirname(__DIR__) . '/templates/header.php';
?>

<main class="container page-content" id="main-content">
    <!-- Ekmek Kırıntısı (Breadcrumbs) -->
    <nav class="breadcrumb" aria-label="Sayfa yolu">
        <a href="index.php">Ana Sayfa</a>
        <span>&rsaquo;</span>
        <a href="etkinlikler.php">Etkinlikler</a>
        <span>&rsaquo;</span>
        <span style="color: var(--color-navy); font-weight: 600;">Etkinlik Detayı</span>
    </nav>

    <div class="layout-grid detail-layout">
        <article class="article-container">
            <header class="article-header">
                <div class="event-heading">
                    <div class="event-date-badge">
                        <span class="event-day" style="font-size: 26px;"><?= e($badge['day']) ?></span>
                        <span class="event-month" style="font-size: 11px;"><?= e($badge['month']) ?></span>
                    </div>
                    <div>
                        <span class="badge badge-gold">Kazakistan Etkinliği</span>
                        <h1 class="article-title">
                            <?= e($event['title']) ?>
                        </h1>
                    </div>
                </div>

                <div class="article-meta" style="flex-wrap: wrap; gap: 16px;">
                    <span class="meta-item">
                        📅 Tarih: <strong><?= format_date_tr($event['event_date'], 'd F Y, l') ?></strong>
                    </span>
                    <span class="meta-item">
                        🕒 Saat: <strong><?= substr($event['event_time'], 0, 5) ?></strong> (Kazakistan Saati)
                    </span>
                    <span class="meta-item">
                        📍 Yer: <strong><?= e($event['location']) ?></strong>
                    </span>
                </div>
            </header>

            <?php if (!empty($event['image_url'])): ?>
            <figure class="event-figure">
                <img src="<?= e(editorial_image($event['image_url'])) ?>"
                     alt="Temsili görsel; gerçek kişi, yer veya etkinlik fotoğrafı değildir"
                     class="article-featured-img"
                     onerror="this.onerror=null;this.src='assets/images/default-news.svg'">
                <figcaption>Temsili görsel · Özgün çizim; etkinlik fotoğrafı değildir.</figcaption>
            </figure>
            <?php endif; ?>

            <div class="article-body">
                <h3 style="font-size: 18px; color: var(--color-navy); margin-bottom: 12px; font-weight: 700;">Etkinlik Hakkında</h3>
                <?php
                    $paragraphs = explode("\n", (string)$event['description']);
                    foreach ($paragraphs as $para) {
                        $trimmed = trim($para);
                        if ($trimmed !== '') {
                            echo '<p>' . e($trimmed) . '</p>';
                        }
                    }
                ?>
            </div>

            <?php $eventSource = editorial_sources()['events'][$event['slug']] ?? null; ?>
            <?php if ($eventSource): ?>
                <p class="article-source-box">
                    <a href="<?= safe_url($eventSource, false) ?>" target="_blank" rel="noopener noreferrer">Etkinliğin özgün duyurusu</a>
                </p>
            <?php endif; ?>

            <div class="article-actions">
                <a href="etkinlikler.php" style="color: var(--color-primary); font-weight: 700; font-size: 14px;">
                    Tüm Etkinlikler Listesine Dön
                </a>
                <a href="index.php" style="color: var(--color-navy); font-weight: 600; font-size: 14px;">
                    Ana Sayfa
                </a>
            </div>
        </article>

        <!-- Sağ: Etkinlik Özeti Kartı -->
        <aside class="sidebar-column">
            <div class="events-sidebar" >
                <h3 class="sidebar-title">Etkinlik Özeti</h3>
                <div style="font-size: 14px; line-height: 1.8; color: var(--color-navy);">
                    <p style="margin-bottom: 12px;">
                        <strong>Etkinlik:</strong><br>
                        <?= e($event['title']) ?>
                    </p>
                    <p style="margin-bottom: 12px;">
                        <strong>Tarih & Saat:</strong><br>
                        <?= format_date_tr($event['event_date'], 'd F Y') ?>, <?= substr($event['event_time'], 0, 5) ?>
                    </p>
                    <p style="margin-bottom: 16px;">
                        <strong>Konum:</strong><br>
                        <?= e($event['location']) ?>
                    </p>
                </div>
            </div>
        </aside>
    </div>
</main>

<?php require_once dirname(__DIR__) . '/templates/footer.php'; ?>
