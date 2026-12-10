<?php
/**
 * SEO metadata and JSON-LD builders shared by server-rendered pages.
 */
if (!defined('ABSPATH')) {
    exit;
}

function pt_seo_title(array $site, string $fallback = ''): string
{
    $title = trim((string) ($site['seo']['title'] ?? ''));
    if ($title === '') {
        $title = trim((string) ($site['brand'] ?? ''));
    }
    return $title !== '' ? $title : $fallback;
}

function pt_seo_description(array $site): string
{
    $description = trim((string) ($site['seo']['description'] ?? ''));
    return $description !== '' ? $description : (string) ($site['tagline'] ?? '');
}

function pt_seo_canonical(string $path = '/'): string
{
    return home_url($path);
}

function pt_json_ld(array $value): string
{
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    return (string) wp_json_encode($value, $flags);
}

function pt_schema_organization(array $site): array
{
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'TaxiService',
        '@id' => home_url('/#organization'),
        'name' => (string) ($site['brand'] ?? ''),
        'description' => pt_seo_description($site),
        'url' => home_url('/'),
        'telephone' => (string) ($site['phone'] ?? ''),
    ];
    foreach (['priceRange' => 'seo_price_range', 'openingHours' => 'seo_opening_hours'] as $property => $key) {
        $value = trim((string) ($site['copy'][$key] ?? ''));
        if ($value !== '') $schema[$property] = $value;
    }
    $areas = array_values(array_filter(array_map('trim', explode(',', (string) ($site['copy']['seo_areas'] ?? ''))), 'strlen'));
    if ($areas) $schema['areaServed'] = $areas;
    if (!empty($site['email'])) {
        $schema['email'] = (string) $site['email'];
    }
    if (!empty($site['address'])) {
        $schema['address'] = ['@type' => 'PostalAddress', 'streetAddress' => (string) $site['address'], 'addressCountry' => 'RU'];
    }
    if (!empty($site['telegram']) || !empty($site['max'])) {
        $schema['sameAs'] = array_values(array_filter([
            !empty($site['telegram']) ? 'https://t.me/' . ltrim((string) $site['telegram'], '@') : '',
            !empty($site['max']) ? (string) $site['max'] : '',
        ]));
    }
    return $schema;
}

function pt_schema_website(array $site): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => home_url('/#website'),
        'url' => home_url('/'),
        'name' => (string) ($site['brand'] ?? ''),
        'inLanguage' => 'ru-RU',
        'publisher' => ['@id' => home_url('/#organization')],
    ];
}

function pt_schema_faq_page(array $faq): ?array
{
    $items = [];
    foreach ($faq as $item) {
        $question = trim((string) ($item['q'] ?? ''));
        $answer = trim(strip_tags((string) ($item['a'] ?? '')));
        if ($question === '' || $answer === '') {
            continue;
        }
        $items[] = [
            '@type' => 'Question',
            'name' => $question,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
        ];
    }
    if (!$items) {
        return null;
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $items,
    ];
}

function pt_schema_breadcrumbs(array $items): array
{
    $list = [];
    foreach (array_values($items) as $index => $item) {
        $list[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => (string) ($item['name'] ?? ''),
            'item' => (string) ($item['url'] ?? ''),
        ];
    }
    return [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list,
    ];
}

/**
 * Service + offers for a route page. Prices are the same server-side quotes
 * used by the visible table.
 */
function pt_schema_route(array $route): array
{
    $offers = [];
    foreach (($route['tariffs'] ?? []) as $row) {
        $price = $row['price'] ?? null;
        if ($price === null) {
            continue;
        }
        $offers[] = [
            '@type' => 'Offer',
            'name' => (string) ($row['name'] ?? ''),
            'price' => (string) (int) $price,
            'priceCurrency' => 'RUB',
            'url' => (string) ($route['url'] ?? ''),
        ];
    }

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => (string) ($route['h1'] ?? ''),
        'serviceType' => (string) ($route['service_type'] ?? ''),
        'provider' => ['@id' => home_url('/#organization')],
        'areaServed' => [(string) ($route['from_name'] ?? ''), (string) ($route['to_name'] ?? '')],
        'url' => (string) ($route['url'] ?? ''),
    ];
    if (!empty($route['description'])) {
        $schema['description'] = (string) $route['description'];
    }
    if ($offers) {
        $schema['offers'] = $offers;
    }
    return $schema;
}

function pt_sitemap_xml(array $data): string
{
    $urls = [
        ['loc' => home_url('/'), 'priority' => '1.0'],
        ['loc' => home_url('/napravleniya/'), 'priority' => '0.8'],
    ];
    foreach (pt_route_pairs($data) as $pair) {
        $urls[] = ['loc' => pt_route_href($pair['from'], $pair['to']), 'priority' => '0.7'];
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $url) {
        $xml .= '  <url><loc>' . esc_url($url['loc']) . '</loc><changefreq>weekly</changefreq><priority>' . $url['priority'] . '</priority></url>' . "\n";
    }
    $xml .= '</urlset>' . "\n";
    return $xml;
}

/**
 * Compact llms.txt. The full variant lists every route with its prices so an
 * agent can answer without rendering the page.
 */
function pt_llms_text(array $data, bool $full = false): string
{
    $site = $data['site'];
    $brand = (string) ($site['brand'] ?? '');
    $text = static fn (string $key): string => (string) ($site['copy'][$key] ?? '');
    $lines = [
        '# ' . $brand,
        '',
        '> ' . pt_seo_description($site),
        '',
        '## ' . $text('llm_facts'),
        '- ' . $text('llm_phone') . ': ' . (string) ($site['phone'] ?? ''),
        ...(!empty($site['email']) ? ['- ' . $text('llm_email') . ': ' . (string) $site['email']] : []),
        ...(!empty($site['address']) ? ['- ' . $text('llm_address') . ': ' . (string) $site['address']] : []),
        '- ' . $text('llm_hours') . ': ' . (string) ($site['hours'] ?? ''),
        '- ' . $text('llm_area') . ': ' . pt_copy_text($site, 'service_area'),
        '- ' . $text('llm_payment') . ': ' . implode(', ', $site['payments'] ?? []),
        '',
        '## ' . $text('llm_pages'),
        '- [' . $text('route_text_ffddd31c12') . '](' . home_url('/') . ')',
        '- [' . $text('route_text_01dd683071') . '](' . home_url('/napravleniya/') . ')',
    ];
    foreach (pt_route_pairs($data) as $pair) {
        $lines[] = '- [' . $pair['from_name'] . ' — ' . $pair['to_name'] . '](' . pt_route_href($pair['from'], $pair['to']) . ')';
    }
    $lines[] = '';

    if ($full) {
        $lines[] = '## ' . $text('llm_routes');
        $lines[] = '';
        foreach (pt_route_pairs($data) as $pair) {
            $route = pt_route_page($data, $pair['from'], $pair['to']);
            if (!$route) {
                continue;
            }
            $lines[] = '### ' . $route['h1'];
            $lines[] = '- ' . $text('llm_distance') . ': ' . round($route['km']) . $text('ui_km');
            $lines[] = '- ' . $text('llm_time') . ': ' . ($route['duration'] !== '' ? $route['duration'] : $text('llm_time_unknown'));
            $lines[] = '- ' . $text('llm_price') . ': ' . $route['price_text'];
            foreach ($route['tariffs'] as $row) {
                $lines[] = '- ' . $row['name'] . ': ' . $row['price_label'];
            }
            $lines[] = '';
        }
    }

    return implode("\n", $lines) . "\n";
}

function pt_copy_text(array $site, string $key): string
{
    return (string) ($site['copy'][$key] ?? '');
}
