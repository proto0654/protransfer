      <!-- ============ SERVICES ============ -->
      <section class="py-16 sm:py-24">
        <div class="container-x">
          <div class="max-w-2xl">
            <p class="eyebrow"><span class="h-px w-6 bg-accent"></span><span><?= esc_html(pt_copy($copy, 'services_label_1', 'Услуги')) ?></span></p>
            <h2 class="h2 mt-3"><?= esc_html(pt_copy($copy, 'services_title_1', 'Не только аэропорт')) ?></h2>
            <p class="lead mt-4"><?= esc_html(pt_copy($copy, 'services_text_1', 'Возим на отдых, по делам, на свадьбы и корпоративы. Для каждой поездки подберём подходящий автомобиль.')) ?></p>
          </div>

          <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <?php
if (!defined('ABSPATH')) {
    exit;
}
 foreach (($site['services'] ?? []) as $service): ?>
              <?php $icon = preg_replace('/[^a-z0-9_-]/', '', (string) ($service['icon'] ?? '')) ?: 'spark'; ?>
              <div class="card flex gap-4 p-5 transition hover:border-ink/20 hover:shadow-soft sm:p-6">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-paper text-ink">
                  <svg class="icon h-5 w-5" aria-hidden="true"><use href="#i-<?= pt_attr($icon) ?>" /></svg>
                </span>
                <div>
                  <h3 class="text-[15px] font-extrabold"><?= esc_html((string) ($service['title'] ?? '')) ?></h3>
                  <p class="mt-1.5 text-[13px] leading-relaxed text-ink/55"><?= esc_html((string) ($service['text'] ?? '')) ?></p>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="mt-8 flex flex-wrap items-center gap-3 rounded-2xl border border-ink/10 bg-white p-4 sm:px-6">
            <span class="text-[12px] font-extrabold uppercase tracking-wider text-ink/40" ><?= esc_html(pt_copy($copy, 'services_payment_label', 'Оплата')) ?></span>
            <?php foreach (($site['payments'] ?? []) as $payment): ?>
              <span class="chip bg-white"><?= esc_html((string) $payment) ?></span>
            <?php endforeach; ?>
            <span class="ml-auto text-[12px] text-ink/40"><?= esc_html(pt_copy($copy, 'payment_hint', 'Предоплата не нужна')) ?></span>
          </div>
        </div>
      </section>
