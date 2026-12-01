<?php
declare(strict_types=1);

// Tablo ve sütun adları yalnızca bu sabit tanımlardan gelir.
function content_sections(): array
{
    return [
        'news' => ['Haberler', [
            'title' => ['Başlık', 'text', 255],
            'summary' => ['Kısa özet', 'textarea', 500],
            'content' => ['Haber metni', 'textarea', 50000],
            'category_id' => ['Kategori', 'category', 0],
            'source_name' => ['Haber kaynağı', 'text', 100],
            'source_url' => ['Kaynak bağlantısı (isteğe bağlı)', 'url', 255],
            'published_at' => ['Yayın tarihi ve saati (UTC+5)', 'datetime-local', 0],
            'is_featured' => ['Öne çıkar', 'checkbox', 0],
        ], 'published_at DESC, id DESC'],
        'menus' => ['Menü', [
            'title' => ['Görünen ad', 'text', 100],
            'url' => ['Hedef bağlantı', 'link', 255],
            'display_order' => ['Sıra', 'number', 0],
            'is_active' => ['Menüde göster', 'checkbox', 0],
        ], 'display_order ASC, id ASC'],
        'events' => ['Etkinlikler', [
            'title' => ['Etkinlik adı', 'text', 255],
            'description' => ['Açıklama', 'textarea', 12000],
            'event_date' => ['Tarih (UTC+5)', 'date', 0],
            'event_time' => ['Saat (UTC+5)', 'time', 0],
            'location' => ['Yer', 'text', 255],
        ], 'event_date DESC, event_time DESC, id DESC'],
    ];
}

function content_values(array $fields, array $categories, array $input, array &$errors): array
{
    $values = [];
    foreach ($fields as $name => [$label, $type, $limit]) {
        $raw = $input[$name] ?? '';
        $value = is_string($raw) ? trim($raw) : '';
        $values[$name] = $value;
        if ($type === 'checkbox') {
            $values[$name] = $value === '1' ? 1 : 0;
            continue;
        }
        if ($name === 'source_url' && $value === '') {
            $values[$name] = null;
            continue;
        }
        if (!validate_required($value, $name, $label, $errors)) {
            continue;
        }
        if ($limit && !validate_length($value, 1, $limit, $name, $label, $errors)) {
            continue;
        }
        switch ($type) {
            case 'url':
            case 'link':
                validate_url($value, $name, $label, $errors, $type === 'link');
                break;
            case 'category':
                if (!ctype_digit($value) || !isset($categories[(int)$value])) {
                    $errors[$name] = 'Geçerli bir kategori seçiniz.';
                }
                break;
            case 'number':
                validate_integer($value, $name, $label, $errors, 0, 9999);
                break;
            case 'date':
                validate_date($value, $name, $label, $errors);
                break;
            case 'time':
                validate_time($value, $name, $label, $errors);
                break;
            case 'datetime-local':
                if (validate_date($value, $name, $label, $errors, 'Y-m-d\TH:i')) {
                    $values[$name] = str_replace('T', ' ', $value) . ':00';
                }
                break;
        }
    }
    return $values;
}
