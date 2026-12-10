<?php
/**
 * SEO acceptance checks on the server-rendered HTML.
 */
require __DIR__ . '/theme-fixture.php';
require PT_CORE_PATH . 'includes/calc.php';
require PT_CORE_PATH . 'includes/site-data.php';
require PT_CORE_PATH . 'includes/route-pages.php';
require PT_CORE_PATH . 'includes/seo.php';
require dirname(__DIR__) . '/wordpress/themes/protransfer/landing/helpers.php';

function seo_meta(string $html, string $name): string
{
    if (preg_match('~<meta\s+(?:property|name)="' . preg_quote($name, '~') . '"\s+content="([^"]*)"~i', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    return '';
}

function seo_title(string $html): string
{
    return preg_match('~<title>(.*?)</title>~si', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES, 'UTF-8') : '';
}

function seo_tag_count(string $html, string $tag): int
{
    return preg_match_all('~<' . preg_quote($tag, '~') . '\\b~i', $html);
}

$data = pt_fixture_data();
ob_start();
require dirname(__DIR__) . '/wordpress/themes/protransfer/landing/home.php';
$home = (string) ob_get_clean();

$title = seo_title($home);
$description = seo_meta($home, 'description');
pt_expect($title !== '', 'Home title must not be empty');
pt_expect(mb_strlen($title) <= 60, 'Home title is longer than 60 characters: ' . $title);
pt_expect(mb_strlen($description) >= 120 && mb_strlen($description) <= 170, 'Home description length is outside 120–170: ' . mb_strlen($description));
pt_expect(seo_tag_count($home, 'h1') === 1, 'Home must have exactly one H1');
pt_expect(seo_meta($home, 'og:title') !== '', 'og:title must be present');
pt_expect(seo_meta($home, 'og:url') !== '', 'og:url must be present');
pt_expect(str_contains($home, 'rel="canonical"'), 'Canonical must be present');

preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $home, $blocks);
pt_expect(count($blocks[1]) >= 3, 'Home must embed organization, website and FAQ schema');
foreach ($blocks[1] as $json) {
    $decoded = json_decode($json, true);
    pt_expect(is_array($decoded) && isset($decoded['@type']), 'Every JSON-LD block must parse and have @type');
}

foreach (['такси', 'трансфер', 'Крым', 'цена'] as $word) {
    pt_expect(mb_stripos($home, $word) !== false, 'Home must mention ' . $word);
}

$route = pt_route_page($data, 'yalta', 'kerch');
pt_expect($route !== null, 'Yalta — Kerch route must resolve');
pt_expect(str_contains($route['title'], 'Такси Ялта — Керчь'), 'Route title must contain the query');
pt_expect(mb_strlen($route['title']) <= 60, 'Route title is longer than 60: ' . $route['title']);
pt_expect(str_contains($route['h1'], 'Такси Ялта — Керчь'), 'Route H1 must contain the query');
pt_expect(str_contains($route['meta_description'], 'км'), 'Route description must include distance');
pt_expect($route['price_from'] !== null, 'Route must have a price');

$sitemap = pt_sitemap_xml($data);
pt_expect(substr_count($sitemap, '<url>') >= 40, 'Sitemap must include the curated route pages');
pt_expect(str_contains($sitemap, '/napravleniya/yalta/kerch/'), 'Sitemap must include Yalta — Kerch');

$llms = pt_llms_text($data, true);
pt_expect(str_contains($llms, 'Факты'), 'llms.txt must include facts');
pt_expect(!str_contains($llms, '- Почта:') && !str_contains($llms, '- Адрес:'), 'Empty contacts must not be published');
pt_expect(str_contains($llms, 'Телефон:'), 'llms.txt must include the phone');
pt_expect(str_contains($llms, 'Такси Ялта — Керчь'), 'llms-full.txt must include Yalta — Kerch');

echo "SEO audit: 24 checks passed\n";

$custom_data = $data;
$custom_data['site']['copy']['rt_page_h1'] = 'Маршрут {from} → {to}';
$custom_data['site']['copy']['rt_faq_price_q'] = 'Цена для {from} → {to}?';
$custom_data['site']['copy']['rt_faq_price_a'] = '';
$custom_route = pt_route_page($custom_data, 'yalta', 'kerch');
pt_expect($custom_route['h1'] === 'Маршрут Ялта → Керчь', 'Route heading must use the editable template and substitute points');
pt_expect($custom_route['faq'][0]['q'] === 'Цена для Ялта → Керчь?', 'Route FAQ must use its editable template');
pt_expect($custom_route['faq'][0]['a'] === '', 'An explicitly empty route template must stay empty');
