      <!-- ============ ADVANTAGES ============ -->
      <section class="py-16 sm:py-24">
        <div class="container-x">
          <div class="max-w-2xl">
            <p class="eyebrow"><span class="h-px w-6 bg-accent"></span><span><?= esc_html(pt_copy($copy, 'advantages_label_1', 'Почему нас выбирают')) ?></span></p>
            <h2 class="h2 mt-3"><?= esc_html(pt_copy($copy, 'advantages_title_1', 'Спокойная дорога начинается с понятных условий')) ?></h2>
            <p class="lead mt-4"><?= esc_html(pt_copy($copy, 'advantages_text_1', 'Никаких доплат «на месте», очередей на стойке и поиска водителя в толпе. Всё, что нужно, — в одном звонке или заявке.')) ?></p>
          </div>

          <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php
if (!defined('ABSPATH')) {
    exit;
}
 foreach (($site['advantages'] ?? []) as $item): ?>
              <?php
              $icon = preg_replace('/[^a-z0-9_-]/', '', (string) ($item['icon'] ?? '')) ?: 'check';
              ?>
              <div class="card p-5 transition hover:-translate-y-1 hover:shadow-soft sm:p-6">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-accent/15 text-accent">
                  <svg class="icon h-5 w-5" aria-hidden="true">
                    <use href="#i-<?= pt_attr($icon) ?>" />
                  </svg>
                </span>
                <h3 class="mt-4 text-[15px] font-extrabold"><?= esc_html((string) ($item['title'] ?? '')) ?></h3>
                <p class="mt-2 text-[13px] leading-relaxed text-ink/55"><?= esc_html((string) ($item['text'] ?? '')) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
