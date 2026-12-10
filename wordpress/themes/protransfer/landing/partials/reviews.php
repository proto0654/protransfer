      <!-- ============ REVIEWS ============ -->
      <section id="reviews" class="relative overflow-hidden bg-ink py-16 text-white sm:py-24">
        <div class="pointer-events-none absolute inset-0 opacity-60">
          <div class="absolute -left-32 top-0 h-80 w-80 rounded-full bg-accent/10 blur-3xl"></div>
          <div class="absolute -right-24 bottom-0 h-80 w-80 rounded-full bg-emerald-400/10 blur-3xl"></div>
        </div>
        <div class="container-x relative">
          <div class="flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
              <p class="eyebrow-light"><span class="h-px w-6 bg-accent"></span><span><?= esc_html(pt_copy($copy, 'reviews_label_1', 'Отзывы')) ?></span></p>
              <h2 class="h2 mt-3"><?= esc_html(pt_copy($copy, 'reviews_title_1', 'Нас рекомендуют друзьям')) ?></h2>
              <?php if (!empty($site['rating']) && !empty($site['reviewsCount'])): ?>
              <p class="mt-4 text-[15px] leading-relaxed text-white/50">
                <?= esc_html(pt_copy($copy, 'ui_review_average')) ?> <strong class="text-white" ><?= esc_html((string) ($site['rating'] ?? '')) ?></strong> <?= esc_html(pt_copy($copy, 'ui_review_out_of')) ?>
                <strong class="text-white" ><?= esc_html((string) ($site['reviewsCount'] ?? '')) ?></strong> <?= esc_html(pt_copy($copy, 'ui_review_clients')) ?>
              </p>
              <?php endif; ?>
            </div>
            <?php if (!empty($site['rating']) && !empty($site['reviewsCount'])): ?>
            <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3">
              <div class="flex gap-0.5 text-accent">
                <?php
if (!defined('ABSPATH')) {
    exit;
}
 for ($star = 0; $star < 5; $star++): ?>
                  <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-star" /></svg>
                <?php endfor; ?>
              </div>
              <div class="text-sm">
                <span class="font-extrabold" ><?= esc_html((string) ($site['rating'] ?? '')) ?></span>
                <span class="text-white/40">/ 5</span>
              </div>
            </div>
            <?php endif; ?>
          </div>

          <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach (($data['reviews'] ?? []) as $review): ?>
              <?php
              $name = (string) ($review['name'] ?? '');
              $rating = max(0, min(5, (int) ($review['rating'] ?? 5)));
              ?>
              <figure class="flex flex-col rounded-3xl border border-white/10 bg-white/[0.04] p-5 sm:p-6">
                <div class="flex gap-0.5 text-accent">
                  <?php for ($star = 0; $star < $rating; $star++): ?>
                    <svg class="icon h-3.5 w-3.5" aria-hidden="true"><use href="#i-star" /></svg>
                  <?php endfor; ?>
                </div>
                <blockquote class="mt-3 flex-1 text-[13px] leading-relaxed text-white/70"><?= esc_html((string) ($review['text'] ?? '')) ?></blockquote>
                <figcaption class="mt-5 flex items-center gap-3 border-t border-white/10 pt-4">
                  <span class="grid h-9 w-9 place-items-center rounded-full bg-accent/15 text-[12px] font-extrabold text-accent"><?= esc_html(pt_initial($name)) ?></span>
                  <span class="min-w-0">
                    <span class="block text-[13px] font-bold"><?= esc_html($name) ?></span>
                    <span class="block truncate text-[11px] text-white/40">
                      <span><?= esc_html((string) ($review['city'] ?? '')) ?></span> · <span><?= esc_html((string) ($review['route'] ?? '')) ?></span>
                    </span>
                  </span>
                  <span class="ml-auto shrink-0 text-[10px] text-white/30"><?= esc_html((string) ($review['date'] ?? '')) ?></span>
                </figcaption>
              </figure>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
