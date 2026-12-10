<?php
/**
 * Route landing pages: pair resolution, server-side quotes and page copy.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Render an editor-defined route template with safe named substitutions. */
function pt_route_text(array $data, string $key, array $values = []): string
{
    static $schema;
    if ($schema === null) $schema = json_decode((string) file_get_contents(PT_CORE_PATH . 'data/content.json'), true) ?: [];
    $template = (string) ($data['site']['copy'][$key] ?? $schema[$key]['default'] ?? '');
    $replacements = [];
    foreach ($values as $name => $value) $replacements['{' . $name . '}'] = (string) $value;
    return strtr($template, $replacements);
}

function pt_route_path(string $from, string $to): string
{
    return '/napravleniya/' . rawurlencode($from) . '/' . rawurlencode($to) . '/';
}

function pt_route_href(string $from, string $to): string
{
    return home_url(pt_route_path($from, $to));
}

function pt_point_map(array $data): array
{
    $map = [];
    foreach (($data['points'] ?? []) as $point) {
        $map[(string) ($point['id'] ?? '')] = $point;
    }
    return $map;
}

/**
 * Canonical direction for an unordered pair.
 *
 * Curated pairs keep the direction stored in WordPress (usually the popular
 * search direction). Unknown pairs fall back to alphabetical order.
 *
 * @return array{from:string,to:string}|null
 */
function pt_route_canonical_pair(array $data, string $from, string $to): ?array
{
    if ($from === '' || $to === '' || $from === $to) {
        return null;
    }
    foreach (pt_route_pairs($data) as $pair) {
        if (($pair['from'] === $from && $pair['to'] === $to) || ($pair['from'] === $to && $pair['to'] === $from)) {
            return ['from' => (string) $pair['from'], 'to' => (string) $pair['to']];
        }
    }
    return $from < $to ? ['from' => $from, 'to' => $to] : ['from' => $to, 'to' => $from];
}

function pt_point_kind(array $point): string
{
    $id = (string) ($point['id'] ?? '');
    $name = function_exists('mb_strtolower') ? mb_strtolower((string) ($point['name'] ?? ''), 'UTF-8') : strtolower((string) ($point['name'] ?? ''));
    if (str_contains($id, 'air') || str_contains($name, 'аэропорт')) {
        return 'airport';
    }
    if (str_contains($id, 'rail') || str_contains($id, 'yuzhnaya') || str_contains($name, 'вокзал') || str_contains($name, 'станция') || str_contains($name, 'пассажирская')) {
        return 'rail';
    }
    return 'city';
}

/**
 * Full route page payload.
 *
 * @return array<string,mixed>|null
 */
function pt_route_page(array $data, string $from_id, string $to_id): ?array
{
    $points = pt_point_map($data);
    $from = $points[$from_id] ?? null;
    $to = $points[$to_id] ?? null;
    if (!$from || !$to || $from_id === $to_id) {
        return null;
    }

    $rows = [];
    $prices = [];
    $lead = null;
    foreach (($data['tariffs'] ?? []) as $tariff) {
        $quote = pt_calculate_quote($from, $to, $tariff);
        $price = $quote['total'] === null ? null : (int) $quote['total'];
        if ($price !== null) {
            $prices[] = $price;
        }
        if ($lead === null && $price !== null) {
            $lead = $quote;
        }
        $rows[] = [
            'id' => (string) ($tariff['id'] ?? ''),
            'name' => (string) ($tariff['name'] ?? ''),
            'seats' => (int) ($tariff['seats'] ?? 0),
            'bags' => (int) ($tariff['bags'] ?? 0),
            'price' => $price,
            'price_label' => $price === null ? pt_route_text($data, 'ui_on_request') : pt_money_label($price),
            'on_request' => $price === null,
            'km' => (float) ($quote['km'] ?? 0),
            'minutes' => (int) ($quote['minutes'] ?? 0),
            'quote' => $quote,
        ];
    }

    $lead = $lead ?: (pt_calculate_quote($from, $to, $data['tariffs'][0] ?? []) ?: []);
    $km = (float) ($lead['km'] ?? 0);
    $minutes = (int) ($lead['minutes'] ?? 0);
    $price_from = $prices ? min($prices) : null;
    $url = pt_route_href($from_id, $to_id);
    $curated = false;
    foreach (pt_route_pairs($data) as $pair) {
        if (($pair['from'] === $from_id && $pair['to'] === $to_id) || ($pair['from'] === $to_id && $pair['to'] === $from_id)) {
            $curated = true;
            break;
        }
    }

    $from_kind = pt_point_kind($from);
    $to_kind = pt_point_kind($to);
    $from_name = (string) ($from['name'] ?? $from_id);
    $to_name = (string) ($to['name'] ?? $to_id);
    $duration = pt_duration_label($minutes, $data['site']['copy'] ?? []);
    $request_text = pt_route_text($data, 'rt_on_request');
    $price_text = $price_from === null ? $request_text : pt_route_text($data, 'rt_price_from') . pt_money_label($price_from);
    $values = ['from' => $from_name, 'to' => $to_name, 'km' => (string) round($km), 'duration' => $duration !== '' ? $duration : $request_text, 'price' => $price_text];
    $description = pt_route_text($data, 'rt_description', $values);
    $details = [];
    foreach (($data['routes']['overrides'] ?? []) as $row) {
        if ((($row['from'] ?? '') === $from_id && ($row['to'] ?? '') === $to_id) || (($row['from'] ?? '') === $to_id && ($row['to'] ?? '') === $from_id)) {
            $details = $row;
            break;
        }
    }
    $faq = [
        ['q' => pt_route_text($data, 'rt_faq_price_q', $values), 'a' => pt_route_text($data, 'rt_faq_price_a', $values)],
        ['q' => pt_route_text($data, 'rt_faq_time_q', $values), 'a' => pt_route_text($data, 'rt_faq_time_a', $values)],
    ];

    if (!empty($details['route_faq_question']) && !empty($details['route_faq_answer'])) {
        $faq[] = ['q' => $details['route_faq_question'], 'a' => $details['route_faq_answer']];
    }

    return [
        'from' => $from,
        'to' => $to,
        'service_type' => pt_route_text($data, 'seo_service_type'),
        'from_id' => $from_id,
        'to_id' => $to_id,
        'from_name' => $from_name,
        'to_name' => $to_name,
        'from_kind' => $from_kind,
        'to_kind' => $to_kind,
        'km' => $km,
        'minutes' => $minutes,
        'duration' => $duration,
        'tariffs' => $rows,
        'price_from' => $price_from,
        'price_text' => $price_text,
        'url' => $url,
        'curated' => $curated,
        'description' => $description,
        'details' => $details,
        'faq' => $faq,
        'title' => pt_route_text($data, 'rt_page_title', $values),
        'h1' => pt_route_text($data, 'rt_page_h1', $values),
        'meta_description' => $description,
    ];
}

/**
 * Nearby route pages for internal linking.
 *
 * @return array<int,array<string,mixed>>
 */
function pt_related_routes(array $data, array $route, int $limit = 6): array
{
    $out = [];
    foreach (pt_route_pairs($data) as $pair) {
        if ($pair['from'] === $route['from_id'] && $pair['to'] === $route['to_id']) {
            continue;
        }
        if ($pair['from'] !== $route['from_id'] && $pair['to'] !== $route['to_id'] && $pair['from'] !== $route['to_id'] && $pair['to'] !== $route['from_id']) {
            continue;
        }
        $out[] = $pair;
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}
