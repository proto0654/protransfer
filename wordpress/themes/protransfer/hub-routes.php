<?php
/**
 * Route hub: /napravleniya/
 */
if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/landing/helpers.php';

$data = $data ?? pt_site_payload();
global $wp_query;
if (is_object($wp_query)) {
    $wp_query->is_404 = false;
}
status_header(200);
$site = $data['site'];
$copy = $site['copy'];
$home = home_url('/');
$pairs = pt_route_pairs($data);

$groups = [];
foreach ($pairs as $pair) {
    $groups[$pair['from_name']][] = $pair;
}
ksort($groups, SORT_STRING);

$bootstrap = $data;
$meta = [
    'title' => pt_copy($copy, 'rt_hub_title') . ' | ' . (string) ($site['brand'] ?? ''),
    'description' => pt_copy($copy, 'rt_hub_description'),
    'canonical' => home_url('/napravleniya/'),
    'og_type' => 'website',
    'robots' => 'index,follow',
    'schema' => [
        pt_schema_organization($site),
        pt_schema_breadcrumbs([
            ['name' => pt_copy($copy, 'route_text_ffddd31c12'), 'url' => $home],
            ['name' => pt_copy($copy, 'route_text_01dd683071'), 'url' => home_url('/napravleniya/')],
        ]),
    ],
];
require __DIR__ . '/landing/partials/head.php';
$is_home = false;
require __DIR__ . '/landing/partials/header.php';
?>
<main id="main" class="pt-24 pb-16 sm:pt-28">
  <div class="container-x">
    <nav class="text-[12px] text-ink/45" aria-label="<?= pt_attr(pt_copy($copy, 'rt_breadcrumbs')) ?>">
      <a href="<?= pt_url($home) ?>" class="hover:text-ink"><?= esc_html(pt_copy($copy, 'route_text_ffddd31c12')) ?></a>
      <span aria-hidden="true"> / </span>
      <span class="text-ink/70"><?= esc_html(pt_copy($copy, 'route_text_01dd683071')) ?></span>
    </nav>

    <div class="mt-6 max-w-3xl">
      <p class="eyebrow"><span class="h-px w-6 bg-accent"></span><?= esc_html(pt_copy($copy, 'route_text_01dd683071')) ?></p>
      <h1 class="mt-3 text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl lg:text-5xl"><?= esc_html(pt_copy($copy, 'route_text_6574dcc002')) ?></h1>
      <p class="mt-5 text-[15px] leading-relaxed text-ink/60">
        <?= esc_html(pt_copy($copy, 'route_text_d4b0f5a23e')) ?>
      </p>
      <div class="mt-6 flex flex-wrap gap-3">
        <a href="<?= pt_url(home_url('/#calculator')) ?>" class="btn btn-accent"><?= esc_html(pt_copy($copy, 'route_text_bc3447008c')) ?></a>
        <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="btn btn-outline"><?= esc_html($site['phone']) ?></a>
      </div>
    </div>

    <div class="mt-12 grid gap-8 lg:grid-cols-2">
      <?php foreach ($groups as $from_name => $items): ?>
        <section class="card p-5 sm:p-6">
          <h2 class="text-lg font-extrabold"><?= esc_html(pt_copy($copy, 'rt_group_from')) ?><?= esc_html($from_name) ?></h2>
          <ul class="mt-4 grid gap-2 text-[13px] sm:grid-cols-2">
            <?php foreach ($items as $pair): ?>
              <li>
                <a href="<?= pt_url(pt_route_href($pair['from'], $pair['to'])) ?>" class="flex items-center justify-between gap-2 rounded-lg px-2 py-2 text-ink/70 transition hover:bg-paper hover:text-accent">
                  <span><?= esc_html($pair['to_name']) ?></span>
                  <?= pt_icon('arrow-right', 'icon h-3.5 w-3.5 shrink-0') ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endforeach; ?>
    </div>
  </div>
</main>
<?php
$hide_booking = true;
require __DIR__ . '/landing/partials/footer.php';
require __DIR__ . '/landing/partials/icons.php';
wp_footer();
?>
  </body>
</html>
