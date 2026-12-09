<?php
if (!defined('ABSPATH')) {
    exit;
}

function pt_landing_schema(): array
{
    static $schema;
    if ($schema === null) {
        $schema = json_decode((string) file_get_contents(PT_CORE_PATH . 'data/content.json'), true) ?: [];
    }
    return $schema;
}

function pt_landing_copy(int $settings_id): array
{
    $copy = [];
    foreach (pt_landing_schema() as $key => $field) {
        $meta = 'pt_copy_' . $key;
        $copy[$key] = function_exists('carbon_get_post_meta') && metadata_exists('post', $settings_id, '_' . $meta)
            ? (string) carbon_get_post_meta($settings_id, $meta)
            : $field['default'];
    }
    return $copy;
}

function pt_landing_seo(int $settings_id): array
{
    $name = trim((string) get_bloginfo('name'));
    $defaults = [
        'title' => $name !== '' ? $name . ' — такси и трансферы по Крыму и Югу России' : 'Такси и трансферы по Крыму и Югу России',
        'description' => 'Трансфер из аэропорта и вокзала по Крыму и Югу России. Фиксированная цена, встреча с табличкой, оплата водителю без предоплаты.',
    ];
    foreach ($defaults as $key => $fallback) {
        $value = function_exists('carbon_get_post_meta') ? carbon_get_post_meta($settings_id, 'pt_seo_' . $key) : '';
        $defaults[$key] = $value === '' || $value === null ? $fallback : (string) $value;
    }
    return $defaults;
}
