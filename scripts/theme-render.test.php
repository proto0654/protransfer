<?php
/**
 * Server-rendered landing checks: content must be present in HTML before JS.
 */
require __DIR__ . '/theme-fixture.php';
require PT_CORE_PATH . 'includes/calc.php';
require PT_CORE_PATH . 'includes/site-data.php';
require PT_CORE_PATH . 'includes/route-pages.php';
require PT_CORE_PATH . 'includes/seo.php';
require dirname(__DIR__) . '/wordpress/themes/protransfer/landing/helpers.php';

$data = pt_fixture_data();

ob_start();
require dirname(__DIR__) . '/wordpress/themes/protransfer/landing/home.php';
$home = (string) ob_get_clean();

pt_expect(str_contains($home, '<h1'), 'Home must have an H1');
pt_expect(str_contains($home, 'id="reviews"') && str_contains($home, 'Нас рекомендуют друзьям'), 'Published reviews must render on the landing');
pt_expect(str_contains($home, 'Татьяна') && str_contains($home, 'Летели с задержкой на два часа'), 'Review cards must be in HTML');
pt_expect(!str_contains($home, 'ABSPATH') && !str_contains($home, 'defined('), 'Template guard code must never leak into HTML');
pt_expect(!str_contains($home, 'mailto:') && !str_contains($home, 'Симферополь, ул. Севастопольская'), 'Empty contacts must not render');
pt_expect(str_contains($home, 'Такси и трансфер по Крыму'), 'Hero copy must be rendered');
pt_expect(str_contains($home, 'Эконом') && str_contains($home, 'Бизнес+'), 'All tariffs must be in HTML');
pt_expect(str_contains($home, 'Аэропорт Сочи') && str_contains($home, 'Красная Поляна'), 'Popular routes must be in HTML');
pt_expect(str_contains($home, 'Моего маршрута нет в списке'), 'FAQ must be in HTML');
pt_expect(str_contains($home, 'application/ld+json'), 'JSON-LD must be rendered');
pt_expect(str_contains($home, '<link rel="canonical"'), 'Canonical must be rendered');

foreach ([
    'x-for="item in site.advantages"',
    'x-for="t in tariffs"',
    'x-for="r in popularRoutes"',
    'x-for="(step, index) in site.steps"',
    'x-for="service in site.services"',
    'x-for="review in reviews"',
    'x-for="item in faq"',
    'x-for="stat in site.stats"',
] as $forbidden) {
    pt_expect(!str_contains($home, $forbidden), 'Content loop still client-rendered: ' . $forbidden);
}

// Reviews stay optional: an empty editor list must hide the section and its links.
$saved_data = $data;
$data['reviews'] = [];
$data['site']['rating'] = 0;
$data['site']['reviewsCount'] = 0;
ob_start();
require dirname(__DIR__) . '/wordpress/themes/protransfer/landing/home.php';
$home_without_reviews = (string) ob_get_clean();
pt_expect(!str_contains($home_without_reviews, 'id="reviews"') && !str_contains($home_without_reviews, '#reviews'), 'Empty review data must not render a misleading section or links');
$data = $saved_data;

// Route page: sip-rail → yalta is a curated pair.
$GLOBALS['pt_is_front'] = false;
$data = pt_fixture_data();
$GLOBALS['pt_query_vars'] = ['pt_route_from' => 'sip-rail', 'pt_route_to' => 'yalta'];
$GLOBALS['pt_redirect'] = null;
ob_start();
require dirname(__DIR__) . '/wordpress/themes/protransfer/route.php';
$route = (string) ob_get_clean();

pt_expect($GLOBALS['pt_redirect'] === null, 'Canonical pair must not redirect');
pt_expect(str_contains($route, 'Такси ЖД вокзал Симферополь — Ялта'), 'Route H1 must be rendered');
pt_expect(str_contains($route, 'Цены по тарифам'), 'Route price table must be rendered');
pt_expect(str_contains($route, 'Сколько ехать по маршруту ЖД вокзал Симферополь — Ялта'), 'Route FAQ must be rendered');
pt_expect(str_contains($route, '"@type":"Service"'), 'Route Service schema must be rendered');
pt_expect(str_contains($route, '"@type":"Offer"'), 'Route offers must be rendered');
pt_expect(str_contains($route, '<link rel="canonical"'), 'Route canonical must be rendered');
pt_expect(str_contains($route, 'Обратный маршрут:'), 'Reverse route must be visible');
$_GET['reverse'] = '1';
ob_start();
require dirname(__DIR__) . '/wordpress/themes/protransfer/route.php';
$reversed = (string) ob_get_clean();
unset($_GET['reverse']);
pt_expect(str_contains($reversed, '?from=yalta&amp;to=sip-rail#calculator'), 'Reverse selection must reach calculator');

$GLOBALS['pt_query_vars'] = ['pt_route_from' => 'yalta', 'pt_route_to' => 'sip-rail'];
$GLOBALS['pt_redirect'] = null;
try {
    ob_start();
    require dirname(__DIR__) . '/wordpress/themes/protransfer/route.php';
} catch (RuntimeException $e) {
    ob_end_clean();
}
pt_expect(($GLOBALS['pt_redirect']['status'] ?? 0) === 301, 'Reverse direction must redirect to the canonical pair');

$GLOBALS['pt_query_vars'] = ['pt_route_hub' => 1];
ob_start();
require dirname(__DIR__) . '/wordpress/themes/protransfer/hub-routes.php';
$hub = (string) ob_get_clean();
pt_expect(str_contains($hub, 'Трансферы по Крыму и Югу России'), 'Hub H1 must be rendered');
pt_expect(str_contains($hub, '/napravleniya/sip-rail/yalta/'), 'Hub must link route pages');

$sitemap = pt_sitemap_xml($data);
pt_expect(str_contains($sitemap, '<urlset'), 'Sitemap must be XML');
pt_expect(str_contains($sitemap, '/napravleniya/sip-rail/yalta/'), 'Sitemap must include route pages');
pt_expect(str_contains($sitemap, '/napravleniya/yalta/kerch/'), 'Sitemap must include Yalta — Kerch');

$llms = pt_llms_text($data, true);
pt_expect(str_contains($llms, '# Про Трансфер'), 'llms.txt must start with the brand');
pt_expect(str_contains($llms, 'Ялта — Керчь'), 'llms.txt must list Yalta — Kerch');
pt_expect(str_contains($llms, 'Цена:'), 'llms-full.txt must include prices');

echo "Theme render: 29 checks passed\n";
