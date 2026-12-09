<?php
/**
 * Render the homepage to index.html for `npm run dev`.
 *
 * This is a local Vite harness only: it uses the same PHP partials and bundled
 * JSON data, so it does not create a second source of content. The generated
 * file is gitignored.
 */
define('PT_VITE_DEV', true);
require __DIR__ . '/theme-fixture.php';
require PT_CORE_PATH . 'includes/calc.php';
require PT_CORE_PATH . 'includes/site-data.php';
require PT_CORE_PATH . 'includes/route-pages.php';
require PT_CORE_PATH . 'includes/seo.php';
require dirname(__DIR__) . '/wordpress/themes/protransfer/landing/helpers.php';

$data = pt_fixture_data();
ob_start();
require dirname(__DIR__) . '/wordpress/themes/protransfer/landing/home.php';
$html = (string) ob_get_clean();
file_put_contents(dirname(__DIR__) . '/index.html', $html);
echo "Rendered index.html for Vite dev (" . strlen($html) . " bytes)\n";
