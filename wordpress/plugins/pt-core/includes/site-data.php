<?php
/**
 * Shared site payload for REST, server-rendered templates and tests.
 *
 * The landing used to be a static HTML file hydrated by Alpine. The theme now
 * renders the same data in PHP, so this file is the single place that turns
 * WordPress records into the arrays consumed by templates.
 */
if (!defined('ABSPATH')) {
    exit;
}

function pt_site_payload(): array
{
    $points = array_map('pt_point_payload', get_posts([
        'post_type' => 'pt_point',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => 'menu_order title',
        'order' => 'ASC',
    ]));

    $tariffs = array_map('pt_tariff_payload', get_posts([
        'post_type' => 'pt_tariff',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => 'menu_order title',
        'order' => 'ASC',
    ]));

    $faqs = array_map(static function (WP_Post $post) {
        return [
            'q' => $post->post_title,
            'a' => function_exists('carbon_get_post_meta') ? (string) carbon_get_post_meta($post->ID, 'pt_answer') : '',
        ];
    }, get_posts([
        'post_type' => 'pt_faq',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => 'menu_order title',
        'order' => 'ASC',
    ]));

    $reviews = array_map(static function (WP_Post $post) {
        return [
            'name' => $post->post_title,
            'city' => function_exists('carbon_get_post_meta') ? (string) carbon_get_post_meta($post->ID, 'pt_city') : '',
            'route' => function_exists('carbon_get_post_meta') ? (string) carbon_get_post_meta($post->ID, 'pt_route') : '',
            'rating' => function_exists('carbon_get_post_meta') ? (int) carbon_get_post_meta($post->ID, 'pt_rating') : 5,
            'date' => function_exists('carbon_get_post_meta') ? (string) carbon_get_post_meta($post->ID, 'pt_date_label') : '',
            'text' => function_exists('carbon_get_post_meta') ? (string) carbon_get_post_meta($post->ID, 'pt_text') : '',
        ];
    }, get_posts([
        'post_type' => 'pt_review',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => 'menu_order date',
        'order' => 'ASC',
    ]));

    $popular = [];
    $overrides = [];
    if (function_exists('carbon_get_theme_option')) {
        foreach (carbon_get_theme_option('pt_popular_routes') ?: [] as $row) {
            if (!empty($row['from_slug']) && !empty($row['to_slug'])) {
                $popular[] = ['from' => $row['from_slug'], 'to' => $row['to_slug']];
            }
        }

        // Route rows may set a price without manual kilometres, so a row is kept
        // when it carries either value.
        $overrides = pt_route_override_payload(array_map(
            static fn (array $tariff): string => (string) ($tariff['id'] ?? ''),
            $tariffs
        ));
    }
    $route_lists = pt_route_public_lists($overrides, $popular);

    $settings_id = pt_settings_id();
    $site = [
        'brand' => '',
        'tagline' => '',
        'phone' => '',
        'phoneHref' => '',
        'telegram' => '',
        'max' => '',
        'email' => '',
        'address' => '',
        'hours' => '',
        'map' => ['apiKey' => ''],
        'rating' => 0,
        'reviewsCount' => 0,
        'stats' => [],
        'advantages' => [],
        'steps' => [],
        'services' => [],
        'payments' => [],
    ];

    if ($settings_id && function_exists('carbon_get_post_meta')) {
        $site['brand'] = (string) carbon_get_post_meta($settings_id, 'pt_brand');
        $site['tagline'] = (string) carbon_get_post_meta($settings_id, 'pt_tagline');
        $site['phone'] = (string) carbon_get_post_meta($settings_id, 'pt_phone');
        $site['phoneHref'] = (string) carbon_get_post_meta($settings_id, 'pt_phone_href');
        $site['telegram'] = (string) carbon_get_post_meta($settings_id, 'pt_telegram');
        $site['max'] = (string) carbon_get_post_meta($settings_id, 'pt_max');
        $site['email'] = (string) carbon_get_post_meta($settings_id, 'pt_email');
        $site['address'] = (string) carbon_get_post_meta($settings_id, 'pt_address');
        $site['hours'] = (string) carbon_get_post_meta($settings_id, 'pt_hours');
        $site['map']['apiKey'] = (string) carbon_get_post_meta($settings_id, 'pt_map_api_key');
        $site['rating'] = (float) carbon_get_post_meta($settings_id, 'pt_rating');
        $site['reviewsCount'] = (int) carbon_get_post_meta($settings_id, 'pt_reviews_count');
        $site['stats'] = array_map(static fn ($r) => [
            'value' => $r['stat_value'] ?? ($r['value'] ?? ''),
            'label' => $r['label'] ?? '',
        ], carbon_get_post_meta($settings_id, 'pt_stats') ?: []);
        $site['advantages'] = array_map(static fn ($r) => [
            'icon' => $r['icon'] ?? '',
            'title' => $r['title'] ?? '',
            'text' => $r['text'] ?? '',
        ], carbon_get_post_meta($settings_id, 'pt_advantages') ?: []);
        $site['steps'] = array_map(static fn ($r) => [
            'title' => $r['title'] ?? '',
            'text' => $r['text'] ?? '',
        ], carbon_get_post_meta($settings_id, 'pt_steps') ?: []);
        $site['services'] = array_map(static fn ($r) => [
            'icon' => $r['icon'] ?? '',
            'title' => $r['title'] ?? '',
            'text' => $r['text'] ?? '',
        ], carbon_get_post_meta($settings_id, 'pt_services') ?: []);
        $site['payments'] = array_values(array_filter(array_map(
            static fn ($r) => (string) ($r['label'] ?? ''),
            carbon_get_post_meta($settings_id, 'pt_payments') ?: []
        )));
    }

    // Use the supplied contacts when the editor has not set a value.
    $site['telegram'] = $site['telegram'] !== '' ? $site['telegram'] : '+79886709904';
    $site['max'] = $site['max'] !== '' ? $site['max'] : 'https://web.max.ru/888630310';

    $site = array_merge($site, [
        'copy' => pt_landing_copy($settings_id),
        'seo' => pt_landing_seo($settings_id),
        'heroImage' => function_exists('carbon_get_post_meta') ? (wp_get_attachment_image_url((int) carbon_get_post_meta($settings_id, 'pt_hero_image'), 'full') ?: '') : '',
        'socialHomeImage' => function_exists('carbon_get_post_meta') ? (wp_get_attachment_image_url((int) carbon_get_post_meta($settings_id, 'pt_social_home_image'), 'full') ?: '') : '',
        'socialDefaultImage' => function_exists('carbon_get_post_meta') ? (wp_get_attachment_image_url((int) carbon_get_post_meta($settings_id, 'pt_social_default_image'), 'full') ?: '') : '',
    ]);

    return [
        'site' => $site,
        'points' => $points,
        'tariffs' => $tariffs,
        'routes' => [
            'tariff' => function_exists('carbon_get_theme_option') ? (string) carbon_get_theme_option('pt_popular_tariff') : '',
            'popular' => $route_lists['popular'],
            'quick' => $route_lists['quick'],
            'overrides' => $overrides,
            'crossing' => pt_crossing_settings(),
        ],
        'faq' => $faqs,
        'reviews' => $reviews,
        'calc' => pt_calc_settings(),
    ];
}

/**
 * Source of the homepage route cards.
 *
 * @return array<int,array{from:array,to:array,km:float,minutes:int,duration:string,price:?int,price_label:string,tariffName:string}>
 */
function pt_route_cards(array $data, string $list = 'popular'): array
{
    $tariffs = $data['tariffs'] ?? [];
    $points = $data['points'] ?? [];
    $wanted = $data['routes']['tariff'] ?? '';
    $tariff = null;
    foreach ($tariffs as $candidate) {
        if ($wanted !== '' && ($candidate['id'] ?? '') === $wanted) {
            $tariff = $candidate;
            break;
        }
    }
    $tariff = $tariff ?: ($tariffs[0] ?? null);
    if (!$tariff) {
        return [];
    }

    $index = [];
    foreach ($points as $point) {
        $index[(string) ($point['id'] ?? '')] = $point;
    }

    $rows = $data['routes'][$list] ?? [];
    $cards = [];
    foreach ($rows as $row) {
        $from = $index[(string) ($row['from'] ?? '')] ?? null;
        $to = $index[(string) ($row['to'] ?? '')] ?? null;
        if (!$from || !$to) {
            continue;
        }
        $quote = pt_calculate_quote($from, $to, $tariff);
        $km = (float) ($quote['km'] ?? 0);
        if ($km <= 0) {
            continue;
        }
        $cards[] = [
            'from' => $from,
            'to' => $to,
            'km' => $km,
            'minutes' => (int) ($quote['minutes'] ?? 0),
            'duration' => pt_duration_label((int) ($quote['minutes'] ?? 0)),
            'price' => $quote['total'] === null ? null : (int) $quote['total'],
            'price_label' => $quote['total'] === null ? 'По запросу' : 'от ' . pt_money_label((int) $quote['total']),
            'tariffName' => (string) ($tariff['name'] ?? ''),
            'quote' => $quote,
        ];
    }

    return $cards;
}

/**
 * Bundled route pages ship with the plugin so a fresh deployment gets the
 * curated landings before an editor ticks any «Страница направления» boxes.
 *
 * @return array<int,array{from:string,to:string}>
 */
function pt_route_default_pairs(): array
{
    static $pairs;
    if (is_array($pairs)) {
        return $pairs;
    }
    $data = json_decode((string) file_get_contents(PT_CORE_PATH . 'data/routes.json'), true);
    $pairs = [];
    foreach (($data['overrides'] ?? []) as $row) {
        if (!empty($row['seo']) && !empty($row['from']) && !empty($row['to'])) {
            $pairs[] = ['from' => (string) $row['from'], 'to' => (string) $row['to']];
        }
    }
    return $pairs;
}

function pt_duration_label(int $minutes): string
{
    if ($minutes <= 0) {
        return '';
    }
    $hours = intdiv($minutes, 60);
    $rest = $minutes % 60;
    if ($hours === 0) {
        return $rest . ' мин';
    }
    if ($rest === 0) {
        return $hours . ' ч';
    }
    return $hours . ' ч ' . $rest . ' мин';
}

function pt_money_label($value): string
{
    return number_format((float) $value, 0, '', ' ') . ' ₽';
}

/**
 * Curated route pairs for /napravleniya/{from}/{to}/.
 *
 * The list is built from the homepage cards, calculator quick picks and rows
 * marked as cards. Reverse duplicates collapse to one page; the primary
 * direction is the row order stored in WordPress.
 *
 * @return array<int,array{from:string,to:string,from_name:string,to_name:string}>
 */
function pt_route_pairs(array $data): array
{
    $points = [];
    foreach ($data['points'] ?? [] as $point) {
        $points[(string) ($point['id'] ?? '')] = $point;
    }

    $candidates = array_merge(
        $data['routes']['popular'] ?? [],
        $data['routes']['quick'] ?? [],
        array_values(array_filter($data['routes']['overrides'] ?? [], static fn ($row) => !empty($row['card']) || !empty($row['quick']) || !empty($row['seo']))),
        pt_route_default_pairs(),
        $data['routes']['overrides'] ?? []
    );

    $pairs = [];
    $seen = [];
    foreach ($candidates as $row) {
        $from = (string) ($row['from'] ?? '');
        $to = (string) ($row['to'] ?? '');
        if ($from === '' || $to === '' || $from === $to || !isset($points[$from], $points[$to])) {
            continue;
        }
        $key = $from < $to ? $from . '|' . $to : $to . '|' . $from;
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $pairs[] = [
            'from' => $from,
            'to' => $to,
            'from_name' => (string) ($points[$from]['name'] ?? $from),
            'to_name' => (string) ($points[$to]['name'] ?? $to),
        ];
    }

    return $pairs;
}
