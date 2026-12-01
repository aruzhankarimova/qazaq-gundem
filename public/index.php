<?php
/**
 * Qazaq Gündem - Ana Sayfa (Public Homepage)
 * Öne Çıkan Haberler, Son Haberler ve Yaklaşan Etkinlikler
 */

declare(strict_types=1);

$pageTitle = "Ana Sayfa";
$pageDescription = "Kazakistan'ın en güncel gelişmeleri, siyaset, ekonomi, kültür ve turizm haberleri.";

require_once dirname(__DIR__) . '/templates/header.php';

// 1. ÖNE ÇIKAN HABERLERİ GETİR (is_featured = 1)
$featuredStmt = $pdo->query('
    SELECT n.id, n.title, n.slug, n.summary, n.image_url, n.published_at, n.source_name,
           c.name AS category_name, c.slug AS category_slug
    FROM `news` n
    JOIN `categories` c ON n.category_id = c.id
    WHERE n.is_featured = 1
    ORDER BY n.published_at DESC, n.id DESC
    LIMIT 4
');
$featuredNews = $featuredStmt->fetchAll();

// 2. SON HABERLERİ GETİR (Yeniden Eskiye: published_at DESC)
$latestStmt = $pdo->query('
    SELECT n.id, n.title, n.slug, n.summary, n.image_url, n.published_at, n.source_name,
           c.name AS category_name, c.slug AS category_slug
    FROM `news` n
    JOIN `categories` c ON n.category_id = c.id
    ORDER BY n.published_at DESC, n.id DESC
    LIMIT 6
');
$latestNews = $latestStmt->fetchAll();

// 3. YAKLAŞAN ETKİNLİKLERİ GETİR
// Kural: En yakın tarihten başlayarak sıralanmalıdır. Tarihi geçen etkinlikler otomatik çıkmalıdır.
$eventsStmt = $pdo->query('
    SELECT id, title, slug, description, event_date, event_time, location, image_url
    FROM `events`
    WHERE (event_date > CURDATE()) OR (event_date = CURDATE() AND event_time >= CURTIME())
    ORDER BY event_date ASC, event_time ASC, id ASC
    LIMIT 4
');
$upcomingEvents = $eventsStmt->fetchAll();
?>

<main id="main-content">
<!-- 1. BÖLÜM: ÖNE ÇIKAN HABERLER (HERO GRID) -->
<section class="hero-section">
    <div class="container">
        <div class="section-heading">
            <h1 class="section-title">Öne Çıkan Haberler</h1>
        </div>

        <?php if (!$featuredNews): ?>
            <p class="empty-state">Şu anda öne çıkan haber bulunmuyor.</p>
        <?php else: ?>
        <div class="featured-grid <?= count($featuredNews) === 1 ? 'featured-single' : '' ?>">
            <!-- Ana Büyük Manşet Kartı (1. Öne Çıkan) -->
            <?php $mainItem = $featuredNews[0]; ?>
            <article class="main-featured-card">
                <div class="card-img-wrap">
                                    <?php if (!is_uploaded_news_image($mainItem['image_url'])): ?><span class="media-caption">Temsili görsel</span><?php endif; ?>
                    <img src="<?= e(editorial_image($mainItem['image_url'])) ?>"
                         alt="<?= is_uploaded_news_image($mainItem['image_url']) ? 'Haber görseli' : 'Temsili görsel' ?>"
                         onerror="this.onerror=null;this.src='assets/images/default-news.svg'">
                </div>
                <div class="featured-overlay"></div>
                <div class="featured-content">
                    <span class="badge badge-gold"><?= e($mainItem['category_name']) ?></span>
                    <h3 class="featured-title">
                        <a href="haber.php?slug=<?= e($mainItem['slug']) ?>">
                            <?= e($mainItem['title']) ?>
                        </a>
                    </h3>
                    <p class="featured-summary"><?= e($mainItem['summary']) ?></p>
                    <div class="meta-row">
                        <span class="meta-item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            <?= format_date_tr($mainItem['published_at'], 'd F Y') ?>
                        </span>
                        <span class="meta-item">
                            Kaynak: <strong><?= e($mainItem['source_name']) ?></strong>
                        </span>
                    </div>
                </div>
            </article>

            <!-- Yan Liste (2, 3 ve 4. Öne Çıkan Haberler) -->
            <div class="sub-featured-list">
                <?php for ($i = 1; $i < count($featuredNews); $i++): ?>
                    <?php $subItem = $featuredNews[$i]; ?>
                    <article class="sub-featured-card">
                        <div class="sub-card-img">
                                    <?php if (!is_uploaded_news_image($subItem['image_url'])): ?><span class="media-caption">Temsili görsel</span><?php endif; ?>
                            <img src="<?= e(editorial_image($subItem['image_url'])) ?>"
                                 alt="<?= is_uploaded_news_image($subItem['image_url']) ? 'Haber görseli' : 'Temsili görsel' ?>"
                                 onerror="this.onerror=null;this.src='assets/images/default-news.svg'">
                        </div>
                        <div class="sub-card-body">
                            <div>
                                <span class="badge" style="font-size: 10px; padding: 3px 8px; margin-bottom: 6px;">
                                    <?= e($subItem['category_name']) ?>
                                </span>
                            </div>
                            <h4 class="sub-card-title">
                                <a href="haber.php?slug=<?= e($subItem['slug']) ?>">
                                    <?= e($subItem['title']) ?>
                                </a>
                            </h4>
                            <div class="meta-row" style="color: var(--color-text-muted); font-size: 11px;">
                                <span><?= format_date_tr($subItem['published_at'], 'd F Y') ?></span>
                                <span>&bull; <?= e($subItem['source_name']) ?></span>
                            </div>
                        </div>
                    </article>
                <?php endfor; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- 2. BÖLÜM: ANA DÜZEN (SON HABERLER + YAKLAŞAN ETKİNLİKLER) -->
<section class="main-layout">
    <div class="container">
        <div class="layout-grid">

            <!-- Sol Kolon: Son Haberler (2/3) -->
            <div class="news-column">
                <div class="section-heading">
                    <h2 class="section-title">Son Haberler</h2>
                </div>

                <?php if (empty($latestNews)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                            </svg>
                        </div>
                        <h3 class="empty-title">Henüz Yayınlanmış Haber Bulunmuyor</h3>
                        <p class="empty-desc">Sistemimize en güncel Kazakistan haberleri eklenmektedir. Lütfen daha sonra tekrar ziyaret ediniz.</p>
                    </div>
                <?php else: ?>
                    <div class="news-grid">
                        <?php foreach ($latestNews as $news): ?>
                            <article class="news-card">
                                <div class="news-card-img-wrap">
                                    <?php if (!is_uploaded_news_image($news['image_url'])): ?><span class="media-caption">Temsili görsel</span><?php endif; ?>
                                    <img src="<?= e(editorial_image($news['image_url'])) ?>"
                                         alt="<?= is_uploaded_news_image($news['image_url']) ? 'Haber görseli' : 'Temsili görsel' ?>"
                                         loading="lazy"
                                         onerror="this.onerror=null;this.src='assets/images/default-news.svg'">
                                </div>
                                <div class="news-card-body">
                                    <span class="badge" style="align-self: flex-start;">
                                        <?= e($news['category_name']) ?>
                                    </span>
                                    <h3 class="news-card-title">
                                        <a href="haber.php?slug=<?= e($news['slug']) ?>">
                                            <?= e($news['title']) ?>
                                        </a>
                                    </h3>
                                    <p class="news-card-summary">
                                        <?= e($news['summary']) ?>
                                    </p>
                                    <div class="news-card-footer">
                                        <span><?= format_date_tr($news['published_at'], 'd F Y, H:i') ?></span>
                                        <span class="source-tag"><?= e($news['source_name']) ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sağ Kolon: Yaklaşan Etkinlikler (1/3) -->
            <aside class="events-column">
                <div class="events-sidebar">
                    <h3 class="sidebar-title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        Yaklaşan Etkinlikler
                    </h3>

                    <?php if (empty($upcomingEvents)): ?>
                        <div class="empty-state" style="padding: 30px 10px;">
                            <p class="empty-desc" style="font-size: 13px;">Yakın tarihte planlanmış bir etkinlik bulunmamaktadır.</p>
                        </div>
                    <?php else: ?>
                        <div class="events-list">
                            <?php foreach ($upcomingEvents as $evt): ?>
                                <?php $badge = format_event_badge($evt['event_date']); ?>
                                <article class="event-card">
                                    <div class="event-date-badge">
                                        <span class="event-day"><?= e($badge['day']) ?></span>
                                        <span class="event-month"><?= e($badge['month']) ?></span>
                                    </div>
                                    <div class="event-info">
                                        <h4 class="event-name">
                                            <a href="etkinlik.php?slug=<?= e($evt['slug']) ?>">
                                                <?= e($evt['title']) ?>
                                            </a>
                                        </h4>
                                        <div class="event-meta">
                                            <span>
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="12" cy="12" r="10"></circle>
                                                    <polyline points="12 6 12 12 16 14"></polyline>
                                                </svg>
                                                <?= substr($evt['event_time'], 0, 5) ?>
                                            </span>
                                            <span>
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                                    <circle cx="12" cy="10" r="3"></circle>
                                                </svg>
                                                <?= e($evt['location']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <a href="etkinlikler.php" class="events-more-btn">
                            Tüm Etkinlikleri İncele
                        </a>
                    <?php endif; ?>
                </div>
            </aside>

        </div>
    </div>
</section>

</main>
<?php require_once dirname(__DIR__) . '/templates/footer.php'; ?>
