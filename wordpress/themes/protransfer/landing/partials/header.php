<?php
/**
 * Site header and mobile menu.
 *
 * @var array $site
 * @var array $copy
 */
if (!defined('ABSPATH')) {
    exit;
}

$home = home_url('/');
$max = pt_max_href($site);
$is_home = $is_home ?? false;
?>
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[80] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-ink"><?= esc_html(pt_copy($copy, 'skip_to_content')) ?></a>
<header
  class="fixed inset-x-0 top-0 z-50 transition-all duration-300 <?= $is_home ? '' : 'border-b border-white/10 bg-ink/95 shadow-[0_10px_30px_-18px_rgba(0,0,0,.8)] backdrop-blur-md' ?>"
  <?php if ($is_home): ?>:class="scrolled ? 'bg-ink/95 shadow-[0_10px_30px_-18px_rgba(0,0,0,.8)] backdrop-blur-md' : 'bg-transparent'"<?php endif; ?>
>
  <div class="container-x flex h-16 items-center justify-between gap-4 lg:h-20">
    <a href="<?= pt_url($home) ?>" class="flex items-center gap-2.5 text-white" aria-label="<?= pt_attr($site['brand']) ?> — <?= pt_attr(pt_copy($copy, 'ui_home_aria')) ?>">
      <span class="grid h-11 w-14 shrink-0 place-items-center"><?php if (!empty($site['logoImage'])): ?><img src="<?= pt_url($site['logoImage']) ?>" alt="" width="550" height="370" class="h-full w-full object-contain" /><?php else: ?><?= esc_html(pt_copy($copy, 'brand_initials')) ?><?php endif; ?></span>
      <span class="leading-tight">
        <span class="block text-[14px] font-extrabold uppercase tracking-[0.12em]"><?= esc_html($site['brand']) ?></span>
        <span class="block text-[10px] uppercase tracking-[0.16em] text-white/45"><span><?= esc_html(pt_copy($copy, 'brand_region', 'Крым · Юг России')) ?></span></span>
      </span>
    </a>

    <nav class="hidden items-center gap-7 text-[13px] font-semibold text-white/65 lg:flex" aria-label="<?= pt_attr(pt_copy($copy, 'ui_main_nav')) ?>">
      <a href="<?= pt_url($home) ?>#tariffs" class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_tariffs', 'Тарифы')) ?></a>
      <a href="<?= pt_url($home) ?>#routes" class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_routes', 'Направления')) ?></a>
      <a href="<?= pt_url($home) ?>#how" class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_how', 'Как это работает')) ?></a>
      <?php if (!empty($data['reviews'])): ?><a href="<?= pt_url($home) ?>#reviews" class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_reviews', 'Отзывы')) ?></a><?php endif; ?>
      <a href="<?= pt_url($home) ?>#faq" class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_faq_short', 'Вопросы')) ?></a>
    </nav>

    <div class="flex items-center gap-2">
      <a
        href="tel:<?= pt_attr($site['phoneHref']) ?>"
        class="hidden items-center gap-2 text-sm font-bold text-white transition hover:text-accent sm:flex"
      >
        <?= pt_icon('phone', 'icon h-4 w-4') ?>
        <span><?= esc_html($site['phone']) ?></span>
      </a>
      <a href="<?= pt_url($home) ?>#calculator" class="btn btn-accent hidden sm:inline-flex"><?= esc_html(pt_copy($copy, 'header_cta', 'Заказать')) ?></a>
      <button
        type="button"
        class="grid h-10 w-10 place-items-center rounded-xl border border-white/15 text-white lg:hidden"
        @click="mobileOpen = true"
        aria-label="<?= pt_attr(pt_copy($copy, 'ui_open_menu')) ?>"
      >
        <?= pt_icon('menu', 'icon h-5 w-5') ?>
      </button>
    </div>
  </div>
</header>

<!-- mobile menu -->
<div
  x-show="mobileOpen"
  x-cloak
  x-transition.opacity
  class="fixed inset-0 z-[60] bg-ink text-white lg:hidden"
  role="dialog"
  aria-modal="true"
  aria-label="<?= pt_attr(pt_copy($copy, 'ui_menu')) ?>"
>
  <div class="container-x flex h-16 items-center justify-between">
    <span class="text-[14px] font-extrabold uppercase tracking-[0.12em]"><?= esc_html($site['brand']) ?></span>
    <button
      type="button"
      class="grid h-10 w-10 place-items-center rounded-xl border border-white/15"
      @click="mobileOpen = false"
      aria-label="<?= pt_attr(pt_copy($copy, 'ui_close_menu')) ?>"
    >
      <?= pt_icon('close', 'icon h-5 w-5') ?>
    </button>
  </div>
  <nav class="container-x mt-6 flex flex-col gap-1 text-2xl font-extrabold" aria-label="<?= pt_attr(pt_copy($copy, 'ui_mobile_nav')) ?>">
    <a href="<?= pt_url($home) ?>#calculator" @click="mobileOpen = false" class="border-b border-white/10 py-4"><?= esc_html(pt_copy($copy, 'nav_calculate', 'Рассчитать поездку')) ?></a>
    <a href="<?= pt_url($home) ?>#tariffs" @click="mobileOpen = false" class="border-b border-white/10 py-4"><?= esc_html(pt_copy($copy, 'nav_tariffs', 'Тарифы')) ?></a>
    <a href="<?= pt_url($home) ?>#routes" @click="mobileOpen = false" class="border-b border-white/10 py-4"><?= esc_html(pt_copy($copy, 'nav_routes', 'Направления')) ?></a>
    <a href="<?= pt_url($home) ?>#how" @click="mobileOpen = false" class="border-b border-white/10 py-4"><?= esc_html(pt_copy($copy, 'nav_how', 'Как это работает')) ?></a>
    <?php if (!empty($data['reviews'])): ?><a href="<?= pt_url($home) ?>#reviews" @click="mobileOpen = false" class="border-b border-white/10 py-4"><?= esc_html(pt_copy($copy, 'nav_reviews', 'Отзывы')) ?></a><?php endif; ?>
    <a href="<?= pt_url($home) ?>#faq" @click="mobileOpen = false" class="border-b border-white/10 py-4"><?= esc_html(pt_copy($copy, 'nav_faq', 'Вопросы и ответы')) ?></a>
  </nav>
  <div class="container-x mt-8 space-y-3">
    <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="btn btn-accent w-full">
      <?= pt_icon('phone', 'icon h-4 w-4') ?>
      <span><?= esc_html($site['phone']) ?></span>
    </a>
    <?php if (!empty($site['max'])): ?><a href="<?= pt_url($max) ?>" target="_blank" rel="noopener" class="btn btn-light w-full">
      <?= esc_html(pt_copy($copy, 'cta_max', 'Написать в MAX')) ?>
    </a><?php endif; ?>
    <p class="pt-2 text-center text-sm text-white/45"><?= esc_html($site['hours']) ?></p>
  </div>
</div>
