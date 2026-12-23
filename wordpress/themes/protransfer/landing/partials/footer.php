    <!-- ============ FOOTER ============ -->
    <footer class="border-t border-white/10 bg-ink pb-10 pt-12 text-white/50">
      <div class="container-x">
        <div class="grid gap-10 lg:grid-cols-12">
          <div class="lg:col-span-4">
            <a href="<?= pt_url(home_url('/')) ?>" class="flex items-center gap-2.5 text-white">
              <span class="grid h-9 w-9 place-items-center rounded-xl bg-accent text-sm font-extrabold text-white"><span><?= esc_html(pt_copy($copy, 'brand_initials', 'ПТ')) ?></span></span>
              <span class="leading-tight">
                <span class="block text-[14px] font-extrabold uppercase tracking-[0.12em]"><?= esc_html((string) ($site['brand'] ?? '')) ?></span>
                <span class="block text-[10px] uppercase tracking-[0.16em] text-white/40"><span><?= esc_html(pt_copy($copy, 'brand_region', 'Крым · Юг России')) ?></span></span>
              </span>
            </a>
            <p class="mt-4 max-w-xs text-[12px] leading-relaxed"><?= esc_html(pt_copy($copy, 'footer_text_1', 'Трансферы из аэропортов и на вокзалах, межгород и экскурсии с водителем. Фиксированная цена, оплата после поездки.')) ?></p>
          </div>

          <div class="lg:col-span-2">
            <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-white/30"><?= esc_html(pt_copy($copy, 'footer_text_2', 'Сервис')) ?></p>
            <nav class="mt-3 flex flex-col gap-2 text-[12px]">
              <a href="#calculator"  class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_calculator', 'Калькулятор')) ?></a>
              <a href="#tariffs"  class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_tariffs', 'Тарифы')) ?></a>
              <a href="<?= pt_url(home_url('/napravleniya/')) ?>" class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_routes', 'Направления')) ?></a>
              <?php if (!empty($data['reviews'])): ?><a href="#reviews"  class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_reviews', 'Отзывы')) ?></a><?php endif; ?>
            </nav>
          </div>

          <div class="lg:col-span-2">
            <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-white/30"><?= esc_html(pt_copy($copy, 'footer_text_3', 'Помощь')) ?></p>
            <nav class="mt-3 flex flex-col gap-2 text-[12px]">
              <a href="#faq"  class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_faq', 'Вопросы и ответы')) ?></a>
              <a href="#contacts"  class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'nav_contacts', 'Контакты')) ?></a>
              <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="transition hover:text-white" ><?= esc_html((string) ($site['phone'] ?? '')) ?></a>
              <?php if (!empty($site['email'])): ?><a href="mailto:<?= pt_attr($site['email']) ?>" class="transition hover:text-white" ><?= esc_html((string) ($site['email'] ?? '')) ?></a><?php endif; ?>
            </nav>
          </div>

          <div class="lg:col-span-4">
            <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-white/30"><?= esc_html(pt_copy($copy, 'footer_text_4', 'Документы')) ?></p>
            <nav class="mt-3 flex flex-col gap-2 text-[12px]">
              <a href="<?= pt_url(add_query_arg('pt_legal', '1', home_url('/'))) ?>#privacy"  class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'footer_link_privacy', 'Политика конфиденциальности')) ?></a>
              <a href="<?= pt_url(add_query_arg('pt_legal', '1', home_url('/'))) ?>#consent"  class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'footer_link_consent', 'Согласие на обработку данных')) ?></a>
              <a href="<?= pt_url(add_query_arg('pt_legal', '1', home_url('/'))) ?>#offer"  class="transition hover:text-white"><?= esc_html(pt_copy($copy, 'footer_link_offer', 'Публичная оферта')) ?></a>
            </nav>
            <p class="mt-4 text-[11px] leading-relaxed text-white/25"><?= esc_html(pt_copy($copy, 'footer_text_5', 'Информация на сайте не является публичной офертой. Итоговую стоимость подтверждает менеджер.')) ?></p>
          </div>
        </div>

        <div class="mt-10 flex flex-col gap-3 border-t border-white/10 pt-6 text-[11px] sm:flex-row sm:items-center sm:justify-between">
          <p>© <span><?= esc_html(date('Y')) ?></span> <span><?= esc_html((string) ($site['brand'] ?? '')) ?></span>. <span ><?= esc_html(pt_copy($copy, 'footer_copyright', 'Все права защищены.')) ?></span></p>
          <p class="text-white/25"><?= esc_html(pt_copy($copy, 'footer_text_6', 'Сделано с заботой о пассажирах')) ?></p>
        </div>
      </div>
    </footer>

<?php
if (!defined('ABSPATH')) {
    exit;
}
 if (empty($hide_booking)): ?>
    <!-- ============ MOBILE STICKY BAR ============ -->
    <div
      x-show="showBar && !bookingOpen && !successOpen"
      x-cloak
      x-transition
      class="safe-bottom fixed inset-x-0 bottom-0 z-40 border-t border-ink/10 bg-white/95 px-4 pt-3 backdrop-blur-md lg:hidden"
    >
      <div class="mx-auto flex max-w-xl items-center gap-3">
        <div class="min-w-0 flex-1">
          <div class="text-[9px] font-bold uppercase tracking-wider text-ink/40" ><?= esc_html(pt_copy($copy, 'calc_total', 'Итого')) ?></div>
          <div class="truncate text-lg font-extrabold leading-tight" x-text="totalLabel"></div>
        </div>
        <button type="button" class="btn btn-accent" :disabled="!canBook" @click="openBooking()">
          <span ><?= esc_html(pt_copy($copy, 'calc_book', 'Забронировать')) ?></span>
          <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-arrow-right" /></svg>
        </button>
      </div>
    </div>

    <!-- ============ BOOKING MODAL ============ -->
    <div
      x-show="bookingOpen"
      x-cloak
      class="fixed inset-0 z-[70] overflow-y-auto"
      role="dialog"
      aria-modal="true"
      aria-labelledby="booking-title"
    >
      <div class="absolute inset-0 bg-ink/70 backdrop-blur-sm" @click="closeBooking()"></div>
      <div class="relative mx-auto flex min-h-full max-w-lg items-center px-4 py-8">
        <div x-show="bookingOpen" x-transition class="w-full rounded-3xl bg-white p-5 shadow-2xl sm:p-7">
          <div class="flex items-start justify-between gap-4">
            <div>
              <p class="eyebrow"><span class="h-px w-5 bg-accent"></span><span ><?= esc_html(pt_copy($copy, 'booking_eyebrow', 'Бронирование')) ?></span></p>
              <h2 id="booking-title" class="mt-1.5 text-2xl font-extrabold tracking-tight" ><?= esc_html(pt_copy($copy, 'booking_title', 'Оставьте контакты')) ?></h2>
              <p class="mt-1 text-[12px] text-ink/45" ><?= esc_html(pt_copy($copy, 'booking_text', 'Менеджер позвонит в течение 10 минут и подтвердит заказ.')) ?></p>
            </div>
            <button
              type="button"
              class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-ink/10 text-ink/50 transition hover:bg-paper hover:text-ink"
              @click="closeBooking()"
              aria-label="<?= pt_attr(pt_copy($copy, 'ui_close')) ?>"
            >
              <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-close" /></svg>
            </button>
          </div>

          <div class="mt-5 rounded-2xl bg-paper p-4">
            <div class="flex items-center gap-2 text-[14px] font-extrabold">
              <span x-text="fromPoint ? fromPoint.name : '—'"></span>
              <svg class="icon h-4 w-4 shrink-0 text-accent" aria-hidden="true"><use href="#i-arrow-right" /></svg>
              <span x-text="toPoint ? toPoint.name : '—'"></span>
            </div>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-ink/50">
              <span><span x-text="dateLabel"></span> · <span x-text="time"></span></span>
              <span><span x-text="passengers"></span><?= esc_html(pt_copy($copy, 'ui_passenger_short')) ?></span>
              <span x-text="selectedTariff ? selectedTariff.name : ''"></span>
              <span x-show="isCrossRegion" x-cloak class="text-amber-700" x-text="activeCrossingMode === 'train' ? copyText('ui_auto_train') : copyText('ui_cross_bypass')"></span>
              <span x-show="roundTrip" x-cloak class="text-emerald-700"><span ><?= esc_html(pt_copy($copy, 'booking_option_round_trip', 'туда и обратно')) ?></span></span>
              <span x-show="childSeat" x-cloak><span ><?= esc_html(pt_copy($copy, 'booking_option_child_seat', 'детское кресло')) ?></span></span>
              <span x-show="extraStop" x-cloak><span ><?= esc_html(pt_copy($copy, 'booking_option_extra_stop', '+ остановка')) ?></span></span>
            </div>
            <div class="mt-3 flex items-end justify-between border-t border-ink/10 pt-3">
              <span class="text-[11px] font-semibold text-ink/40" ><?= esc_html(pt_copy($copy, 'calc_total', 'Итого')) ?></span>
              <span class="text-xl font-extrabold leading-none" x-text="totalLabel"></span>
            </div>
          </div>

          <form class="mt-5 space-y-4" @submit.prevent="submitBooking()" @input="submitError = ''">
            <div class="absolute -left-[9999px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
              <label for="booking-company"><?= esc_html(pt_copy($copy, 'booking_company')) ?></label>
              <input
                id="booking-company"
                type="text"
                tabindex="-1"
                autocomplete="off"
                x-model="company"
              />
            </div>

            <div>
              <label class="label" for="booking-name" ><?= esc_html(pt_copy($copy, 'form_label_name', 'Имя')) ?></label>
              <input
                id="booking-name"
                x-ref="nameInput"
                type="text"
                class="field"
                placeholder="<?= pt_attr(pt_copy($copy, 'form_placeholder_name', 'Как к вам обращаться')) ?>"
                autocomplete="name"
                x-model="name"
                @input="errors.name = ''"
              />
              <p x-show="errors.name" x-cloak class="mt-1 text-[11px] font-semibold text-red-600" x-text="errors.name"></p>
            </div>

            <div>
              <label class="label" for="booking-phone" ><?= esc_html(pt_copy($copy, 'form_label_phone', 'Телефон')) ?></label>
              <input
                id="booking-phone"
                type="tel"
                class="field"
                placeholder="<?= pt_attr(pt_copy($copy, 'form_placeholder_phone', '+7 (___) ___-__-__')) ?>"
                autocomplete="tel"
                inputmode="tel"
                :value="phone"
                @input="onPhoneInput($event)"
                @focus="errors.phone = ''"
              />
              <p x-show="errors.phone" x-cloak class="mt-1 text-[11px] font-semibold text-red-600" x-text="errors.phone"></p>
            </div>

            <div>
              <label class="label" for="booking-comment"><span ><?= esc_html(pt_copy($copy, 'form_label_comment', 'Комментарий')) ?></span> <span class="normal-case tracking-normal text-ink/30" ><?= esc_html(pt_copy($copy, 'form_optional', 'необязательно')) ?></span></label>
              <textarea
                id="booking-comment"
                rows="2"
                class="field resize-none"
                placeholder="<?= pt_attr(pt_copy($copy, 'form_placeholder_comment', 'Номер рейса, адрес отеля, пожелания')) ?>"
                x-model="comment"
              ></textarea>
            </div>

            <label class="flex cursor-pointer items-start gap-2.5 text-[11px] leading-relaxed text-ink/50">
              <input type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 rounded accent-ink" x-model="consent" @change="errors.consent = ''" />
              <span>
                <span ><?= esc_html(pt_copy($copy, 'form_consent_prefix', 'Даю')) ?></span>
                <a href="<?= pt_url(add_query_arg('pt_legal', '1', home_url('/'))) ?>#consent" target="_blank" rel="noopener" class="font-semibold text-ink underline decoration-ink/25 underline-offset-2" ><?= esc_html(pt_copy($copy, 'form_consent_link', 'согласие на обработку персональных данных')) ?></a>
                <span ><?= esc_html(pt_copy($copy, 'form_consent_suffix', '')) ?></span>
              </span>
            </label>
            <p class="text-[11px] leading-relaxed text-ink/50">Подробнее об обработке данных — в <a href="<?= pt_url(add_query_arg('pt_legal', '1', home_url('/'))) ?>#privacy" target="_blank" rel="noopener" class="font-semibold underline underline-offset-2">политике конфиденциальности</a>.</p>
            <p x-show="errors.consent" x-cloak class="-mt-2 text-[11px] font-semibold text-red-600" x-text="errors.consent"></p>

            <p x-show="submitError" x-cloak role="alert" aria-live="polite" class="text-[12px] font-semibold leading-relaxed text-red-600" x-text="submitError"></p>

            <button type="submit" class="btn btn-accent btn-lg w-full disabled:cursor-not-allowed disabled:opacity-60" :disabled="submitting || !canBook">
              <span x-text="submitting ? copyText('ui_sending') : copyText('ui_send')"></span>
              <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-arrow-right" /></svg>
            </button>
            <p class="text-center text-[10px] text-ink/35" ><?= esc_html(pt_copy($copy, 'booking_prepay_note', 'Предоплата не нужна. Оплата водителю после поездки.')) ?></p>
          </form>
        </div>
      </div>
    </div>

    <!-- ============ SUCCESS MODAL ============ -->
    <div
      x-show="successOpen"
      x-cloak
      class="fixed inset-0 z-[70] overflow-y-auto"
      role="dialog"
      aria-modal="true"
      aria-labelledby="success-title"
    >
      <div class="absolute inset-0 bg-ink/70 backdrop-blur-sm" @click="closeSuccess()"></div>
      <div class="relative mx-auto flex min-h-full max-w-lg items-center px-4 py-8">
        <div x-show="successOpen" x-transition class="w-full rounded-3xl bg-white p-5 shadow-2xl sm:p-7">
          <div class="flex items-start justify-between gap-4">
            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600">
              <svg class="icon h-6 w-6" aria-hidden="true"><use href="#i-check" /></svg>
            </span>
            <button
              type="button"
              class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-ink/10 text-ink/50 transition hover:bg-paper hover:text-ink"
              @click="closeSuccess()"
              aria-label="<?= pt_attr(pt_copy($copy, 'ui_close')) ?>"
            >
              <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-close" /></svg>
            </button>
          </div>

          <h2 id="success-title" class="mt-4 text-2xl font-extrabold tracking-tight" x-text="order && order.delivered ? copyText('ui_success_delivered') : copyText('ui_success_draft')"><?= esc_html(pt_copy($copy, 'ui_success_draft')) ?></h2>
          <p x-show="order && order.delivered" class="mt-1.5 text-[13px] leading-relaxed text-ink/50">
            <span ><?= esc_html(pt_copy($copy, 'success_number_label', 'Номер')) ?></span>
            <strong class="text-ink" x-text="order ? order.id : ''"></strong>.
            <span ><?= esc_html(pt_copy($copy, 'success_text_delivered', 'Мы получили заявку — менеджер перезвонит в течение 10 минут и подтвердит бронирование.')) ?></span>
          </p>
          <p x-show="!order || !order.delivered" class="mt-1.5 text-[13px] leading-relaxed text-ink/50">
            <span ><?= esc_html(pt_copy($copy, 'success_number_label', 'Номер')) ?></span>
            <strong class="text-ink" x-text="order ? order.id : ''"></strong>.
            <span ><?= esc_html(pt_copy($copy, 'success_text_pending', 'Отправьте её нам в удобном мессенджере — менеджер подтвердит бронирование в течение 10 минут.')) ?></span>
          </p>

          <div class="mt-4 rounded-2xl bg-paper p-4 text-[12px] leading-relaxed text-ink/65">
            <p class="whitespace-pre-line" x-text="orderSummary"></p>
            <div class="mt-2 flex items-center justify-between border-t border-ink/10 pt-2">
              <span class="text-[11px] font-semibold text-ink/40" ><?= esc_html(pt_copy($copy, 'calc_total', 'Итого')) ?></span>
              <span class="text-lg font-extrabold capitalize text-ink" x-text="order ? order.price : ''"></span>
            </div>
          </div>

          <div class="mt-4 space-y-2" x-show="!order || !order.delivered">
            <?php if (!empty($site['max'])): ?><a href="<?= pt_url(pt_max_href($site)) ?>" target="_blank" rel="noopener" class="btn btn-accent w-full">
              <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-max" /></svg>
              <span ><?= esc_html(pt_copy($copy, 'success_max', 'Отправить в MAX')) ?></span>
            </a><?php endif; ?>
            <div class="grid grid-cols-2 gap-2">
              <a :href="tgHref" target="_blank" rel="noopener" class="btn btn-ink">
                <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-telegram" /></svg>
                <span ><?= esc_html(pt_copy($copy, 'contact_telegram', 'Telegram')) ?></span>
              </a>
              <button type="button" class="btn btn-outline" @click="copyOrder()">
                <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-copy" /></svg>
                <span x-text="copied ? copyText('ui_copied') : copyText('ui_copy')"></span>
              </button>
            </div>
          </div>

          <div class="mt-4 flex flex-col gap-2 border-t border-ink/10 pt-4 text-center">
            <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="text-[12px] font-bold text-ink transition hover:text-ink/60">
              <span ><?= esc_html(pt_copy($copy, 'success_call', 'Или позвоните:')) ?></span> <span ><?= esc_html((string) ($site['phone'] ?? '')) ?></span>
            </a>
            <button type="button" class="text-[11px] text-ink/40 underline underline-offset-2 transition hover:text-ink"  @click="startNewOrder()"><?= esc_html(pt_copy($copy, 'success_new_order', 'Создать ещё одну заявку')) ?></button>
          </div>
        </div>
      </div>
    </div>
<?php endif; ?>
