<?php
/**
 * Route landing page: /napravleniya/{from}/{to}/
 */
if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/landing/helpers.php';

$from = sanitize_title((string) get_query_var('pt_route_from'));
$to = sanitize_title((string) get_query_var('pt_route_to'));
$data = $data ?? pt_site_payload();
global $wp_query;
if (is_object($wp_query)) {
    $wp_query->is_404 = false;
}
status_header(200);

$canonical_pair = pt_route_canonical_pair($data, $from, $to);
if (!$canonical_pair) {
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    require get_404_template();
    return;
}
if ($canonical_pair['from'] !== $from || $canonical_pair['to'] !== $to) {
    wp_safe_redirect(pt_route_href($canonical_pair['from'], $canonical_pair['to']), 301);
    exit;
}

$route = pt_route_page($data, $canonical_pair['from'], $canonical_pair['to']);
if (!$route) {
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    require get_404_template();
    return;
}

$site = $data['site'];
$copy = $site['copy'];
$home = home_url('/');
$hub = home_url('/napravleniya/');
$calculator = pt_calculator_href($route['from_id'], $route['to_id']);
$related = pt_related_routes($data, $route);

$bootstrap = $data;
$meta = [
    'title' => $route['title'],
    'description' => $route['meta_description'],
    'canonical' => $route['url'],
    'og_type' => 'article',
    'robots' => !empty($route['curated']) ? 'index,follow' : 'noindex,follow',
    'schema' => [
        pt_schema_organization($site),
        pt_schema_breadcrumbs([
            ['name' => 'Главная', 'url' => $home],
            ['name' => 'Направления', 'url' => $hub],
            ['name' => $route['from_name'] . ' — ' . $route['to_name'], 'url' => $route['url']],
        ]),
        pt_schema_route($route),
        pt_schema_faq_page($route['faq']),
    ],
];
require __DIR__ . '/landing/partials/head.php';
$is_home = false;
require __DIR__ . '/landing/partials/header.php';
?>
<main id="main" class="pt-24 pb-16 sm:pt-28">
  <div class="container-x">
    <nav class="text-[12px] text-ink/45" aria-label="Хлебные крошки">
      <a href="<?= pt_url($home) ?>" class="hover:text-ink">Главная</a>
      <span aria-hidden="true"> / </span>
      <a href="<?= pt_url($hub) ?>" class="hover:text-ink">Направления</a>
      <span aria-hidden="true"> / </span>
      <span class="text-ink/70"><?= esc_html($route['from_name']) ?> — <?= esc_html($route['to_name']) ?></span>
    </nav>

    <div class="mt-6 grid gap-10 lg:grid-cols-12 lg:gap-12">
      <div class="lg:col-span-7">
        <p class="eyebrow"><span class="h-px w-6 bg-accent"></span>Трансфер по Крыму и Югу России</p>
        <h1 class="mt-3 text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl lg:text-5xl"><?= esc_html($route['h1']) ?></h1>
        <p class="mt-5 max-w-2xl text-[15px] leading-relaxed text-ink/60">
          Заказ такси и трансфера <?= esc_html($route['from_name']) ?> — <?= esc_html($route['to_name']) ?>:
          <?= esc_html((string) round($route['km'])) ?> км, <?= esc_html($route['duration'] !== '' ? $route['duration'] : 'по маршруту') ?> в пути.
          Фиксированная цена <?= esc_html($route['price_text']) ?>, встреча с табличкой и оплата после поездки. Маршрут работает в обе стороны.
        </p>

        <div class="mt-6 flex flex-wrap gap-2">
          <span class="chip"><?= pt_icon('route', 'icon h-3.5 w-3.5 text-ink/40') ?> <?= esc_html((string) round($route['km'])) ?> км</span>
          <span class="chip"><?= pt_icon('clock', 'icon h-3.5 w-3.5 text-ink/40') ?> <?= esc_html($route['duration'] !== '' ? $route['duration'] : '—') ?></span>
          <span class="chip border-emerald-200 bg-emerald-50 text-emerald-700"><?= pt_icon('shield', 'icon h-3.5 w-3.5') ?> Фиксированная цена</span>
        </div>

        <div class="mt-8 flex flex-wrap gap-3">
          <a href="<?= pt_url($calculator) ?>" class="btn btn-accent btn-lg">
            Рассчитать поездку
            <?= pt_icon('arrow-right', 'icon h-4 w-4') ?>
          </a>
          <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="btn btn-outline btn-lg">
            <?= pt_icon('phone', 'icon h-4 w-4') ?>
            <?= esc_html($site['phone']) ?>
          </a>
        </div>

        <section class="mt-10">
          <h2 class="text-xl font-extrabold tracking-tight">Цены по тарифам</h2>
          <p class="mt-2 text-[13px] leading-relaxed text-ink/50">Стоимость за автомобиль в одну сторону. Итоговая цена фиксируется при подтверждении заявки.</p>
          <div class="mt-4 overflow-x-auto rounded-2xl border border-ink/10 bg-white">
            <table class="w-full min-w-[520px] text-left text-[13px]">
              <caption class="sr-only">Цены на такси <?= esc_html($route['from_name']) ?> — <?= esc_html($route['to_name']) ?> по тарифам</caption>
              <thead class="bg-paper text-[11px] uppercase tracking-wider text-ink/45">
                <tr>
                  <th class="px-4 py-3 font-bold">Тариф</th>
                  <th class="px-4 py-3 font-bold">Мест</th>
                  <th class="px-4 py-3 font-bold">Багаж</th>
                  <th class="px-4 py-3 text-right font-bold">Цена</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($route['tariffs'] as $row): ?>
                  <tr class="border-t border-ink/5">
                    <td class="px-4 py-3 font-semibold"><?= esc_html($row['name']) ?></td>
                    <td class="px-4 py-3 text-ink/55"><?= esc_html((string) $row['seats']) ?></td>
                    <td class="px-4 py-3 text-ink/55"><?= esc_html(pt_bags_label((int) $row['bags'])) ?></td>
                    <td class="px-4 py-3 text-right font-extrabold"><?= esc_html($row['price_label']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section class="mt-10">
          <h2 class="text-xl font-extrabold tracking-tight">Что входит в стоимость</h2>
          <ul class="mt-4 grid gap-3 text-[13px] leading-relaxed text-ink/60 sm:grid-cols-2">
            <li class="flex items-start gap-2"><?= pt_icon('check', 'icon mt-0.5 h-4 w-4 shrink-0 text-emerald-600') ?><span>Встреча с табличкой и помощь с багажом</span></li>
            <li class="flex items-start gap-2"><?= pt_icon('check', 'icon mt-0.5 h-4 w-4 shrink-0 text-emerald-600') ?><span>Ожидание рейса или поезда — 60 минут бесплатно</span></li>
            <li class="flex items-start gap-2"><?= pt_icon('check', 'icon mt-0.5 h-4 w-4 shrink-0 text-emerald-600') ?><span>Детское кресло или бустер по запросу</span></li>
            <li class="flex items-start gap-2"><?= pt_icon('check', 'icon mt-0.5 h-4 w-4 shrink-0 text-emerald-600') ?><span>Оплата после поездки без предоплаты</span></li>
          </ul>
        </section>

        <section class="mt-10">
          <h2 class="text-xl font-extrabold tracking-tight">Вопросы по маршруту</h2>
          <div class="mt-4 space-y-3">
            <?php foreach ($route['faq'] as $item): ?>
              <details class="faq group card px-5 py-1">
                <summary class="flex cursor-pointer items-center justify-between gap-4 py-4">
                  <span class="text-[14px] font-bold leading-snug"><?= esc_html($item['q']) ?></span>
                  <span class="faq-icon grid h-7 w-7 shrink-0 place-items-center rounded-full bg-paper text-ink transition group-hover:bg-sand"><?= pt_icon('plus', 'icon h-4 w-4') ?></span>
                </summary>
                <p class="pb-5 pr-10 text-[13px] leading-relaxed text-ink/55"><?= esc_html($item['a']) ?></p>
              </details>
            <?php endforeach; ?>
          </div>
        </section>
      </div>

      <aside class="lg:col-span-5">
        <div class="card p-5 sm:p-6">
          <h2 class="text-lg font-extrabold">Заказать трансфер</h2>
          <p class="mt-2 text-[13px] leading-relaxed text-ink/55">Оставьте заявку или позвоните — диспетчер подтвердит маршрут и цену.</p>
          <a href="<?= pt_url($calculator) ?>" class="btn btn-accent mt-4 w-full">Рассчитать и забронировать</a>
          <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="btn btn-outline mt-2 w-full"><?= esc_html($site['phone']) ?></a>
          <p class="mt-3 text-center text-[11px] text-ink/40">Без предоплаты · оплата водителю</p>
        </div>

        <?php if ($related): ?>
          <div class="card mt-4 p-5 sm:p-6">
            <h2 class="text-lg font-extrabold">Соседние направления</h2>
            <ul class="mt-3 space-y-2 text-[13px]">
              <?php foreach ($related as $pair): ?>
                <li>
                  <a href="<?= pt_url(pt_route_href($pair['from'], $pair['to'])) ?>" class="flex items-center justify-between gap-3 text-ink/70 transition hover:text-accent">
                    <span><?= esc_html($pair['from_name']) ?> — <?= esc_html($pair['to_name']) ?></span>
                    <?= pt_icon('arrow-right', 'icon h-3.5 w-3.5 shrink-0') ?>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
            <a href="<?= pt_url($hub) ?>" class="mt-4 inline-flex text-[12px] font-bold text-accent">Все направления</a>
          </div>
        <?php endif; ?>
      </aside>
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
