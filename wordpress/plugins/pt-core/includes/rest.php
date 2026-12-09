<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route('pt/v1', '/bootstrap', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => 'pt_rest_bootstrap',
    ]);

    register_rest_route('pt/v1', '/quote', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'pt_rest_quote',
        'args' => [
            'from' => ['required' => true, 'type' => 'string'],
            'to' => ['required' => true, 'type' => 'string'],
            'tariff' => ['required' => true, 'type' => 'string'],
            'round_trip' => ['required' => false, 'type' => 'boolean', 'default' => false],
            'extra_stop' => ['required' => false, 'type' => 'boolean', 'default' => false],
            'child_seat' => ['required' => false, 'type' => 'boolean', 'default' => false],
            'crossing_mode' => ['required' => false, 'type' => 'string', 'default' => ''],
            'distance_km' => ['required' => false, 'type' => 'number'],
            'legs' => ['required' => false, 'type' => 'array', 'default' => []],
        ],
    ]);

    register_rest_route('pt/v1', '/order', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => 'pt_rest_order',
    ]);
});

function pt_rest_bootstrap(): WP_REST_Response
{
    return new WP_REST_Response(pt_site_payload(), 200);
}

function pt_rest_quote(WP_REST_Request $request): WP_REST_Response|WP_Error
{
    $from_post = pt_point_by_slug((string) $request['from']);
    $to_post = pt_point_by_slug((string) $request['to']);
    $tariff_post = pt_tariff_by_slug((string) $request['tariff']);

    if (!$from_post || !$to_post || !$tariff_post) {
        return new WP_Error('pt_not_found', 'Точка или тариф не найдены', ['status' => 404]);
    }

    $legs_km = [];
    $legs = $request['legs'];
    // Older quote clients sent only the distances in travel order.
    if (is_array($legs) && !array_filter($legs, static fn ($leg) => is_array($leg) && (isset($leg['from']) || isset($leg['to'])))) {
        foreach ($legs as $leg) {
            if (is_array($leg) && isset($leg['km']) && is_numeric($leg['km']) && (float) $leg['km'] > 0) {
                $legs_km[] = (float) $leg['km'];
            }
        }
    }

    $quote = pt_calculate_quote(
        pt_point_payload($from_post),
        pt_point_payload($to_post),
        pt_tariff_payload($tariff_post),
        [
            'round_trip' => (bool) $request['round_trip'],
            'extra_stop' => (bool) $request['extra_stop'],
            'child_seat' => (bool) $request['child_seat'],
            'crossing_mode' => (string) $request['crossing_mode'],
            'distance_km' => $request['distance_km'],
            'legs' => $legs,
            'legs_km' => $legs_km,
        ]
    );

    return new WP_REST_Response($quote, 200);
}

function pt_rest_order(WP_REST_Request $request): WP_REST_Response|WP_Error
{
    $input = $request->get_json_params();
    if (!is_array($input)) {
        $input = $request->get_params();
    }
    if (!is_array($input)) {
        return new WP_Error('pt_order_invalid', 'Не удалось прочитать данные заявки', ['status' => 400]);
    }

    $order = pt_create_order($input);
    if (is_wp_error($order)) {
        return $order;
    }

    return new WP_REST_Response([
        'id' => $order['id'],
        'number' => $order['number'],
        'total_label' => $order['total_label'],
    ], 201);
}
