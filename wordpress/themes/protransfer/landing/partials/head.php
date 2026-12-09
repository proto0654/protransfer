<?php
/**
 * Document head, metadata and JSON-LD.
 *
 * @var array $site
 * @var array $meta
 */
if (!defined('ABSPATH')) {
    exit;
}

$title = (string) ($meta['title'] ?? pt_seo_title($site));
$description = (string) ($meta['description'] ?? pt_seo_description($site));
$canonical = (string) ($meta['canonical'] ?? home_url('/'));
$og_type = (string) ($meta['og_type'] ?? 'website');
$is_social_home = !empty($meta['social_home']);
$og_image = (string) ($is_social_home ? ($site['socialHomeImage'] ?? '') : ($site['socialDefaultImage'] ?? ''));
if ($og_image === '') {
    $og_image = get_stylesheet_directory_uri() . '/assets/social/' . ($is_social_home ? 'home.jpg' : 'routes.jpg');
}
$robots = (string) ($meta['robots'] ?? 'index,follow');
if (function_exists('wp_get_environment_type') && wp_get_environment_type() === 'staging') {
    $robots = 'noindex,nofollow';
}
$schema = is_array($meta['schema'] ?? null) ? $meta['schema'] : [];
$bootstrap = $bootstrap ?? null;
$favicon = get_stylesheet_directory_uri() . '/assets/favicon.svg';
if (!is_readable(get_stylesheet_directory() . '/assets/favicon.svg')) {
    $favicon = home_url('/favicon.svg');
}
?>
<!doctype html>
<html lang="ru">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= esc_html($title) ?></title>
    <meta name="description" content="<?= pt_attr($description) ?>" />
    <meta name="robots" content="<?= pt_attr($robots) ?>" />
    <link rel="canonical" href="<?= pt_url($canonical) ?>" />
    <meta name="theme-color" content="#0B1422" />
    <meta property="og:type" content="<?= pt_attr($og_type) ?>" />
    <meta property="og:locale" content="ru_RU" />
    <meta property="og:site_name" content="<?= pt_attr((string) ($site['brand'] ?? '')) ?>" />
    <meta property="og:title" content="<?= pt_attr($title) ?>" />
    <meta property="og:description" content="<?= pt_attr($description) ?>" />
    <meta property="og:url" content="<?= pt_url($canonical) ?>" />
    <?php if ($og_image !== ''): ?>
      <meta property="og:image" content="<?= pt_url($og_image) ?>" />
      <meta property="og:image:alt" content="<?= pt_attr('Автомобиль на дороге — ' . (string) ($site['brand'] ?? '')) ?>" />
    <?php endif; ?>
    <meta name="twitter:card" content="<?= $og_image !== '' ? 'summary_large_image' : 'summary' ?>" />
    <meta name="twitter:title" content="<?= pt_attr($title) ?>" />
    <meta name="twitter:description" content="<?= pt_attr($description) ?>" />
    <?php if ($og_image !== ''): ?><meta name="twitter:image" content="<?= pt_url($og_image) ?>" /><?php endif; ?>
    <link rel="alternate" type="text/plain" href="<?= pt_url(home_url('/llms.txt')) ?>" title="llms.txt" />
    <link rel="icon" href="<?= pt_url($favicon) ?>" type="image/svg+xml" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <?php foreach ($schema as $item): ?>
      <?php if (is_array($item) && $item): ?>
        <script type="application/ld+json"><?= pt_json_ld($item) ?></script>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if (is_array($bootstrap) && $bootstrap): ?>
      <script id="pt-bootstrap" type="application/json"><?= pt_json_ld($bootstrap) ?></script>
    <?php endif; ?>
    <?php wp_head(); ?>
    <?php if (defined('PT_VITE_DEV') && PT_VITE_DEV): ?>
      <script type="module" src="/src/main.js"></script>
    <?php endif; ?>
  </head>

  <body x-data="app" @keydown.escape.window="closeAll()">
    <?php wp_body_open(); ?>
