<?php
define('ABSPATH', __DIR__);
define('PT_CORE_PATH', dirname(__DIR__) . '/wordpress/plugins/pt-core/');
function metadata_exists($type, $id, $key) { return $key === '_pt_copy_hero_title'; }
function carbon_get_post_meta($id, $key) { return ''; }
function get_bloginfo($key) { return 'Fallback'; }
function expect($condition, $message) { if (!$condition) { fwrite(STDERR, $message . "\n"); exit(1); } }
require PT_CORE_PATH . 'includes/landing-content.php';
$copy = pt_landing_copy(1);
expect($copy['hero_title'] === '', 'Explicitly cleared content must stay empty');
expect($copy['hero_accent'] === 'просто', 'Uninitialized fields must use schema defaults');
$seo = pt_landing_seo(1);
expect(str_contains($seo['title'], 'Fallback') && str_contains($seo['title'], 'такси'), 'SEO title falls back to the blog name and landing topic');
echo "Landing content: 3 checks passed\n";
