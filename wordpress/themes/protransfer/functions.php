<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', function () {
    // The landing owns the document title and metadata in PHP templates.
    remove_theme_support('title-tag');
});

add_action('wp_head', function () {
    remove_action('wp_head', '_wp_render_title_tag', 1);
}, 0);

/**
 * Landing routes: homepage, legal documents, route hub and route pages.
 */
function pt_is_landing_request(): bool
{
    return is_front_page() || (bool) get_query_var('pt_route_hub') || (bool) get_query_var('pt_route_from');
}

add_action('init', function () {
    add_rewrite_rule('^napravleniya/?$', 'index.php?pt_route_hub=1', 'top');
    add_rewrite_rule('^napravleniya/([^/]+)/([^/]+)/?$', 'index.php?pt_route_from=$matches[1]&pt_route_to=$matches[2]', 'top');
});

add_action('init', function () {
    add_rewrite_rule('^sitemap\.xml/?$', 'index.php?pt_sitemap=1', 'top');
    add_rewrite_rule('^llms\.txt/?$', 'index.php?pt_llms=1', 'top');
    add_rewrite_rule('^llms-full\.txt/?$', 'index.php?pt_llms_full=1', 'top');
});

add_filter('redirect_canonical', function ($redirect_url, $requested_url) {
    if (get_query_var('pt_sitemap') || get_query_var('pt_llms') || get_query_var('pt_llms_full')) {
        return false;
    }
    return $redirect_url;
}, 10, 2);

add_filter('query_vars', function (array $vars): array {
    $vars[] = 'pt_route_hub';
    $vars[] = 'pt_route_from';
    $vars[] = 'pt_route_to';
    $vars[] = 'pt_sitemap';
    $vars[] = 'pt_llms';
    $vars[] = 'pt_llms_full';
    return $vars;
});

add_action('template_redirect', function () {
    if (!function_exists('pt_site_payload')) {
        return;
    }
    if (get_query_var('pt_sitemap')) {
        status_header(200);
        header('Content-Type: application/xml; charset=utf-8');
        echo pt_sitemap_xml(pt_site_payload());
        exit;
    }
    if (get_query_var('pt_llms') || get_query_var('pt_llms_full')) {
        status_header(200);
        header('Content-Type: text/plain; charset=utf-8');
        echo pt_llms_text(pt_site_payload(), (bool) get_query_var('pt_llms_full'));
        exit;
    }
});

add_filter('robots_txt', function (string $output, bool $public): string {
    if (function_exists('wp_get_environment_type') && wp_get_environment_type() === 'staging') {
        return "User-agent: *\nDisallow: /\n";
    }
    $lines = [
        'User-agent: *',
        'Allow: /',
        'Disallow: /wp-admin/',
        'Allow: /wp-admin/admin-ajax.php',
        '',
        'Sitemap: ' . home_url('/sitemap.xml'),
            '',
    ];
    return implode("\n", $lines);
}, 20, 2);

add_filter('template_include', function (string $template): string {
    if (get_query_var('pt_route_hub')) {
        return __DIR__ . '/hub-routes.php';
    }
    if (get_query_var('pt_route_from')) {
        return __DIR__ . '/route.php';
    }
    return $template;
});

add_action('after_switch_theme', function () {
    flush_rewrite_rules();
});

add_action('init', function () {
    $version = '2026-12-09-2';
    if (get_option('pt_rewrite_version') !== $version) {
        flush_rewrite_rules(false);
        update_option('pt_rewrite_version', $version);
    }
}, 99);

/**
 * Vite manifest for the built landing assets.
 */
function pt_landing_manifest(): array
{
    foreach ([__DIR__ . '/assets/.vite/manifest.json', __DIR__ . '/assets/manifest.json'] as $path) {
        if (is_readable($path)) {
            $data = json_decode((string) file_get_contents($path), true);
            if (is_array($data)) {
                return $data;
            }
        }
    }
    return [];
}

function pt_enqueue_landing_assets(): void
{
    if (!pt_is_landing_request() && !isset($_GET['pt_legal'])) {
        return;
    }

    $base = get_stylesheet_directory_uri() . '/assets/';
    $manifest = pt_landing_manifest();
    $entry = $manifest['src/main.js'] ?? null;

    if (is_array($entry)) {
        foreach (($entry['css'] ?? []) as $css) {
            wp_enqueue_style('pt-landing', $base . ltrim((string) $css, '/'), [], null);
        }
        if (!empty($entry['file'])) {
            wp_enqueue_script_module('pt-landing', $base . ltrim((string) $entry['file'], '/'), [], null);
        }
        return;
    }

    // Local Vite server, enabled explicitly in wp-config.php.
    if (defined('PT_VITE_DEV') && PT_VITE_DEV) {
        wp_enqueue_script_module('pt-vite-client', 'http://localhost:5173/@vite/client', [], null);
        wp_enqueue_script_module('pt-landing', 'http://localhost:5173/src/main.js', [], null);
    }
}

add_action('wp_enqueue_scripts', function () {
    pt_enqueue_landing_assets();
}, 20);

add_action('wp_enqueue_scripts', function () {
    if (!pt_is_landing_request() && !isset($_GET['pt_legal'])) {
        return;
    }
    wp_dequeue_style('generate-child');
    wp_dequeue_style('generate-style');
}, 100);
