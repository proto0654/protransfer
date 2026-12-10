<?php
/**
 * Legal documents page, served as /?pt_legal=1.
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
    'title' => pt_copy($copy, 'legal_title', 'Документы') . ' — ' . (string) ($site['brand'] ?? ''),
    'description' => str_replace('{brand}', (string) ($site['brand'] ?? ''), pt_copy($copy, 'legal_meta_description')),
    'canonical' => add_query_arg('pt_legal', '1', home_url('/')),
    'og_type' => 'article',
    'robots' => 'noindex,follow',
    'schema' => [],
];
require __DIR__ . '/partials/head.php';
?>
<header class="bg-ink text-white">
  <div class="container-x flex h-16 items-center justify-between gap-4 lg:h-20">
    <a href="<?= pt_url(home_url('/')) ?>" class="flex items-center gap-2.5">
      <span class="grid h-9 w-9 place-items-center rounded-xl bg-accent text-sm font-extrabold text-white"><?= esc_html(pt_copy($copy, 'brand_initials', 'ПТ')) ?></span>
      <span class="text-[14px] font-extrabold uppercase tracking-[0.12em]"><?= esc_html((string) ($site['brand'] ?? '')) ?></span>
    </a>
    <a href="<?= pt_url(home_url('/')) ?>" class="btn btn-light"><?= esc_html(pt_copy($copy, 'legal_back')) ?></a>
  </div>
</header>

<main id="main" class="container-x max-w-3xl py-12 sm:py-16">
  <p class="eyebrow"><span class="h-px w-6 bg-accent"></span><?= esc_html(pt_copy($copy, 'legal_eyebrow')) ?></p>
  <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl"><?= esc_html(pt_copy($copy, 'legal_title', 'Документы')) ?></h1>

  <nav class="mt-8 flex flex-wrap gap-2" aria-label="<?= pt_attr(pt_copy($copy, 'legal_title')) ?>">
    <a href="#privacy" class="chip"><?= esc_html(pt_copy($copy, 'legal_privacy_title')) ?></a>
    <a href="#consent" class="chip"><?= esc_html(pt_copy($copy, 'legal_consent_short')) ?></a>
    <a href="#offer" class="chip"><?= esc_html(pt_copy($copy, 'legal_offer_title')) ?></a>
  </nav>

  <section id="privacy" class="mt-10 scroll-mt-24">
    <h2 class="text-xl font-extrabold"><?= esc_html(pt_copy($copy, 'legal_privacy_title')) ?></h2>
    <div class="mt-3 space-y-3 text-[13px] leading-relaxed text-ink/65"><?= wp_kses_post(pt_copy($copy, 'legal_privacy')) ?></div>
  </section>

  <section id="consent" class="mt-10 scroll-mt-24">
    <h2 class="text-xl font-extrabold"><?= esc_html(pt_copy($copy, 'legal_consent_title')) ?></h2>
    <div class="mt-3 space-y-3 text-[13px] leading-relaxed text-ink/65"><?= wp_kses_post(pt_copy($copy, 'legal_consent')) ?></div>
  </section>

  <section id="offer" class="mt-10 scroll-mt-24">
    <h2 class="text-xl font-extrabold"><?= esc_html(pt_copy($copy, 'legal_offer_title')) ?></h2>
    <div class="mt-3 space-y-3 text-[13px] leading-relaxed text-ink/65"><?= wp_kses_post(pt_copy($copy, 'legal_offer')) ?></div>
  </section>

  <div class="mt-12 border-t border-ink/10 pt-6">
    <a href="<?= pt_url(home_url('/')) ?>" class="btn btn-ink"><?= esc_html(pt_copy($copy, 'legal_return')) ?></a>
  </div>
</main>

<footer class="border-t border-ink/10 py-6">
  <div class="container-x text-[11px] text-ink/35">© <?= esc_html(date('Y')) ?> <?= esc_html((string) ($site['brand'] ?? '')) ?>.</div>
</footer>

<?php require __DIR__ . '/partials/icons.php'; ?>
<?php wp_footer(); ?>
  </body>
</html>
