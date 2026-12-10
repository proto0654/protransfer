      <!-- ============ FAQ ============ -->
      <section id="faq" class="py-16 sm:py-24">
        <div class="container-x grid gap-10 lg:grid-cols-12 lg:gap-12">
          <div class="lg:col-span-4">
            <div class="lg:sticky lg:top-28">
              <p class="eyebrow"><span class="h-px w-6 bg-accent"></span><span><?= esc_html(pt_copy($copy, 'faq_label_1', 'Вопросы и ответы')) ?></span></p>
              <h2 class="h2 mt-3"><?= esc_html(pt_copy($copy, 'faq_title_1', 'Отвечаем заранее')) ?></h2>
              <p class="lead mt-4"><?= esc_html(pt_copy($copy, 'faq_text_1', 'Собрали то, что чаще всего спрашивают перед первой поездкой.')) ?></p>

              <div class="card mt-6 p-5">
                <p class="text-[13px] font-extrabold"><?= esc_html(pt_copy($copy, 'faq_text_2', 'Не нашли ответ?')) ?></p>
                <p class="mt-1.5 text-[12px] leading-relaxed text-ink/50"><?= esc_html(pt_copy($copy, 'faq_text_3', 'Позвоните или напишите — отвечаем круглосуточно.')) ?></p>
                <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="btn btn-ink mt-4 w-full">
                  <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-phone" /></svg>
                  <span ><?= esc_html((string) ($site['phone'] ?? '')) ?></span>
                </a>
                <?php if (!empty($site['max'])): ?><a href="<?= pt_url(pt_max_href($site)) ?>" target="_blank" rel="noopener" class="btn btn-outline mt-2 w-full">
                  <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-max" /></svg>
                  <span ><?= esc_html(pt_copy($copy, 'cta_max', 'Написать в MAX')) ?></span>
                </a><?php endif; ?>
              </div>
            </div>
          </div>

          <div class="lg:col-span-8">
            <div class="space-y-3">
              <?php
if (!defined('ABSPATH')) {
    exit;
}
 foreach (($data['faq'] ?? []) as $item): ?>
                <details class="faq group card px-5 py-1">
                  <summary class="flex cursor-pointer items-center justify-between gap-4 py-4">
                    <span class="text-[14px] font-bold leading-snug"><?= esc_html((string) ($item['q'] ?? '')) ?></span>
                    <span class="faq-icon grid h-7 w-7 shrink-0 place-items-center rounded-full bg-paper text-ink transition group-hover:bg-sand">
                      <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-plus" /></svg>
                    </span>
                  </summary>
                  <p class="pb-5 pr-10 text-[13px] leading-relaxed text-ink/55"><?= esc_html((string) ($item['a'] ?? '')) ?></p>
                </details>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </section>
