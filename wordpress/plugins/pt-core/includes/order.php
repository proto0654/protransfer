<?php
/**
 * Public order intake: validation, trusted price recalculation, persistence and
 * notification dispatch. The REST route itself stays in rest.php.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Editor-defined public order messages, including explicitly empty values. */
function pt_order_copy(string $key): string
{
    static $schema;
    if ($schema === null) $schema = json_decode((string) file_get_contents(PT_CORE_PATH . 'data/content.json'), true) ?: [];
    $settings_id = function_exists('pt_settings_id') ? pt_settings_id() : 0;
    $meta = 'pt_copy_' . $key;
    if ($settings_id && function_exists('metadata_exists') && function_exists('carbon_get_post_meta') && metadata_exists('post', $settings_id, '_' . $meta)) {
        return (string) carbon_get_post_meta($settings_id, $meta);
    }
    return (string) ($schema[$key]['default'] ?? '');
}

/** Fields edited through Carbon and used by the order list and notifications. */
function pt_order_editor_fields(): array
{
    return ['pt_phone', 'pt_from', 'pt_to', 'pt_tariff', 'pt_price', 'pt_when', 'pt_payload', 'pt_status'];
}

/** Write the public order meta and the Carbon editor value together. */
function pt_order_update_field(int $post_id, string $key, string $value): void
{
    update_post_meta($post_id, $key, wp_slash($value));
    update_post_meta($post_id, '_' . $key, wp_slash($value));
}

/** After Carbon saves the order container, propagate even intentionally empty values. */
function pt_sync_order_editor_meta(int $post_id, $container): void
{
    if (get_post_type($post_id) !== 'pt_order' || !is_object($container)
        || !method_exists($container, 'get_id') || $container->get_id() !== 'carbon_fields_container_pt-order-details') return;
    foreach (pt_order_editor_fields() as $key) {
        update_post_meta($post_id, $key, wp_slash((string) get_post_meta($post_id, '_' . $key, true)));
    }
}
add_action('carbon_fields_post_meta_container_saved', 'pt_sync_order_editor_meta', 10, 2);

/** Preview or copy old order values to missing editor fields without overwriting edits. */
function pt_migrate_order_editor_meta(int $post_id, bool $apply): array
{
    $result = ['missing' => 0, 'conflicts' => 0, 'failed' => 0];
    foreach (pt_order_editor_fields() as $key) {
        if (!metadata_exists('post', $post_id, $key)) continue;
        $value = (string) get_post_meta($post_id, $key, true);
        if (metadata_exists('post', $post_id, '_' . $key)) {
            if ((string) get_post_meta($post_id, '_' . $key, true) !== $value) $result['conflicts']++;
            continue;
        }
        $result['missing']++;
        if ($apply) {
            update_post_meta($post_id, '_' . $key, wp_slash($value));
            if (!metadata_exists('post', $post_id, '_' . $key) || (string) get_post_meta($post_id, '_' . $key, true) !== $value) $result['failed']++;
        }
    }
    return $result;
}

function pt_order_statuses(): array
{
    return [
        'new' => pt_order_copy('notice_d26e7d4d55'),
        'confirmed' => pt_order_copy('notice_9a9a7ee08c'),
        'done' => pt_order_copy('notice_1fd4e5a14d'),
        'cancelled' => pt_order_copy('notice_ac740653a6'),
    ];
}

function pt_order_number(int $id): string
{
    return 'PT-' . $id;
}

function pt_order_client_ip(): string
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}

function pt_order_rate_limit(): int
{
    return max(1, (int) apply_filters('pt_order_rate_limit', 5));
}

function pt_order_rate_key(string $ip): string
{
    return 'pt_order_rate_' . md5($ip);
}

function pt_order_rate_limited(string $ip): bool
{
    $count = (int) get_transient(pt_order_rate_key($ip));
    return $count >= pt_order_rate_limit();
}

function pt_order_rate_register(string $ip): void
{
    $key = pt_order_rate_key($ip);
    set_transient($key, (int) get_transient($key) + 1, 3600);
}

function pt_order_setting(string $key): string
{
    if (!function_exists('carbon_get_post_meta') || !function_exists('pt_settings_id')) {
        return '';
    }
    $settings_id = (int) pt_settings_id();
    return $settings_id > 0 ? trim((string) carbon_get_post_meta($settings_id, $key)) : '';
}

/**
 * The current Moscow time, overridable from tests.
 */
function pt_order_now(): DateTimeImmutable
{
    $timezone = new DateTimeZone('Europe/Moscow');
    $now = apply_filters('pt_order_now', null);
    return $now instanceof DateTimeImmutable ? $now->setTimezone($timezone) : new DateTimeImmutable('now', $timezone);
}

function pt_order_text($value): string
{
    return sanitize_text_field(wp_unslash((string) $value));
}

function pt_order_bool($value): bool
{
    return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
}

/**
 * Normalises a Russian phone number to 11 digits (7XXXXXXXXXX).
 */
function pt_normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (!is_string($digits) || $digits === '') {
        return '';
    }
    if (strlen($digits) === 10) {
        $digits = '7' . $digits;
    }
    if (strlen($digits) === 11 && $digits[0] === '8') {
        $digits = '7' . substr($digits, 1);
    }
    return preg_match('/^7[3-9]\d{9}$/', $digits) ? $digits : '';
}

function pt_format_phone(string $digits): string
{
    if (strlen($digits) !== 11) {
        return $digits;
    }
    return sprintf(
        '+%s (%s) %s-%s-%s',
        substr($digits, 0, 1),
        substr($digits, 1, 3),
        substr($digits, 4, 3),
        substr($digits, 7, 2),
        substr($digits, 9, 2)
    );
}

/**
 * Sanitises the request and resolves the selected records.
 *
 * @return array{data:array<string,mixed>,errors:array<string,string>,from:?WP_Post,to:?WP_Post,tariff:?WP_Post}
 */
function pt_order_prepare(array $input): array
{
    $timezone = new DateTimeZone('Europe/Moscow');
    $now = pt_order_now();

    $date = pt_order_text($input['date'] ?? '');
    $time = pt_order_text($input['time'] ?? '');
    $passengers = filter_var($input['passengers'] ?? null, FILTER_VALIDATE_INT);

    $data = [
        'name' => pt_order_text($input['name'] ?? ''),
        'phone' => pt_normalize_phone(pt_order_text($input['phone'] ?? '')),
        'comment' => trim(sanitize_textarea_field(wp_unslash((string) ($input['comment'] ?? '')))),
        'from' => trim((string) ($input['from'] ?? '')),
        'to' => trim((string) ($input['to'] ?? '')),
        'tariff' => trim((string) ($input['tariff'] ?? '')),
        'date' => $date,
        'time' => $time,
        'passengers' => $passengers === false ? 0 : $passengers,
        'round_trip' => pt_order_bool($input['round_trip'] ?? false),
        'extra_stop' => pt_order_bool($input['extra_stop'] ?? false),
        'child_seat' => pt_order_bool($input['child_seat'] ?? false),
        'distance_km' => null,
        'distance_source' => pt_distance_source($input['distance_source'] ?? ''),
        'duration_minutes' => null,
        'client_total' => null,
        'crossing_mode' => '',
        'legs' => pt_route_input_legs($input['legs'] ?? []),
        'company' => pt_order_text($input['company'] ?? ''),
        'consent' => pt_order_bool($input['consent'] ?? false),
    ];

    if (isset($input['distance_km']) && is_numeric($input['distance_km'])) {
        $distance = (float) $input['distance_km'];
        if (is_finite($distance) && $distance > 0 && $distance <= 100000) {
            $data['distance_km'] = $distance;
        }
    }
    if (isset($input['total']) && is_numeric($input['total'])) {
        $client_total = (float) $input['total'];
        if (is_finite($client_total) && $client_total >= 0) {
            $data['client_total'] = (int) round($client_total);
        }
    }
    if (isset($input['duration_minutes']) && is_numeric($input['duration_minutes'])) {
        $duration_minutes = (int) round((float) $input['duration_minutes']);
        if ($duration_minutes > 0 && $duration_minutes <= 100000) {
            $data['duration_minutes'] = $duration_minutes;
        }
    }
    $crossing_mode = pt_order_text($input['crossing_mode'] ?? '');
    if (in_array($crossing_mode, ['bypass', 'train'], true)) {
        $data['crossing_mode'] = $crossing_mode;
    }
    $from_post = $data['from'] !== '' ? pt_point_by_slug($data['from']) : null;
    $to_post = $data['to'] !== '' ? pt_point_by_slug($data['to']) : null;
    $tariff_post = $data['tariff'] !== '' ? pt_tariff_by_slug($data['tariff']) : null;

    $errors = [];

    if (mb_strlen($data['name']) < 2) {
        $errors['name'] = pt_order_copy('err_name');
    }
    if ($data['phone'] === '') {
        $errors['phone'] = pt_order_copy('err_phone');
    }
    if (!$from_post) {
        $errors['from'] = pt_order_copy('err_from');
    }
    if (!$to_post) {
        $errors['to'] = pt_order_copy('err_to');
    } elseif ($from_post && $from_post->ID === $to_post->ID) {
        $errors['to'] = pt_order_copy('err_same');
    }
    if (!$tariff_post) {
        $errors['tariff'] = pt_order_copy('err_tariff');
    }

    $trip = null;
    $date_object = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
    if (!$date_object || $date_object->format('Y-m-d') !== $date) {
        $errors['date'] = pt_order_copy('err_date');
        $date_object = null;
    } elseif ($date_object < $now->setTime(0, 0)) {
        $errors['date'] = pt_order_copy('err_date_past');
    }

    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
        $errors['time'] = pt_order_copy('err_time');
    } elseif ($date_object) {
        $trip = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, $timezone);
        if (!$trip) {
            $errors['time'] = pt_order_copy('err_time');
        } elseif (!isset($errors['date']) && $date_object->format('Y-m-d') === $now->format('Y-m-d') && $trip <= $now->modify('+30 minutes')) {
            $errors['time'] = pt_order_copy('err_time_soon');
        }
    }

    if ($data['passengers'] < 1) {
        $errors['passengers'] = pt_order_copy('err_passengers');
    } elseif ($tariff_post) {
        $seats = (int) (pt_tariff_payload($tariff_post)['seats'] ?? 0);
        if ($seats > 0 && $data['passengers'] > $seats) {
            $errors['passengers'] = str_replace('{seats}', (string) $seats, pt_order_copy('err_passenger_limit'));
        }
    }

    if (!$data['consent']) {
        $errors['consent'] = pt_order_copy('err_consent');
    }
    if ($data['company'] !== '') {
        $errors['company'] = pt_order_copy('err_company');
    }

    return [
        'data' => $data,
        'errors' => $errors,
        'from' => $from_post,
        'to' => $to_post,
        'tariff' => $tariff_post,
    ];
}

/**
 * Creates a pt_order record and sends its notification.
 *
 * @return array{id:int,number:string,total:?int,total_label:string}|WP_Error
 */
function pt_create_order(array $input): array|WP_Error
{
    $ip = pt_order_client_ip();
    if (pt_order_rate_limited($ip)) {
        return new WP_Error(
            'pt_order_rate_limited',
            pt_order_copy('err_limit'),
            ['status' => 429]
        );
    }

    $prepared = pt_order_prepare($input);
    if ($prepared['errors']) {
        return new WP_Error(
            'pt_order_invalid',
            (string) reset($prepared['errors']),
            ['status' => 422, 'errors' => $prepared['errors']]
        );
    }

    /** @var WP_Post $from */
    $from = $prepared['from'];
    /** @var WP_Post $to */
    $to = $prepared['to'];
    /** @var WP_Post $tariff */
    $tariff = $prepared['tariff'];
    $data = $prepared['data'];

    $options = [
        'round_trip' => $data['round_trip'],
        'extra_stop' => $data['extra_stop'],
        'child_seat' => $data['child_seat'],
    ];
    if ($data['distance_km'] !== null) {
        $options['distance_km'] = $data['distance_km'];
        $options['distance_source'] = $data['distance_source'];
    }
    if ($data['crossing_mode'] !== '') {
        $options['crossing_mode'] = $data['crossing_mode'];
    }
    if ($data['legs']) {
        $options['legs'] = $data['legs'];
    }
    $quote = pt_calculate_quote(pt_point_payload($from), pt_point_payload($to), pt_tariff_payload($tariff), $options);
    if ($data['duration_minutes'] !== null && ($data['crossing_mode'] === '' || $data['crossing_mode'] === $quote['mode'])) {
        // The browser shows the provider's road time; keep it in the order
        // instead of replacing it with the coarser coordinate estimate.
        $quote['minutes'] = $data['duration_minutes'];
    }

    $total = is_int($quote['total']) ? $quote['total'] : null;
    $price = $total === null ? pt_order_copy('notice_f5e0e58498') : (string) $total;
    $title = sprintf(
        '%s · %s → %s · %s %s',
        $data['name'],
        $from->post_title,
        $to->post_title,
        $data['date'],
        $data['time']
    );

    $payload = [
        'name' => $data['name'],
        'phone' => $data['phone'],
        'comment' => $data['comment'],
        'from' => $data['from'],
        'to' => $data['to'],
        'tariff' => $data['tariff'],
        'date' => $data['date'],
        'time' => $data['time'],
        'passengers' => $data['passengers'],
        'round_trip' => $data['round_trip'],
        'extra_stop' => $data['extra_stop'],
        'child_seat' => $data['child_seat'],
        'distance_km' => $data['distance_km'],
        'distance_source' => $quote['distance_source'],
        'duration_minutes' => $data['duration_minutes'],
        'total' => $data['client_total'],
        'crossing_mode' => $data['crossing_mode'],
        'legs' => $data['legs'],
        'consent' => true,
        'company' => '',
        'km_source' => $quote['km_source'],
        'server_total' => $total,
    ];

    $post_id = wp_insert_post([
        'post_type' => 'pt_order',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_content' => '',
    ], true);

    if (is_wp_error($post_id) || !$post_id) {
        return new WP_Error(
            'pt_order_save_failed',
            pt_order_copy('err_save'),
            ['status' => 500]
        );
    }
    $post_id = (int) $post_id;

    pt_order_update_field($post_id, 'pt_phone', $data['phone']);
    pt_order_update_field($post_id, 'pt_from', $from->post_title);
    pt_order_update_field($post_id, 'pt_to', $to->post_title);
    pt_order_update_field($post_id, 'pt_tariff', $tariff->post_title);
    pt_order_update_field($post_id, 'pt_price', $price);
    pt_order_update_field($post_id, 'pt_when', $data['date'] . ' ' . $data['time']);
    pt_order_update_field($post_id, 'pt_payload', (string) wp_json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    pt_order_update_field($post_id, 'pt_status', 'new');
    update_post_meta($post_id, '_pt_km_source', (string) $quote['km_source']);
    update_post_meta($post_id, '_pt_quote', (string) wp_json_encode([
        'mode' => $quote['mode'] ?? 'direct',
        'legs' => $quote['legs'] ?? [],
        'km' => $quote['km'],
        'km_source' => $quote['km_source'],
        'raw_km' => $quote['raw_km'],
        'distance_source' => $quote['distance_source'],
        'minutes' => $quote['minutes'],
        'base' => $quote['base'],
        'per_km' => $quote['per_km'],
        'tariff_per_km' => $quote['tariff_per_km'] ?? $quote['per_km'],
        'fixed_price' => $quote['fixed_price'] ?? null,
        'per_km_source' => $quote['per_km_source'] ?? 'tariff',
        'min_price' => $quote['min_price'],
        'formula_price' => $quote['formula_price'],
        'used_min_price' => $quote['used_min_price'],
        'round_trip_factor' => $quote['round_trip_factor'],
        'extra_stop_price' => $quote['extra_stop_price'],
        'child_seat_price' => $quote['child_seat_price'],
        'price_round' => $quote['settings']['price_round'],
        'total' => $quote['total'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    if ($quote['km'] !== null) {
        update_post_meta($post_id, '_pt_distance_km', (string) $quote['km']);
    }
    if ($data['client_total'] !== null && $data['client_total'] !== $total) {
        update_post_meta($post_id, '_pt_client_total', (string) $data['client_total']);
    }

    pt_order_rate_register($ip);

    $order = get_post($post_id);
    if ($order instanceof WP_Post) {
        pt_notify_new_order($order);
    }

    return [
        'id' => $post_id,
        'number' => pt_order_number($post_id),
        'total' => $total,
        'total_label' => (string) $quote['total_label'],
    ];
}

/**
 * Builds the notification text once and dispatches it to the configured channels.
 */
function pt_notify_new_order(WP_Post $order): void
{
    if (!apply_filters('pt_order_notify_enabled', true)) {
        update_post_meta($order->ID, '_pt_notify_skipped', '1');
        return;
    }

    $channels = apply_filters('pt_order_notification_channels', ['telegram', 'max']);
    if (!is_array($channels)) {
        $channels = [];
    }

    $message = pt_order_notification_message($order);
    $errors = [];
    $notified = false;

    foreach (array_unique($channels) as $channel) {
        $channel = (string) $channel;
        if (!pt_notification_channel_ready($channel)) {
            continue;
        }
        if ($channel === 'telegram') {
            $error = pt_notify_telegram($order, $message);
            if ($error !== '') {
                $errors[] = $error;
            } else {
                $notified = true;
            }
        } elseif ($channel === 'max') {
            $error = pt_notify_max($order, pt_order_notification_markdown($order));
            if ($error !== '') {
                $errors[] = $error;
            } else {
                $notified = true;
            }
        } else {
            do_action('pt_order_notify_' . $channel, $order, $message);
            $notified = true;
        }
    }

    if ($errors) {
        update_post_meta($order->ID, '_pt_notify_error', implode('; ', $errors));
    } else {
        delete_post_meta($order->ID, '_pt_notify_error');
        if ($notified) {
            update_post_meta($order->ID, '_pt_notified_at', gmdate('c'));
        }
    }
}

/**
 * Notification content shared by every channel: a title plus label/value rows.
 *
 * Values are raw (already sanitised when the order was stored); each channel renders
 * and escapes them for its own markup.
 */
function pt_order_notification_rows(WP_Post $order): array
{
    $payload = json_decode((string) get_post_meta($order->ID, 'pt_payload', true), true);
    $payload = is_array($payload) ? $payload : [];

    $quote_raw = (string) get_post_meta($order->ID, '_pt_quote', true);
    $quote = json_decode($quote_raw, true);
    $quote = is_array($quote) ? $quote : [];

    $price = (string) get_post_meta($order->ID, 'pt_price', true);
    $price_label = is_numeric($price) ? pt_order_money((float) $price) : $price;

    $km = isset($quote['km']) && is_numeric($quote['km']) ? (float) $quote['km'] : null;
    $base = isset($quote['base']) && is_numeric($quote['base']) ? (float) $quote['base'] : null;
    $per_km = isset($quote['per_km']) && is_numeric($quote['per_km']) ? (float) $quote['per_km'] : null;
    $min_price = isset($quote['min_price']) && is_numeric($quote['min_price']) ? (float) $quote['min_price'] : 0.0;
    $crossing = (string) ($quote['mode'] ?? $payload['crossing_mode'] ?? '');
    $itemized_price = !isset($quote['fixed_price']) && is_numeric($price);
    $km_sources = [
        'manual' => pt_order_copy('notice_c824c68d93'),
        'override' => pt_order_copy('notice_c2c4f58d6a'),
        'haversine' => pt_order_copy('notice_fa959be201'),
        'bypass' => pt_order_copy('notice_f413d35dc9'),
        'yandex' => pt_order_copy('notice_9fa0331df8'),
        'osrm' => 'OSRM',
    ];

    $tariff = (string) get_post_meta($order->ID, 'pt_tariff', true);
    $route_rate = (string) ($quote['per_km_source'] ?? '') === 'route';
    if (isset($quote['fixed_price'])) {
        $tariff .= pt_order_copy('notice_1800d91543') . pt_order_money((float) $quote['fixed_price']);
    } elseif ($crossing !== 'train' && $base !== null && $per_km !== null && $per_km > 0) {
        $tariff .= ' — ' . pt_order_money($base) . pt_order_copy('notice_3275916756') . pt_order_money($per_km) . pt_order_copy('notice_187a95c478')
            . ($route_rate ? pt_order_copy('notice_020bb51a95') : '');
    }

    $options = [];
    if (!empty($payload['round_trip'])) {
        $factor = $itemized_price && is_numeric($quote['round_trip_factor'] ?? null) ? (float) $quote['round_trip_factor'] : null;
        $options[] = pt_order_copy('notice_fb282a3f29') . ($factor !== null ? ' (×' . rtrim(rtrim(number_format($factor, 2, ',', ''), '0'), ',') . ')' : '');
    }
    if (!empty($payload['extra_stop'])) {
        $extra = isset($quote['extra_stop_price']) && is_numeric($quote['extra_stop_price']) ? (float) $quote['extra_stop_price'] : 0.0;
        $options[] = pt_order_copy('notice_02b20d6743') . ($itemized_price && $extra > 0 ? ' (' . pt_order_money($extra) . ')' : '');
    }
    if (!empty($payload['child_seat'])) {
        $seat = isset($quote['child_seat_price']) && is_numeric($quote['child_seat_price']) ? (float) $quote['child_seat_price'] : 0.0;
        $options[] = pt_order_copy('notice_13939f06f1') . ($itemized_price && $seat > 0 ? ' (' . pt_order_money($seat) . ')' : '');
    }

    $when = (string) get_post_meta($order->ID, 'pt_when', true);
    $when_ts = strtotime($when);
    if ($when_ts) {
        $when = date('d.m.Y H:i', $when_ts);
    }

    $rows = [
        [pt_order_copy('notice_b765f32584'), (string) get_post_meta($order->ID, 'pt_from', true) . ' → ' . (string) get_post_meta($order->ID, 'pt_to', true)],
        [pt_order_copy('notice_0011621b7a'), $when],
        [pt_order_copy('notice_587c1dcd00'), $tariff],
    ];

    if ($crossing === 'train') {
        $rows[] = [pt_order_copy('notice_7754317126'), pt_order_copy('notice_5d83b50b5d')];
    } elseif ($crossing === 'bypass') {
        $rows[] = [pt_order_copy('notice_7754317126'), pt_order_copy('notice_7cd9177072')];
    }

    if ($km !== null) {
        $legacy_source = $crossing === 'bypass' ? '' : ($quote['km_source'] ?? '');
        $source = $km_sources[$quote['distance_source'] ?? $legacy_source] ?? '';
        $rows[] = [pt_order_copy('notice_fcf1f4fe62'), pt_order_km($km) . ($crossing === 'train' ? pt_order_copy('notice_99d13a2999') : ($source !== '' ? ' (' . $source . ')' : ''))];
    }
    if ($crossing === 'train') {
        foreach ($quote['legs'] ?? [] as $leg) {
            if (empty($leg['from_name']) || empty($leg['to_name']) || empty($leg['km'])) {
                continue;
            }
            $source = $km_sources[$leg['distance_source'] ?? ''] ?? '';
            $detail = pt_order_km((float) $leg['km']) . ($source !== '' ? ' (' . $source . ')' : '');
            if ($itemized_price && isset($leg['base_price'], $leg['base'], $leg['per_km'])) {
                $detail .= ' · ' . pt_order_money((float) $leg['base_price'])
                    . pt_order_copy('notice_20b947b921') . pt_order_money((float) $leg['base'])
                    . pt_order_copy('notice_d6e406dd8e') . pt_order_money((float) $leg['per_km']) . pt_order_copy('notice_d1f33829e7');
            }
            $rows[] = [pt_order_copy('notice_6f10e07340'), $leg['from_name'] . ' → ' . $leg['to_name'] . ' · ' . $detail];
        }
    }
    if (isset($quote['minutes']) && is_numeric($quote['minutes']) && (int) $quote['minutes'] > 0) {
        $minutes = (int) $quote['minutes'];
        $rows[] = [pt_order_copy('notice_2d990c6285'), $minutes >= 60 ? '~' . intdiv($minutes, 60) . pt_order_copy('notice_1589166ce2') . ($minutes % 60) . pt_order_copy('notice_04530f57ea') : '~' . $minutes . pt_order_copy('notice_04530f57ea')];
    }

    $rows[] = [pt_order_copy('notice_f508bcc3a4'), (string) ($payload['passengers'] ?? '')];

    if ($km !== null && $base !== null && $per_km !== null && $per_km > 0 && $crossing !== 'train' && $itemized_price) {
        $formula = pt_order_money($base) . ' + ' . pt_order_km($km) . ' × ' . pt_order_money($per_km) . pt_order_copy('notice_187a95c478');
        $formula_total = $base + $per_km * $km;
        if (!empty($quote['used_min_price'])) {
            $formula .= ' = ' . pt_order_money($formula_total) . pt_order_copy('notice_7562ccbd89') . pt_order_money($min_price);
        } else {
            $formula .= ' = ' . pt_order_money($formula_total);
        }
        $rows[] = [$route_rate ? pt_order_copy('notice_968fe6e7d5') : pt_order_copy('notice_150aff53f0'), $formula];
    }

    if ($itemized_price && ($quote['price_round'] ?? 0) > 1) {
        $rows[] = [pt_order_copy('notice_463420215f'), pt_order_copy('notice_33c302a322') . pt_order_money((float) $quote['price_round'])];
    }
    $rows[] = [pt_order_copy('notice_d27a4757ff'), $price_label];
    if ($options) {
        $rows[] = [pt_order_copy('notice_4061601ffe'), implode(', ', $options)];
    }
    $rows[] = [pt_order_copy('notice_aee78fe860'), (string) ($payload['name'] ?? '')];
    $rows[] = [pt_order_copy('notice_87ec4b495b'), pt_format_phone((string) get_post_meta($order->ID, 'pt_phone', true))];
    if (trim((string) ($payload['comment'] ?? '')) !== '') {
        $rows[] = [pt_order_copy('notice_829038c9ec'), (string) $payload['comment']];
    }
    if (function_exists('get_post_time') && $order instanceof WP_Post) {
        $created = get_post_time('d.m.Y H:i', false, $order);
        if (is_string($created) && $created !== '') {
            $rows[] = [pt_order_copy('notice_4ffc3aa9a9'), $created];
        }
    }

    return [
        'title' => pt_order_copy('notice_7f92018e21') . pt_order_number($order->ID),
        'rows' => $rows,
    ];
}

/**
 * Money label used in the notification text: «2 500 ₽».
 */
function pt_order_money(float $value): string
{
    return number_format($value, 0, '', ' ') . ' ₽';
}

function pt_order_km(float $value): string
{
    return rtrim(rtrim(number_format($value, 1, ',', ''), '0'), ',') . pt_order_copy('notice_b165b67d55');
}

function pt_order_notification_message(WP_Post $order): string
{
    $data = pt_order_notification_rows($order);
    $lines = ['<b>' . esc_html($data['title']) . '</b>'];
    foreach ($data['rows'] as [$label, $value]) {
        $lines[] = $label . ': ' . esc_html($value);
    }

    return implode("\n", $lines);
}

/**
 * The same order as MAX markdown: bold title, plain label rows, no HTML entities.
 */
function pt_order_notification_markdown(WP_Post $order): string
{
    $data = pt_order_notification_rows($order);
    $lines = ['**' . pt_max_markdown_text($data['title']) . '**'];
    foreach ($data['rows'] as [$label, $value]) {
        $lines[] = $label . ': ' . pt_max_markdown_text($value);
    }

    return implode("\n", $lines);
}

/**
 * Escapes the markdown characters MAX understands so user text stays literal.
 */
function pt_max_markdown_text(string $value): string
{
    return (string) preg_replace('/([\\\\*_`\[\]])/', '\\\\$1', $value);
}

/**
 * MAX is an optional channel: the token and the group id come from the site settings.
 */
function pt_max_channel_configured(): bool
{
    return pt_order_setting('pt_max_bot_token') !== '' && pt_order_setting('pt_max_chat_id') !== '';
}

/**
 * An empty credential pair means the channel is simply off, not broken: the dispatcher
 * skips it instead of writing a false «Ошибка» into the order.
 */
function pt_notification_channel_ready(string $channel): bool
{
    if ($channel === 'telegram') {
        return pt_order_setting('pt_tg_bot_token') !== '' && pt_order_setting('pt_tg_chat_id') !== '';
    }
    if ($channel === 'max') {
        return pt_max_channel_configured();
    }

    return true;
}

/**
 * The client's phone as a MAX contact card: tapping it in the client is the closest thing
 * to a «Позвонить» button, because MAX only allows http(s) URLs in keyboard buttons and
 * silently strips `tel:` links from the message text.
 */
function pt_max_contact_attachment(WP_Post $order): array
{
    $digits = (string) preg_replace('/\D+/', '', (string) get_post_meta($order->ID, 'pt_phone', true));
    if ($digits === '') {
        return [];
    }

    $payload = json_decode((string) get_post_meta($order->ID, 'pt_payload', true), true);
    $payload = is_array($payload) ? $payload : [];
    $name = trim((string) ($payload['name'] ?? ''));
    if ($name === '') {
        $name = pt_order_copy('notice_190a9bec38');
    }
    $name = str_replace(['\\', ',', ';'], ['\\\\', '\\,', '\\;'], $name);

    return [
        'type' => 'contact',
        'payload' => [
            'name' => $name,
            'vcf_info' => implode("\r\n", [
                'BEGIN:VCARD',
                'VERSION:3.0',
                'PRODID:ez-vcard 0.10.3',
                'TEL;TYPE=cell:' . $digits,
                'FN:' . $name,
                'END:VCARD',
            ]),
        ],
    ];
}

/**
 * Sends one order to the MAX group. Returns an empty string on success (or when the
 * channel is not configured yet), or an error text for the «Уведомление» column.
 *
 * MAX rejects non-http(s) button URLs, so there is no call button: the phone travels in
 * the message text and, as a MAX contact card, in an attachment.
 */
function pt_notify_max(WP_Post $order, string $message): string
{
    $token = pt_order_setting('pt_max_bot_token');
    $chat_id = pt_order_setting('pt_max_chat_id');
    if ($token === '' || $chat_id === '') {
        return '';
    }

    $body = [
        'text' => $message,
        'format' => 'markdown',
    ];
    $contact = pt_max_contact_attachment($order);
    if ($contact) {
        $body['attachments'] = [$contact];
    }

    $response = wp_remote_post('https://botapi.max.ru/messages?chat_id=' . rawurlencode($chat_id), [
        'timeout' => 15,
        'headers' => [
            'Authorization' => $token,
            'Content-Type' => 'application/json',
        ],
        'body' => wp_json_encode($body),
    ]);

    if (is_wp_error($response)) {
        return 'MAX: ' . $response->get_error_message();
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    $body = json_decode((string) wp_remote_retrieve_body($response), true);
    if ($code < 200 || $code >= 300 || empty($body['message'])) {
        $description = 'HTTP ' . $code;
        if (is_array($body)) {
            if (!empty($body['message']) && is_string($body['message'])) {
                $description = (string) $body['message'];
            } elseif (!empty($body['code'])) {
                $description = (string) $body['code'];
            }
        }
        return 'MAX: ' . $description;
    }

    return '';
}

/**
 * Sends one Telegram message. Returns an empty string on success or a stored error text.
 */
function pt_notify_telegram(WP_Post $order, string $message): string
{
    $token = pt_order_setting('pt_tg_bot_token');
    $chat_id = pt_order_setting('pt_tg_chat_id');
    if ($token === '' || $chat_id === '') {
        return pt_order_copy('notice_ead5b15954');
    }

    $response = wp_remote_post('https://api.telegram.org/bot' . $token . '/sendMessage', [
        'timeout' => 15,
        'body' => [
            'chat_id' => $chat_id,
            'text' => $message,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => 'true',
        ],
    ]);

    if (is_wp_error($response)) {
        return 'Telegram: ' . $response->get_error_message();
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    $body = json_decode((string) wp_remote_retrieve_body($response), true);
    if ($code < 200 || $code >= 300 || empty($body['ok'])) {
        $description = is_array($body) && !empty($body['description']) ? (string) $body['description'] : 'HTTP ' . $code;
        return 'Telegram: ' . $description;
    }

    return '';
}

/* ---------- admin list ---------- */

add_filter('manage_pt_order_posts_columns', function ($columns) {
    return [
        'cb' => $columns['cb'] ?? '<input type="checkbox" />',
        'title' => pt_order_copy('notice_ca87acdc9c'),
        'pt_when' => pt_order_copy('notice_0011621b7a'),
        'pt_phone' => pt_order_copy('notice_87ec4b495b'),
        'pt_route' => pt_order_copy('notice_b765f32584'),
        'pt_price' => pt_order_copy('notice_367e2792c1'),
        'pt_status' => pt_order_copy('notice_f7f293b5c5'),
        'pt_notify' => pt_order_copy('notice_3a42cfebfe'),
    ];
});

add_action('manage_pt_order_posts_custom_column', function ($column, $post_id) {
    $post_id = (int) $post_id;
    if ($column === 'pt_when') {
        $value = (string) get_post_meta($post_id, 'pt_when', true);
        echo $value !== '' ? esc_html($value) : '—';
    } elseif ($column === 'pt_phone') {
        $phone = (string) get_post_meta($post_id, 'pt_phone', true);
        if ($phone === '') {
            echo '—';
            return;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        echo '<a href="tel:' . esc_attr($digits) . '">' . esc_html(pt_format_phone((string) $digits)) . '</a>';
    } elseif ($column === 'pt_route') {
        echo esc_html((string) get_post_meta($post_id, 'pt_from', true)) . ' → ' . esc_html((string) get_post_meta($post_id, 'pt_to', true));
    } elseif ($column === 'pt_price') {
        $price = (string) get_post_meta($post_id, 'pt_price', true);
        echo esc_html(is_numeric($price) ? number_format((float) $price, 0, '', ' ') . ' ₽' : $price);
    } elseif ($column === 'pt_status') {
        $status = (string) get_post_meta($post_id, 'pt_status', true);
        $statuses = pt_order_statuses();
        echo esc_html($statuses[$status] ?? $status);
    } elseif ($column === 'pt_notify') {
        $error = (string) get_post_meta($post_id, '_pt_notify_error', true);
        $notified = (string) get_post_meta($post_id, '_pt_notified_at', true);
        if ($error !== '') {
            echo '<span style="color:#b32d2e">Ошибка: ' . esc_html($error) . '</span>';
        } elseif ($notified !== '') {
            echo pt_order_copy('notice_add0be7985');
        } else {
            echo '—';
        }
    }
}, 10, 2);

add_filter('manage_edit-pt_order_sortable_columns', function ($columns) {
    $columns['pt_when'] = 'pt_when';
    return $columns;
});

add_action('restrict_manage_posts', function ($post_type) {
    if ($post_type !== 'pt_order') {
        return;
    }
    $current = isset($_GET['pt_status']) ? sanitize_key(wp_unslash((string) $_GET['pt_status'])) : '';
    echo '<select name="pt_status">';
    echo '<option value="">Все статусы</option>';
    foreach (pt_order_statuses() as $value => $label) {
        echo '<option value="' . esc_attr($value) . '"' . selected($current, $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
});

add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'pt_order') {
        return;
    }

    if ($query->get('orderby') === 'pt_when') {
        $query->set('meta_key', 'pt_when');
        $query->set('orderby', 'meta_value');
    }

    $status = isset($_GET['pt_status']) ? sanitize_key(wp_unslash((string) $_GET['pt_status'])) : '';
    if ($status !== '' && isset(pt_order_statuses()[$status])) {
        $query->set('meta_query', [
            [
                'key' => 'pt_status',
                'value' => $status,
                'compare' => '=',
            ],
        ]);
    }
});
