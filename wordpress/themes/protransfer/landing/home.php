<?php
/**
 * Homepage template.
 *
 * @var array $data
 */
if (!defined('ABSPATH')) {
    exit;
}

$site = $data['site'];
$copy = $site['copy'];
$bootstrap = $data;
$meta = [
    'title' => pt_seo_title($site, (string) ($site['brand'] ?? '')),
    'description' => pt_seo_description($site),
    'canonical' => home_url('/'),
    'og_type' => 'website',
    'social_home' => true,
    'robots' => 'index,follow',
    'schema' => [
        pt_schema_organization($site),
        pt_schema_website($site),
        pt_schema_faq_page($data['faq'] ?? []),
    ],
];
$is_home = true;
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/header.php';
?>
<main id="main">
  <?php
  require __DIR__ . '/partials/hero.php';
  require __DIR__ . '/partials/calculator.php';
  require __DIR__ . '/partials/advantages.php';
  require __DIR__ . '/partials/tariffs.php';
  require __DIR__ . '/partials/routes.php';
  require __DIR__ . '/partials/how.php';
  require __DIR__ . '/partials/services.php';
  if (!empty($data['reviews'])) require __DIR__ . '/partials/reviews.php';
  require __DIR__ . '/partials/faq.php';
  require __DIR__ . '/partials/contacts.php';
  ?>
</main>
<?php
require __DIR__ . '/partials/footer.php';
require __DIR__ . '/partials/icons.php';
wp_footer();
?>
  </body>
</html>
