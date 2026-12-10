<?php
define('ABSPATH', __DIR__);
define('PT_CORE_PATH', dirname(__DIR__) . '/wordpress/plugins/pt-core/');
class WP_Post { public function __construct(public int $ID) {} }
function get_post_thumbnail_id($post) { return $GLOBALS['thumbnail'] ?? 0; }
function carbon_get_post_meta($id, $key) { return 12; }
function wp_get_attachment_image_url($id, $size) { return 'https://example.test/' . $id . '-' . $size; }
function wp_get_attachment_url($id) { return 'https://example.test/' . $id; }
require PT_CORE_PATH . 'includes/calc.php';
$post = new WP_Post(1);
$GLOBALS['thumbnail'] = 27;
if (pt_tariff_photo_url($post) !== 'https://example.test/27-large') throw new RuntimeException('Featured image must drive the tariff photo');
$GLOBALS['thumbnail'] = 0;
if (pt_tariff_photo_url($post) !== '') throw new RuntimeException('Removing featured image must not reveal a legacy photo');
echo "Tariff featured image: 2 checks passed\n";
