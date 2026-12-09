      <!-- ============ HOW IT WORKS ============ -->
      <section id="how" class="bg-ink py-16 text-white sm:py-24">
        <div class="container-x">
          <div class="max-w-2xl">
            <p class="eyebrow-light"><span class="h-px w-6 bg-accent"></span><span><?= esc_html(pt_copy($copy, 'how_it_works_label_1', 'Как это работает')) ?></span></p>
            <h2 class="h2 mt-3"><?= esc_html(pt_copy($copy, 'how_it_works_title_1', 'Четыре шага до поездки')) ?></h2>
            <p class="mt-4 text-[15px] leading-relaxed text-white/55"><?= esc_html(pt_copy($copy, 'how_it_works_text_1', 'Можно оформить онлайн, а можно просто позвонить — диспетчер всё сделает за вас.')) ?></p>
          </div>

          <div class="relative mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
            <div class="pointer-events-none absolute left-0 right-0 top-6 hidden border-t border-dashed border-white/15 lg:block"></div>
            <?php
if (!defined('ABSPATH')) {
    exit;
}
 foreach (($site['steps'] ?? []) as $index => $step): ?>
              <div class="relative">
                <div class="grid h-12 w-12 place-items-center rounded-2xl bg-accent text-sm font-extrabold text-white"><?= esc_html(sprintf('%02d', $index + 1)) ?></div>
                <h3 class="mt-5 text-[16px] font-extrabold"><?= esc_html((string) ($step['title'] ?? '')) ?></h3>
                <p class="mt-2 text-[13px] leading-relaxed text-white/50"><?= esc_html((string) ($step['text'] ?? '')) ?></p>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="mt-12 flex flex-wrap items-center gap-4">
            <a href="#calculator" class="btn btn-accent">
              <span ><?= esc_html(pt_copy($copy, 'cta_calculate_trip', 'Рассчитать поездку')) ?></span>
              <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-arrow-right" /></svg>
            </a>
            <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="btn btn-light">
              <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-phone" /></svg>
              <span ><?= esc_html((string) ($site['phone'] ?? '')) ?></span>
            </a>
            <span class="text-[12px] text-white/40"><?= esc_html(pt_copy($copy, 'messenger_hint', 'Или напишите в мессенджер — ответим за пару минут')) ?></span>
          </div>
        </div>
      </section>
