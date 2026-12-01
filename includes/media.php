<?php
/**
 * Doğrulanmamış fotoğrafları sunum katmanında özgün çizimlerle değiştirir.
 * Veritabanındaki kaynak yolları korunur. Fotoğraf onayı docs/GORSELLER.md ile izlenir.
 */
declare(strict_types=1);

function editorial_sources(): array
{
    static $sources = null;
    return $sources ??= json_decode(file_get_contents(__DIR__ . '/editorial_sources.json'), true, 512, JSON_THROW_ON_ERROR);
}

function editorial_photo(?string $source): ?array
{
    return editorial_sources()['photos'][$source ?? ''] ?? null;
}

function is_uploaded_news_image(?string $source): bool
{
    return $source !== null
        && preg_match('~^uploads/news/[a-f0-9]{32}\.(jpg|png|webp)$~D', $source) === 1
        && is_file(PUBLIC_PATH . '/' . $source);
}

function editorial_image(?string $source): string
{
    if (is_uploaded_news_image($source) || (editorial_photo($source) !== null && is_file(PUBLIC_PATH . '/' . $source))) {
        return $source;
    }
    $illustrations = [
        'news-astana.jpg' => 'steppe',
        'news-charyn.jpg' => 'steppe',
        'news-corridor.jpg' => 'economy',
        'event-aifc.jpg' => 'economy',
        'news-ai.jpg' => 'technology',
        'news-university.jpg' => 'technology',
        'event-digital.jpg' => 'technology',
        'news-dimash.jpg' => 'culture',
        'event-culture.jpg' => 'culture',
        'news-boxing.jpg' => 'sport',
        'event-media.jpg' => 'culture',
    ];
    $theme = $illustrations[basename($source ?? '')] ?? null;
    return $theme ? 'assets/images/editorial-' . $theme . '.svg' : 'assets/images/default-news.svg';
}
