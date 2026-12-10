      <!-- ============ POPULAR ROUTES ============ -->
      <section id="routes" class="py-16 sm:py-24">
        <div class="container-x">
          <div class="flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
              <p class="eyebrow"><span class="h-px w-6 bg-accent"></span><span><?= esc_html(pt_copy($copy, 'popular_routes_label_1', 'Популярные направления')) ?></span></p>
              <h2 class="h2 mt-3"><?= esc_html(pt_copy($copy, 'popular_routes_title_1', 'Куда чаще всего едут')) ?></h2>
              <p class="lead mt-4"><?= esc_html(pt_copy($copy, 'popular_routes_text_1', 'Цены за автомобиль выбранного тарифа в одну сторону. Нажмите на направление, и калькулятор подставит маршрут.')) ?></p>
            </div>
            <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="btn btn-outline">
              <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-phone" /></svg>
              <span ><?= esc_html((string) ($site['phone'] ?? '')) ?></span>
            </a>
          </div>

          <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php
if (!defined('ABSPATH')) {
    exit;
}
 foreach (pt_route_cards($data) as $card): ?>
              <a
                href="<?= pt_url(pt_route_href((string) $card['from']['id'], (string) $card['to']['id'])) ?>"
                aria-label="<?= pt_attr(strtr(pt_copy($copy, 'rt_card_aria'), ['{from}' => (string) $card['from']['name'], '{to}' => (string) $card['to']['name']])) ?>"
                class="card group p-5 text-left transition hover:-translate-y-1 hover:border-ink/20 hover:shadow-soft sm:p-6"
              >
                <div class="flex items-center justify-between gap-3">
                  <span class="chip">
                    <?= pt_icon('route', 'icon h-3 w-3 text-ink/40') ?>
                    <span><?= esc_html((string) round((float) $card['km'])) ?><?= esc_html(pt_copy($copy, 'ui_km')) ?></span>
                  </span>
                  <span class="text-[11px] font-semibold text-ink/40"><?= esc_html((string) $card['duration']) ?></span>
                </div>
                <div class="mt-4 flex items-center gap-2 text-[15px] font-extrabold">
                  <span><?= esc_html((string) $card['from']['name']) ?></span>
                  <?= pt_icon('arrow-right', 'icon h-4 w-4 shrink-0 text-accent') ?>
                  <span><?= esc_html((string) $card['to']['name']) ?></span>
                </div>
                <div class="mt-5 flex items-end justify-between gap-3">
                  <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-ink/35"><?= esc_html((string) $card['tariffName']) ?> · <?= esc_html(pt_copy($copy, 'ui_one_way')) ?></div>
                    <div class="mt-0.5 text-xl font-extrabold"><?= esc_html((string) $card['price_label']) ?></div>
                  </div>
                  <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-ink text-white transition group-hover:bg-accent group-hover:text-white">
                    <?= pt_icon('arrow-up-right', 'icon h-4 w-4') ?>
                  </span>
                </div>
              </a>
            <?php endforeach; ?>
          </div>

          <div class="mt-8">
            <a href="<?= pt_url(home_url('/napravleniya/')) ?>" class="btn btn-outline">
              <?= esc_html(pt_copy($copy, 'ui_all_routes')) ?>
              <?= pt_icon('arrow-right', 'icon h-4 w-4') ?>
            </a>
          </div>
        </div>
      </section>
