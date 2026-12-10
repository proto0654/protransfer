<?php
/**
 * Small rendering helpers shared by the landing templates.
 */
if (!defined('ABSPATH')) {
    exit;
}

function pt_copy(array $copy, string $key, string $default = ''): string
{
    $value = $copy[$key] ?? $default;
    return is_scalar($value) ? (string) $value : $default;
}

function pt_attr($value): string
{
    return esc_attr((string) $value);
}

function pt_url($value): string
{
    return esc_url((string) $value);
}

function pt_icon(string $name, string $class = 'icon h-4 w-4'): string
{
    return '<svg class="' . pt_attr($class) . '" aria-hidden="true"><use href="#i-' . pt_attr($name) . '" /></svg>';
}

function pt_plural(int $n, string $one, string $few, string $many): string
{
    $mod10 = $n % 10;
    $mod100 = $n % 100;
    if ($mod10 === 1 && $mod100 !== 11) {
        return $one;
    }
    if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
        return $few;
    }
    return $many;
}

function pt_seats_label(int $n, array $copy = []): string
{
    return $n . ' ' . pt_plural($n, $copy['ui_seat_one'] ?? 'место', $copy['ui_seat_few'] ?? 'места', $copy['ui_seat_many'] ?? 'мест');
}

function pt_bags_label(int $n, array $copy = []): string
{
    return $n . ' ' . pt_plural($n, $copy['ui_bag_one'] ?? 'чемодан', $copy['ui_bag_few'] ?? 'чемодана', $copy['ui_bag_many'] ?? 'чемоданов');
}

function pt_max_href(array $site): string
{
    $href = (string) ($site['max'] ?? '');
    return $href;
}

function pt_tariff_price_label(array $tariff, array $copy = []): string
{
    if (!empty($tariff['on_request'])) {
        return $copy['ui_price_lower'] ?? 'по запросу';
    }
    $min = (float) ($tariff['min_price'] ?? 0);
    return $min > 0 ? ($copy['rt_price_from'] ?? 'от ') . pt_money_label($min) : '—';
}

function pt_initial(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return '•';
    }
    return function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : substr($name, 0, 1);
}


function pt_calculator_href(string $from, string $to): string
{
    return home_url('/?from=' . rawurlencode($from) . '&to=' . rawurlencode($to) . '#calculator');
}
