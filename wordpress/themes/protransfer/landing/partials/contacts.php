    
if (!defined('ABSPATH')) {
    exit;
}
  <!-- ============ CONTACTS / CTA ============ -->
      <section id="contacts" class="pb-16 sm:pb-24">
        <div class="container-x">
          <div class="relative overflow-hidden rounded-[32px] bg-ink px-5 py-10 text-white sm:p-10 lg:p-14">
            <div class="pointer-events-none absolute -right-28 -top-40 h-[560px] w-[560px] rounded-full bg-accent/25 blur-[120px]"></div>
            <div class="pointer-events-none absolute -bottom-48 -left-32 h-[480px] w-[480px] rounded-full bg-accent/15 blur-[120px]"></div>

            <div class="contacts-routes pointer-events-none absolute inset-0" aria-hidden="true">
              <svg class="h-full w-full" viewBox="0 0 1200 620" preserveAspectRatio="xMidYMid slice" fill="none">
                <defs>
                  <linearGradient id="cr-line" x1="0" y1="0" x2="1" y2="0">
                    <stop offset="0" stop-color="#D93B31" stop-opacity=".1" />
                    <stop offset=".5" stop-color="#E8564A" stop-opacity=".7" />
                    <stop offset="1" stop-color="#F0715F" stop-opacity="1" />
                  </linearGradient>
                  <radialGradient id="cr-glow" cx=".5" cy=".5" r=".5">
                    <stop offset="0" stop-color="#E8564A" stop-opacity=".42" />
                    <stop offset="1" stop-color="#E8564A" stop-opacity="0" />
                  </radialGradient>
                </defs>

                <!-- нижняя трасса -->
                <path
                  class="route-dash-2"
                  d="M-60 664C204 642 324 518 534 510C764 502 884 600 1064 578C1244 556 1304 426 1444 398"
                  stroke="url(#cr-line)"
                  stroke-width="1.4"
                  stroke-linecap="round"
                  opacity=".7"
                />
                <!-- главная трасса -->
                <path
                  class="route-dash"
                  d="M-80 512C168 494 282 350 504 330C726 310 826 424 1016 398C1206 372 1258 214 1406 174"
                  stroke="url(#cr-line)"
                  stroke-width="2"
                  stroke-linecap="round"
                />
                <!-- верхняя трасса -->
                <path
                  class="route-dash-3"
                  d="M40 -60C240 22 340 152 540 172C740 192 860 104 1040 124C1180 140 1250 202 1360 234"
                  stroke="url(#cr-line)"
                  stroke-width="1.1"
                  stroke-linecap="round"
                  opacity=".45"
                />

                <g opacity=".9">
                  <circle cx="1016" cy="398" r="11" stroke="#E8564A" stroke-opacity=".35" />
                  <circle cx="1016" cy="398" r="4" fill="#E8564A" />
                  <circle cx="1064" cy="578" r="3.2" fill="#E8564A" opacity=".8" />
                  <circle cx="1040" cy="124" r="3.2" fill="#E8564A" opacity=".7" />
                </g>

                <g>
                  <circle cx="1016" cy="398" r="82" fill="url(#cr-glow)" />
                  <circle class="pin-pulse" cx="1016" cy="398" r="15" stroke="#E8564A" stroke-width="1.3" stroke-opacity=".6" />
                </g>

                <g class="route-comet">
                  <circle r="3" fill="#FFE3DC">
                    <animateMotion
                      dur="21s"
                      repeatCount="indefinite"
                      path="M-80 512C168 494 282 350 504 330C726 310 826 424 1016 398C1206 372 1258 214 1406 174"
                    />
                  </circle>
                </g>
              </svg>
            </div>

            <div class="relative grid gap-10 lg:grid-cols-2 lg:gap-14">
              <div>
                <p class="eyebrow-light"><span class="h-px w-6 bg-accent"></span><span ><?= esc_html(pt_copy($copy, 'contacts_label', 'Контакты')) ?></span></p>
                <h2 class="h2 mt-3"><?= esc_html(pt_copy($copy, 'contacts_cta_title_1', 'Поездка начинается с одного звонка')) ?></h2>
                <p class="mt-4 max-w-md text-[14px] leading-relaxed text-white/55"><?= esc_html(pt_copy($copy, 'contacts_cta_text_1', 'Диспетчер на связи круглосуточно. Подберём машину, посчитаем маршрут и подтвердим бронь — без предоплаты.')) ?></p>

                <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="mt-7 inline-flex items-center gap-3 text-2xl font-extrabold tracking-tight transition hover:text-accent sm:text-3xl">
                  <span class="grid h-11 w-11 place-items-center rounded-full bg-accent text-white">
                    <svg class="icon h-5 w-5" aria-hidden="true"><use href="#i-phone" /></svg>
                  </span>
                  <span ><?= esc_html((string) ($site['phone'] ?? '')) ?></span>
                </a>

                <div class="mt-6 flex flex-wrap gap-2">
                  <a href="https://t.me/<?= pt_attr($site['telegram']) ?>" target="_blank" rel="noopener" class="btn btn-light">
                    <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-telegram" /></svg>
                    <span ><?= esc_html(pt_copy($copy, 'contact_telegram', 'Telegram')) ?></span>
                  </a>
                  <?php if (!empty($site['max'])): ?><a href="<?= pt_url(pt_max_href($site)) ?>" target="_blank" rel="noopener" class="btn btn-light">
                    <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-max" /></svg>
                    <span ><?= esc_html(pt_copy($copy, 'contact_max', 'MAX')) ?></span>
                  </a><?php endif; ?>
                </div>
              </div>

              <div class="grid content-start gap-3 sm:grid-cols-2">
                <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="rounded-2xl border border-white/10 bg-white/5 p-4 transition hover:bg-white/10">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-white/35" ><?= esc_html(pt_copy($copy, 'contact_phone_label', 'Телефон')) ?></span>
                  <span class="mt-1 block text-[13px] font-bold" ><?= esc_html((string) ($site['phone'] ?? '')) ?></span>
                </a>
                <?php if (!empty($site['email'])): ?>
                <a href="mailto:<?= pt_attr($site['email']) ?>" class="rounded-2xl border border-white/10 bg-white/5 p-4 transition hover:bg-white/10">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-white/35" ><?= esc_html(pt_copy($copy, 'contact_email_label', 'Почта')) ?></span>
                  <span class="mt-1 block truncate text-[13px] font-bold" ><?= esc_html((string) ($site['email'] ?? '')) ?></span>
                </a>
                <?php endif; ?>
                <?php if (!empty($site['address'])): ?>
                <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-white/35" ><?= esc_html(pt_copy($copy, 'contact_office_label', 'Офис')) ?></span>
                  <span class="mt-1 block text-[13px] font-bold" ><?= esc_html((string) ($site['address'] ?? '')) ?></span>
                </div>
                <?php endif; ?>
                <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-white/35" ><?= esc_html(pt_copy($copy, 'contact_hours_label', 'Режим работы')) ?></span>
                  <span class="mt-1 block text-[13px] font-bold" ><?= esc_html((string) ($site['hours'] ?? '')) ?></span>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 p-4 sm:col-span-2">
                  <span class="text-[10px] font-bold uppercase tracking-wider text-white/35" ><?= esc_html(pt_copy($copy, 'contact_area_label', 'Зона работы')) ?></span>
                  <span class="mt-1 block text-[13px] font-bold"><span><?= esc_html(pt_copy($copy, 'service_area', 'Крым · Краснодарский край · Ростов-на-Дону · Кавказские Минеральные Воды')) ?></span></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
