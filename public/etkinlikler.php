<?php
/**
 * Qazaq Gündem - Etkinlikler Sayfası (Events Catalog)
 * Yaklaşan ve Geçmiş Etkinlikler Kataloğu
 */

declare(strict_types=1);

$pageTitle = "Kazakistan Etkinlikleri";
$pageDescription = "Kazakistan'da düzenlenen kültür, sanat, ekonomi, bilim ve teknoloji etkinlikleri takvimi.";

require_once dirname(__DIR__) . '/templates/header.php';

// 1. YAKLAŞAN ETKİNLİKLER (Gelecekten başlar: event_date ASC, event_time ASC)
$upcomingStmt = $pdo->query('
    SELECT id, title, slug, description, event_date, event_time, location, image_url
    FROM `events`
    WHERE (event_date > CURDATE()) OR (event_date = CURDATE() AND event_time >= CURTIME())
    ORDER BY event_date ASC, event_time ASC, id ASC
');
$upcoming = $upcomingStmt->fetchAll();

// 2. GEÇMİŞ ETKİNLİKLER (Arşiv: event_date DESC, event_time DESC)
$pastStmt = $pdo->query('
    SELECT id, title, slug, description, event_date, event_time, location, image_url
    FROM `events`
    WHERE (event_date < CURDATE()) OR (event_date = CURDATE() AND event_time < CURTIME())
    ORDER BY event_date DESC, event_time DESC, id ASC
    LIMIT 6
');
$past = $pastStmt->fetchAll();
?>

<main class="container page-content" id="main-content">
    <!-- Ekmek Kırıntısı (Breadcrumbs) -->
    <nav class="breadcrumb" aria-label="Sayfa yolu">
        <a href="index.php">Ana Sayfa</a>
        <span>&rsaquo;</span>
        <span style="color: var(--color-navy); font-weight: 600;">Etkinlikler</span>
    </nav>

    <!-- 1. BÖLÜM: YAKLAŞAN ETKİNLİKLER -->
    <section style="margin-bottom: 50px;">
        <div class="section-heading" style="margin-top: 8px;">
            <h1 class="section-title">Yaklaşan Etkinlikler</h1>
        </div>

        <?php if (empty($upcoming)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </div>
                <h2 class="empty-title">Yaklaşan Etkinlik Bulunmuyor</h2>
                <p class="empty-desc">Şu anda planlanmış aktif bir etkinlik takvimi bulunmamaktadır. Yeni etkinlikler eklendiğinde burada listelenecektir.</p>
            </div>
        <?php else: ?>
            <div class="events-catalog">
                <?php foreach ($upcoming as $evt): ?>
                    <?php $badge = format_event_badge($evt['event_date']); ?>
                    <article class="news-card" style="padding: 24px;">
                        <div class="event-heading">
                            <div class="event-date-badge">
                                <span class="event-day" style="font-size: 24px;"><?= e($badge['day']) ?></span>
                                <span class="event-month" ><?= e($badge['month']) ?></span>
                            </div>
                            <div>
                                <h3 style="font-size: 18px; font-weight: 700; color: var(--color-navy); line-height: 1.3; margin-bottom: 6px;">
                                    <a href="etkinlik.php?slug=<?= e($evt['slug']) ?>">
                                        <?= e($evt['title']) ?>
                                    </a>
                                </h3>
                                <div style="font-size: 12px; color: var(--color-text-muted); display: flex; flex-direction: column; gap: 4px;">
                                    <span>🕒 Saat: <strong><?= substr($evt['event_time'], 0, 5) ?></strong> (Kazakistan Saati)</span>
                                    <span>📍 Yer: <strong><?= e($evt['location']) ?></strong></span>
                                </div>
                            </div>
                        </div>
                        <p style="font-size: 14px; color: var(--color-text-muted); line-height: 1.6; margin-bottom: 16px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                            <?= e($evt['description']) ?>
                        </p>
                        <div style="margin-top: auto; border-top: 1px solid var(--color-border); padding-top: 14px; text-align: right;">
                            <a href="etkinlik.php?slug=<?= e($evt['slug']) ?>" style="font-size: 13px; font-weight: 700; color: var(--color-primary);">
                                Detayları İncele
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 2. BÖLÜM: GEÇMİŞ ETKİNLİKLER (ARŞİV) -->
    <?php if (!empty($past)): ?>
    <section>
        <div class="section-heading">
            <h2 class="section-title" style="color: #64748B;">Geçmiş Etkinlikler Arşivi</h2>
        </div>

        <div class="events-catalog events-archive">
            <?php foreach ($past as $pEvt): ?>
                <?php $badge = format_event_badge($pEvt['event_date']); ?>
                <article style="background: var(--color-white); border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: 18px; display: flex; gap: 14px;">
                    <div class="event-date-badge past-date">
                        <span style="font-size: 18px; font-weight: 800;"><?= e($badge['day']) ?></span>
                        <span class="event-month"><?= e($badge['month']) ?></span>
                    </div>
                    <div>
                        <h4 style="font-size: 15px; font-weight: 700; color: var(--color-navy); margin-bottom: 4px;">
                            <a href="etkinlik.php?slug=<?= e($pEvt['slug']) ?>">
                                <?= e($pEvt['title']) ?>
                            </a>
                        </h4>
                        <div style="font-size: 11px; color: var(--color-text-muted);">
                            📍 <?= e($pEvt['location']) ?> &bull; <em>Tamamlandı</em>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php require_once dirname(__DIR__) . '/templates/footer.php'; ?>
