<?php
/**
 * Fixture data and WordPress stubs for rendering tests.
 *
 * The tests render the real theme templates with the bundled JSON, so a broken
 * template or a lost content key fails before deployment.
 */
define('ABSPATH', __DIR__);
define('PT_CORE_PATH', dirname(__DIR__) . '/wordpress/plugins/pt-core/');

function esc_html($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_attr($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_url($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_js($value): string { return addslashes((string) $value); }
function wp_kses_post($value): string { return strip_tags((string) $value, '<p><strong><em><a><ul><ol><li><br>'); }
function wp_json_encode($value, int $flags = 0): string { return (string) json_encode($value, $flags); }
function home_url(string $path = ''): string { return 'https://example.test/' . ltrim($path, '/'); }
function add_query_arg(string $key, string $value, string $url): string {
    return $url . (str_contains($url, '?') ? '&' : '?') . rawurlencode($key) . '=' . rawurlencode($value);
}
function get_template_directory(): string { return dirname(__DIR__) . '/wordpress/themes/protransfer'; }
function get_template_directory_uri(): string { return 'https://example.test/wp-content/themes/protransfer'; }
function get_stylesheet_directory(): string { return dirname(__DIR__) . '/wordpress/themes/protransfer'; }
function get_stylesheet_directory_uri(): string { return 'https://example.test/wp-content/themes/protransfer'; }
function sanitize_title(string $value): string { return strtolower(preg_replace('/[^a-z0-9_-]+/i', '-', trim($value))); }
function wp_head(): void {}
function wp_body_open(): void {}
function wp_footer(): void {}
function status_header(int $code): void { $GLOBALS['pt_status'] = $code; }
function get_404_template(): string { return __DIR__ . '/404-fixture.php'; }
function wp_safe_redirect(string $url, int $status = 302): void {
    $GLOBALS['pt_redirect'] = ['url' => $url, 'status' => $status];
    throw new RuntimeException('redirect');
}
function is_front_page(): bool { return (bool) ($GLOBALS['pt_is_front'] ?? true); }
function get_query_var(string $key) { return $GLOBALS['pt_query_vars'][$key] ?? ''; }

function pt_fixture_data(): array
{
    $root = dirname(__DIR__);
    $points = json_decode((string) file_get_contents($root . '/src/data/points.json'), true) ?: [];
    $raw_tariffs = json_decode((string) file_get_contents($root . '/src/data/tariffs.json'), true) ?: [];
    $tariffs = array_map(static fn (array $t): array => [
        'id' => (string) ($t['id'] ?? ''),
        'name' => (string) ($t['name'] ?? ''),
        'photo' => (string) ($t['photo'] ?? ''),
        'seats' => (int) ($t['seats'] ?? 0),
        'bags' => (int) ($t['bags'] ?? 0),
        'cars' => (string) ($t['cars'] ?? ''),
        'description' => (string) ($t['description'] ?? ''),
        'base' => (float) ($t['base'] ?? 0),
        'per_km' => (float) ($t['perKm'] ?? 0),
        'min_price' => (float) ($t['minPrice'] ?? 0),
        'tag' => (string) ($t['tag'] ?? ''),
        'on_request' => (bool) ($t['onRequest'] ?? false),
    ], $raw_tariffs);

    $routes_file = json_decode((string) file_get_contents($root . '/src/data/routes.json'), true) ?: [];
    $overrides = array_map(static function (array $row): array {
        $out = [
            'from' => (string) ($row['from'] ?? ''),
            'to' => (string) ($row['to'] ?? ''),
            'km' => (float) ($row['km'] ?? 0),
        ];
        if (!empty($row['seo'])) {
            $out['seo'] = true;
        }
        if (!empty($row['card'])) {
            $out['card'] = true;
        }
        if (!empty($row['quick'])) {
            $out['quick'] = true;
        }
        if (!empty($row['prices']) && is_array($row['prices'])) {
            $out['prices'] = $row['prices'];
        }
        if (!empty($row['fixedPrices']) && is_array($row['fixedPrices'])) {
            $out['fixedPrices'] = $row['fixedPrices'];
        }
        return $out;
    }, $routes_file['overrides'] ?? []);

    $site = json_decode((string) file_get_contents($root . '/src/data/site.json'), true) ?: [];
    $schema = json_decode((string) file_get_contents($root . '/wordpress/plugins/pt-core/data/content.json'), true) ?: [];
    $site['copy'] = array_map(static fn (array $field) => (string) ($field['default'] ?? ''), $schema);
    $site['seo'] = [
        'title' => 'Про Трансфер — такси и трансферы по Крыму и Югу России',
        'description' => 'Трансфер из аэропорта и вокзала по Крыму и Югу России. Фиксированная цена, встреча с табличкой, оплата водителю без предоплаты.',
    ];
    $site['heroImage'] = '';

    return [
        'site' => $site,
        'points' => $points,
        'tariffs' => $tariffs,
        'routes' => [
            'tariff' => 'economy',
            'popular' => $routes_file['popular'] ?? [],
            'quick' => $routes_file['popular'] ?? [],
            'overrides' => $overrides,
            'crossing' => $routes_file['crossing'] ?? [],
        ],
        'faq' => json_decode((string) file_get_contents($root . '/src/data/faq.json'), true) ?: [],
        'reviews' => json_decode((string) file_get_contents($root . '/src/data/reviews.json'), true) ?: [],
        'calc' => json_decode((string) file_get_contents($root . '/wordpress/plugins/pt-core/data/calc.json'), true) ?: [],
    ];
}

function pt_expect(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . "\n");
        exit(1);
    }
}
