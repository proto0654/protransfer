<?php
define('ABSPATH', __DIR__);
$actions = [];
$filters = [];
$styles = [];
$modules = [];
$dequeued = [];
$frontPage = false;
$queryVars = [];
function add_action($hook, $callback, $priority = 10) { global $actions; $actions[$hook][$priority] = $callback; }
function add_filter($hook, $callback, $priority = 10) { global $filters; $filters[$hook][$priority] = $callback; }
function remove_theme_support($feature) {}
function add_rewrite_rule($regex, $query, $position = 'bottom') {}
function flush_rewrite_rules() {}
function is_front_page() { global $frontPage; return $frontPage; }
function get_query_var($key) { global $queryVars; return $queryVars[$key] ?? ''; }
function get_template_directory_uri() { return 'https://example.test/wp-content/themes/protransfer'; }
function get_template_directory() { return __DIR__; }
function get_stylesheet_directory_uri() { return 'https://example.test/wp-content/themes/protransfer'; }
function get_stylesheet_directory() { return __DIR__; }
function wp_enqueue_style($handle, $src = '', $deps = [], $version = null) { global $styles; $styles[$handle] = $src; }
function wp_enqueue_script_module($handle, $src = '', $deps = [], $version = null) { global $modules; $modules[$handle] = $src; }
function wp_dequeue_style($handle) { global $dequeued; $dequeued[] = $handle; }
function expect($condition, $message) { if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); } }

$fixture = sys_get_temp_dir() . '/pt-theme-test-' . bin2hex(random_bytes(6));
mkdir($fixture, 0777, true);
mkdir($fixture . '/assets/.vite', 0777, true);
file_put_contents($fixture . '/assets/.vite/manifest.json', json_encode([
    'src/main.js' => ['file' => 'assets/main-test.js', 'css' => ['assets/main-test.css'], 'isEntry' => true],
]));
copy(dirname(__DIR__) . '/wordpress/themes/protransfer/functions.php', $fixture . '/functions.php');
require $fixture . '/functions.php';

$enqueue = $actions['wp_enqueue_scripts'][20] ?? null;
$dequeue = $actions['wp_enqueue_scripts'][100] ?? null;
expect(is_callable($enqueue) && is_callable($dequeue), 'Landing asset hooks must be registered');

$enqueue();
$dequeue();
expect($styles === [] && $modules === [] && $dequeued === [], 'Other pages must keep the theme assets');

$frontPage = true;
$enqueue();
$dequeue();
expect($styles['pt-landing'] === 'https://example.test/wp-content/themes/protransfer/assets/assets/main-test.css', 'Manifest CSS must be enqueued');
expect($modules['pt-landing'] === 'https://example.test/wp-content/themes/protransfer/assets/assets/main-test.js', 'Manifest JS must be enqueued');
expect($dequeued === ['generate-child', 'generate-style'], 'GeneratePress styles must be removed on the landing');

$styles = [];
$modules = [];
$dequeued = [];
$frontPage = false;
$queryVars = ['pt_route_from' => 'sip-air'];
$enqueue();
expect(isset($modules['pt-landing']), 'Route pages must enqueue the landing assets');

$styles = [];
$modules = [];
$queryVars = [];
$enqueue();
expect($styles === [] && $modules === [], 'Unknown pages must not enqueue the landing assets');

unlink($fixture . '/assets/.vite/manifest.json');
unlink($fixture . '/functions.php');
rmdir($fixture . '/assets/.vite');
rmdir($fixture . '/assets');
rmdir($fixture);
echo "Theme enqueue: 6 checks passed\n";
