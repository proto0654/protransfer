      <!-- ============ TARIFFS ============ -->
      <section id="tariffs" class="bg-sand/45 py-16 sm:py-24">
        <div class="container-x">
          <div class="flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
              <p class="eyebrow"><span class="h-px w-6 bg-accent"></span><span><?= esc_html(pt_copy($copy, 'tariffs_label_1', 'Автопарк и тарифы')) ?></span></p>
              <h2 class="h2 mt-3"><?= esc_html(pt_copy($copy, 'tariffs_title_1', 'Автомобили для вашей поездки')) ?></h2>
              <p class="lead mt-4"><?= esc_html(pt_copy($copy, 'tariffs_text_1', 'Все автомобили с кондиционером, детскими креслами по запросу и водителями, которые знают дороги Крыма и Юга России.')) ?></p>
            </div>
            <a href="#calculator" class="btn btn-ink">
              <span ><?= esc_html(pt_copy($copy, 'cta_calculate_trip', 'Рассчитать поездку')) ?></span>
              <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-arrow-up-right" /></svg>
            </a>
          </div>

          <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php
if (!defined('ABSPATH')) {
    exit;
}
 foreach (($data['tariffs'] ?? []) as $tariff): ?>
              <?php
              $photo = (string) ($tariff['photo'] ?? '');
              $name = (string) ($tariff['name'] ?? '');
              $cars = (string) ($tariff['cars'] ?? '');
              $seats = (int) ($tariff['seats'] ?? 0);
              $bags = (int) ($tariff['bags'] ?? 0);
              $tag = (string) ($tariff['tag'] ?? '');
              ?>
              <article class="card group flex flex-col overflow-hidden transition hover:-translate-y-1 hover:shadow-soft">
                <div class="relative h-36 overflow-hidden bg-sand sm:h-44">
                  <?php if ($photo !== ''): ?>
                    <img
                      src="<?= pt_url($photo) ?>"
                      alt="<?= pt_attr($name . ' — ' . $cars) ?>"
                      loading="lazy"
                      decoding="async"
                      class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.04]"
                    />
                  <?php else: ?>
                    <div class="grid h-full w-full place-items-center text-ink/20"><?= pt_icon('car', 'icon h-10 w-10') ?></div>
                  <?php endif; ?>
                  <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/55 via-ink/5 to-white/10"></div>
                  <?php if ($tag !== ''): ?>
                    <span class="absolute left-3 top-3 rounded-full bg-accent px-2.5 py-1 text-[9px] font-extrabold uppercase tracking-[0.1em] text-white"><?= esc_html($tag) ?></span>
                  <?php endif; ?>
                  <span class="absolute right-3 top-3 rounded-full bg-white/85 px-2.5 py-1 text-[10px] font-bold text-ink/70 backdrop-blur">
                    <?= esc_html(pt_copy($copy, 'ui_seats_to')) ?> <?= esc_html((string) $seats) ?> <?= esc_html(pt_copy($copy, 'ui_seats_many')) ?>
                  </span>
                </div>

                <div class="flex flex-1 flex-col p-5">
                  <div class="flex items-start justify-between gap-3">
                    <h3 class="text-lg font-extrabold"><?= esc_html($name) ?></h3>
                    <div class="text-right">
                      <div class="text-[9px] font-bold uppercase tracking-wider text-ink/35"><?= esc_html(pt_copy($copy, 'tariff_cost_label')) ?></div>
                      <div class="text-[13px] font-extrabold leading-tight"><?= esc_html(pt_tariff_price_label($tariff, $copy)) ?></div>
                    </div>
                  </div>

                  <p class="mt-2 text-[12px] leading-relaxed text-ink/50"><?= esc_html((string) ($tariff['description'] ?? '')) ?></p>

                  <div class="mt-3 flex flex-wrap gap-1.5">
                    <span class="chip">
                      <?= pt_icon('users', 'icon h-3 w-3 text-ink/40') ?>
                      <span><?= esc_html(pt_seats_label($seats, $copy)) ?></span>
                    </span>
                    <span class="chip">
                      <?= pt_icon('bag', 'icon h-3 w-3 text-ink/40') ?>
                      <span><?= esc_html(pt_bags_label($bags, $copy)) ?></span>
                    </span>
                  </div>

                  <p class="mt-3 text-[11px] leading-relaxed text-ink/35"><?= esc_html($cars) ?></p>

                  <button type="button" class="btn btn-outline mt-4 w-full" @click="chooseTariff('<?= esc_js((string) ($tariff['id'] ?? '')) ?>')">
                    <?= esc_html(pt_copy($copy, 'ui_choose_tariff')) ?>
                    <?= pt_icon('arrow-right', 'icon h-3.5 w-3.5') ?>
                  </button>
                </div>
              </article>
            <?php endforeach; ?>

            <article class="relative flex flex-col justify-between overflow-hidden rounded-3xl bg-ink p-5 text-white sm:p-6">
              <div class="pointer-events-none absolute -right-12 -top-16 h-56 w-56 rounded-full bg-accent/20 blur-3xl"></div>
              <div class="relative">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-accent text-white">
                  <svg class="icon h-5 w-5" aria-hidden="true"><use href="#i-sign" /></svg>
                </span>
                <h3 class="mt-4 text-lg font-extrabold leading-tight"><?= esc_html(pt_copy($copy, 'tariffs_title_2', 'Не уверены, какой тариф нужен?')) ?></h3>
                <p class="mt-2 text-[13px] leading-relaxed text-white/55"><?= esc_html(pt_copy($copy, 'tariffs_text_2', 'Расскажите про багаж, детей и маршрут — диспетчер подберёт автомобиль и назовёт точную цену.')) ?></p>
              </div>
              <div class="relative mt-5 space-y-2">
                <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="btn btn-accent w-full">
                  <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-phone" /></svg>
                  <span ><?= esc_html((string) ($site['phone'] ?? '')) ?></span>
                </a>
                <?php if (!empty($site['max'])): ?><a href="<?= pt_url(pt_max_href($site)) ?>" target="_blank" rel="noopener" class="btn btn-light w-full">
                  <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-max" /></svg>
                  <span ><?= esc_html(pt_copy($copy, 'cta_max', 'Написать в MAX')) ?></span>
                </a><?php endif; ?>
              </div>
            </article>
          </div>
        </div>
      </section>
