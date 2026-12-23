      <!-- ============ CALCULATOR ============ -->
      <section id="calculator" class="relative z-20 -mt-24 sm:-mt-28 lg:-mt-32">
        <div class="container-x">
          <div class="card p-4 shadow-soft sm:p-6 lg:p-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
              <div>
                <p class="eyebrow">
                  <span class="h-px w-6 bg-accent"></span>
                  <span ><?= esc_html(pt_copy($copy, 'calc_eyebrow', 'Онлайн-калькулятор')) ?></span>
                </p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl" ><?= esc_html(pt_copy($copy, 'calc_title', 'Рассчитайте поездку')) ?></h2>
              </div>
              <div class="flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[11px] font-bold text-emerald-700">
                <svg class="icon h-3.5 w-3.5" aria-hidden="true"><use href="#i-clock" /></svg>
                <span ><?= esc_html(pt_copy($copy, 'calc_badge', 'Заявка за 2 минуты')) ?></span>
              </div>
            </div>

            <!-- route map -->
            <div class="map-shell isolate relative mt-6 overflow-hidden rounded-2xl border border-ink/10 bg-sand">
              <div x-ref="map" class="z-0 h-[240px] w-full sm:h-[320px] lg:h-[360px]"></div>

              <div class="pointer-events-none absolute right-3 top-3 flex flex-wrap items-center justify-end gap-2">
                <span x-show="routeInfo" x-cloak class="chip border-transparent bg-white/95 shadow-sm backdrop-blur">
                  <svg class="icon h-3.5 w-3.5 text-ink/40" aria-hidden="true"><use href="#i-route" /></svg>
                  <span x-text="routeInfo ? routeKmLabel : ''"></span>
                </span>
                <span x-show="routeInfo" x-cloak class="chip border-transparent bg-white/95 shadow-sm backdrop-blur">
                  <svg class="icon h-3.5 w-3.5 text-ink/40" aria-hidden="true"><use href="#i-clock" /></svg>
                  <span x-text="durationLabel"></span>
                </span>
                <span x-show="isCrossRegion" x-cloak class="chip border-amber-200 bg-amber-50/95 font-semibold text-amber-800 shadow-sm backdrop-blur">
                  <svg class="icon h-3.5 w-3.5" aria-hidden="true"><use :href="activeCrossingMode === 'train' ? '#i-train' : '#i-route'" /></svg>
                  <span x-text="activeCrossingMode === 'train' ? site.copy.calc_crossing_badge_train : site.copy.calc_crossing_badge_bypass"></span>
                </span>
                <span x-show="routeLoading" x-cloak class="chip border-transparent bg-white/95 font-semibold text-amber-700 shadow-sm backdrop-blur">
                  <span ><?= esc_html(pt_copy($copy, 'calc_route_loading', 'Считаем маршрут…')) ?></span>
                </span>
              </div>

              <div
                x-show="!routeInfo && !routeLoading"
                x-cloak
                class="pointer-events-none absolute inset-0 grid place-items-center bg-paper/75 p-6 text-center"
              >
                <p class="max-w-sm text-[13px] leading-snug text-ink/60" ><?= esc_html(pt_copy($copy, 'calc_map_hint', 'Выберите откуда и куда — покажем маршрут на карте и посчитаем километраж по дорогам.')) ?></p>
              </div>

              <p
                x-show="mapFailed"
                x-cloak
                class="pointer-events-none absolute inset-0 grid place-items-center bg-paper/85 p-6 text-center text-[13px] text-ink/60"
              >
                <span ><?= esc_html(pt_copy($copy, 'calc_map_error', 'Карта не загрузилась. Километраж и цена считаются по координатам.')) ?></span>
              </p>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-12 lg:gap-8">
              <!-- left: route + details -->
              <div class="min-w-0 lg:col-span-7">
                <div class="step-label">
                  <span class="step-num">1</span>
                  <span ><?= esc_html(pt_copy($copy, 'calc_step_route', 'Маршрут')) ?></span>
                </div>

                <div class="relative mt-3">
                  <div class="space-y-3">
                    <div class="relative" @click.outside="closeList('from')">
                      <label class="label" for="from" ><?= esc_html(pt_copy($copy, 'calc_from', 'Откуда')) ?></label>
                      <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 h-2.5 w-2.5 -translate-y-1/2 rounded-full bg-emerald-500 ring-4 ring-emerald-500/15"></span>
                        <input
                          id="from"
                          type="text"
                          autocomplete="off"
                          spellcheck="false"
                          placeholder="<?= pt_attr(pt_copy($copy, 'calc_point_placeholder', 'Аэропорт, вокзал или город')) ?>"
                          class="field pl-10 pr-14"
                          x-model="fromName"
                          role="combobox"
                          aria-autocomplete="list"
                          :aria-expanded="listState.from.open ? 'true' : 'false'"
                          @focus="onFieldFocus('from', $event)"
                          @click="onFieldClick('from')"
                          @input="onFieldInput('from', $event)"
                          @keydown="onFieldKeydown('from', $event)"
                        />
                      </div>

                      <div
                        x-show="listState.from.open"
                        x-cloak
                        x-transition.opacity.duration.120ms
                        class="absolute left-0 right-0 top-full z-30 mt-1.5 overflow-hidden rounded-2xl border border-ink/10 bg-white shadow-[0_24px_60px_-24px_rgba(11,20,34,.45)]"
                      >
                        <div class="max-h-72 overflow-y-auto py-1">
                          <template x-for="(p, i) in listFor('from')" :key="p.id">
                            <button
                              type="button"
                              class="flex w-full items-center gap-3 px-3 py-2.5 text-left transition"
                              :class="listState.from.index === i ? 'bg-paper' : 'hover:bg-paper/70'"
                              @click="pickPoint('from', p)"
                              @mouseenter="listState.from.index = i"
                            >
                              <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-paper text-ink/45">
                                <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-sign" /></svg>
                              </span>
                              <span class="min-w-0 flex-1">
                                <span class="block truncate text-[13px] font-semibold text-ink" x-text="p.name"></span>
                                <span class="block truncate text-[11px] text-ink/40" x-text="pointLabel(p)"></span>
                              </span>
                              <svg x-show="isPicked('from', p)" class="icon h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true">
                                <use href="#i-check" />
                              </svg>
                            </button>
                          </template>

                          <p x-show="listFor('from').length === 0" class="px-3 py-3 text-[12px] leading-snug text-ink/45">
                            <span ><?= esc_html(pt_copy($copy, 'calc_point_missing', 'Такой точки нет в списке. Позвоните — рассчитаем маршрут вручную:')) ?></span>
                            <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="font-semibold text-ink underline underline-offset-2" ><?= esc_html((string) ($site['phone'] ?? '')) ?></a>
                          </p>
                        </div>
                      </div>
                    </div>

                    <div class="relative" @click.outside="closeList('to')">
                      <label class="label" for="to" ><?= esc_html(pt_copy($copy, 'calc_to', 'Куда')) ?></label>
                      <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 h-2.5 w-2.5 -translate-y-1/2 rounded-full bg-accent ring-4 ring-accent/20"></span>
                        <input
                          id="to"
                          type="text"
                          autocomplete="off"
                          spellcheck="false"
                          placeholder="<?= pt_attr(pt_copy($copy, 'calc_point_placeholder', 'Аэропорт, вокзал или город')) ?>"
                          class="field pl-10 pr-14"
                          x-model="toName"
                          role="combobox"
                          aria-autocomplete="list"
                          :aria-expanded="listState.to.open ? 'true' : 'false'"
                          @focus="onFieldFocus('to', $event)"
                          @click="onFieldClick('to')"
                          @input="onFieldInput('to', $event)"
                          @keydown="onFieldKeydown('to', $event)"
                        />
                      </div>

                      <div
                        x-show="listState.to.open"
                        x-cloak
                        x-transition.opacity.duration.120ms
                        class="absolute left-0 right-0 top-full z-30 mt-1.5 overflow-hidden rounded-2xl border border-ink/10 bg-white shadow-[0_24px_60px_-24px_rgba(11,20,34,.45)]"
                      >
                        <div class="max-h-72 overflow-y-auto py-1">
                          <template x-for="(p, i) in listFor('to')" :key="p.id">
                            <button
                              type="button"
                              class="flex w-full items-center gap-3 px-3 py-2.5 text-left transition"
                              :class="listState.to.index === i ? 'bg-paper' : 'hover:bg-paper/70'"
                              @click="pickPoint('to', p)"
                              @mouseenter="listState.to.index = i"
                            >
                              <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-paper text-ink/45">
                                <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-sign" /></svg>
                              </span>
                              <span class="min-w-0 flex-1">
                                <span class="block truncate text-[13px] font-semibold text-ink" x-text="p.name"></span>
                                <span class="block truncate text-[11px] text-ink/40" x-text="pointLabel(p)"></span>
                              </span>
                              <svg x-show="isPicked('to', p)" class="icon h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true">
                                <use href="#i-check" />
                              </svg>
                            </button>
                          </template>

                          <p x-show="listFor('to').length === 0" class="px-3 py-3 text-[12px] leading-snug text-ink/45">
                            <span ><?= esc_html(pt_copy($copy, 'calc_point_missing', 'Такой точки нет в списке. Позвоните — рассчитаем маршрут вручную:')) ?></span>
                            <a href="tel:<?= pt_attr($site['phoneHref']) ?>" class="font-semibold text-ink underline underline-offset-2" ><?= esc_html((string) ($site['phone'] ?? '')) ?></a>
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>

                  <button
                    type="button"
                    @click="swap()"
                    class="absolute right-2 top-1/2 z-10 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-full border border-ink/10 bg-white text-ink/60 shadow-sm transition hover:rotate-180 hover:text-ink"
                    aria-label="<?= pt_attr(pt_copy($copy, 'ui_swap_points')) ?>"
                  >
                    <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-swap" /></svg>
                  </button>
                </div>

                <div x-show="isCrossRegion" x-cloak class="mt-4 rounded-2xl border border-amber-200 bg-amber-50/70 p-3">
                  <div class="flex items-start gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-amber-100 text-amber-700">
                      <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-train" /></svg>
                    </span>
                    <div class="min-w-0">
                      <p class="text-[12px] font-extrabold leading-snug text-amber-900" ><?= esc_html(pt_copy($copy, 'calc_crossing_title', 'Керченский мост закрыт для автомобилей')) ?></p>
                      <p class="mt-0.5 text-[11px] leading-snug text-amber-800/80" ><?= esc_html(pt_copy($copy, 'calc_crossing_text', 'Выберите, как пересечь пролив: в объезд по материку или с пересадкой на поезд. Цена и маршрут на карте пересчитаются.')) ?></p>
                    </div>
                  </div>
                  <div class="mt-3 grid gap-2" :class="trainAvailable ? 'grid-cols-2' : 'grid-cols-1'">
                    <button
                      type="button"
                      @click="crossingMode = 'bypass'"
                      class="rounded-xl border p-2.5 text-left transition"
                      :class="activeCrossingMode === 'bypass' ? 'border-ink bg-ink text-white shadow-[0_18px_40px_-24px_rgba(11,20,34,.9)]' : 'border-ink/10 bg-white hover:border-ink/30'"
                    >
                      <span class="flex items-center gap-1.5 text-[12px] font-extrabold leading-tight">
                        <svg class="icon h-3.5 w-3.5" aria-hidden="true"><use href="#i-route" /></svg>
                        <span ><?= esc_html(pt_copy($copy, 'calc_crossing_bypass', 'В объезд')) ?></span>
                      </span>
                      <span class="mt-1 block text-[10px] leading-none" :class="activeCrossingMode === 'bypass' ? 'text-white/55' : 'text-ink/40'" ><?= esc_html(pt_copy($copy, 'calc_crossing_bypass_sub', 'по материку')) ?></span>
                    </button>
                    <button
                      type="button"
                      x-show="trainAvailable"
                      @click="crossingMode = 'train'"
                      class="rounded-xl border p-2.5 text-left transition"
                      :class="activeCrossingMode === 'train' ? 'border-ink bg-ink text-white shadow-[0_18px_40px_-24px_rgba(11,20,34,.9)]' : 'border-ink/10 bg-white hover:border-ink/30'"
                    >
                      <span class="flex items-center gap-1.5 text-[12px] font-extrabold leading-tight">
                        <svg class="icon h-3.5 w-3.5" aria-hidden="true"><use href="#i-train" /></svg>
                        <span ><?= esc_html(pt_copy($copy, 'calc_crossing_train', 'С поездом')) ?></span>
                      </span>
                      <span class="mt-1 block text-[10px] leading-none" :class="activeCrossingMode === 'train' ? 'text-white/55' : 'text-ink/40'" ><?= esc_html(pt_copy($copy, 'calc_crossing_train_sub', 'через мост')) ?></span>
                    </button>
                  </div>
                  <p x-show="activeCrossingMode === 'bypass'" class="mt-2.5 text-[11px] leading-snug text-ink/60">
                    <span x-text="routeInfo ? routeKmLabel + ' · ' + durationLabel : copyText('ui_calculating_bypass')"></span>
                  </p>
                  <div x-show="activeCrossingMode === 'train'" x-cloak>
                    <p class="mt-2.5 text-[11px] leading-snug text-ink/60" ><?= esc_html(pt_copy($copy, 'calc_crossing_train_note', 'До станции — на автомобиле, через мост — на поезде, на другой стороне встречает другой автомобиль. Билеты на поезд пассажир покупает отдельно.')) ?></p>
                    <p class="mt-1 text-[10px] leading-snug text-ink/40" x-text="trainFromPoint && trainToPoint ? copyText('ui_stations') + trainFromPoint.name + ' → ' + trainToPoint.name : ''"></p>
                  </div>
                </div>

                <div class="mt-4">
                  <p class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-ink/35" ><?= esc_html(pt_copy($copy, 'calc_popular', 'Часто заказывают')) ?></p>
                  <div class="mt-2 flex flex-wrap gap-2">
                    <template x-for="r in quickRoutes" :key="r.from.id + '-' + r.to.id">
                      <button
                        type="button"
                        @click="setRoute(r.from.id, r.to.id)"
                        class="flex items-center gap-1.5 rounded-full border border-ink/10 bg-paper px-3 py-1.5 text-[11px] font-semibold text-ink/65 transition hover:border-ink/30 hover:text-ink"
                      >
                        <span x-text="r.from.name"></span>
                        <svg class="icon h-3 w-3 text-ink/30" aria-hidden="true"><use href="#i-arrow-right" /></svg>
                        <span x-text="r.to.name"></span>
                      </button>
                    </template>
                  </div>
                </div>

                <div class="step-label mt-6">
                  <span class="step-num">2</span>
                  <span ><?= esc_html(pt_copy($copy, 'calc_step_when', 'Когда')) ?></span>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3">
                  <div>
                    <label class="label" for="date" ><?= esc_html(pt_copy($copy, 'calc_date', 'Дата')) ?></label>
                    <input id="date" type="date" class="field" :min="today" x-model="date" />
                    <p x-show="errors.date" x-cloak class="mt-1 text-[11px] font-semibold text-red-600" x-text="errors.date"></p>
                  </div>
                  <div>
                    <label class="label" for="time" ><?= esc_html(pt_copy($copy, 'calc_time', 'Время')) ?></label>
                    <input id="time" type="time" class="field" x-model="time" />
                    <p x-show="errors.time" x-cloak class="mt-1 text-[11px] font-semibold text-red-600" x-text="errors.time"></p>
                  </div>
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                  <div class="flex items-center justify-between rounded-xl border border-ink/15 px-3 py-2">
                    <span class="flex items-center gap-2 text-[13px] font-semibold text-ink/75">
                      <svg class="icon h-4 w-4 text-ink/40" aria-hidden="true"><use href="#i-users" /></svg>
                      <span ><?= esc_html(pt_copy($copy, 'calc_passengers', 'Пассажиры')) ?></span>
                    </span>
                    <div class="flex items-center gap-1">
                      <button
                        type="button"
                        @click="stepPax(-1)"
                        :disabled="passengers <= 1"
                        class="grid h-8 w-8 place-items-center rounded-lg border border-ink/10 bg-paper text-ink transition hover:bg-sand disabled:opacity-30"
                        aria-label="<?= pt_attr(pt_copy($copy, 'ui_less_passengers')) ?>"
                      >
                        <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-minus" /></svg>
                      </button>
                      <span class="w-7 text-center text-sm font-extrabold" x-text="passengers"></span>
                      <button
                        type="button"
                        @click="stepPax(1)"
                        :disabled="passengers >= maxPassengers"
                        class="grid h-8 w-8 place-items-center rounded-lg border border-ink/10 bg-paper text-ink transition hover:bg-sand disabled:opacity-30"
                        aria-label="<?= pt_attr(pt_copy($copy, 'ui_more_passengers')) ?>"
                      >
                        <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-plus" /></svg>
                      </button>
                    </div>
                  </div>

                  <label class="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-ink/15 px-3 py-2">
                    <span class="flex items-center gap-2 text-[13px] font-semibold text-ink/75">
                      <span ><?= esc_html(pt_copy($copy, 'calc_round_trip', 'Туда и обратно')) ?></span>
                      <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-extrabold text-emerald-700" x-text="`×${calc.round_trip_factor}`"></span>
                    </span>
                    <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition" :class="roundTrip ? 'bg-ink' : 'bg-ink/15'">
                      <span class="absolute h-5 w-5 rounded-full bg-white shadow transition" :class="roundTrip ? 'translate-x-[22px]' : 'translate-x-0.5'"></span>
                    </span>
                    <input type="checkbox" class="sr-only" x-model="roundTrip" />
                  </label>
                </div>

                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-[12px] text-ink/60">
                  <label class="flex cursor-pointer items-center gap-2">
                    <input type="checkbox" class="h-4 w-4 rounded accent-ink" x-model="childSeat" />
                    <span ><?= esc_html(pt_copy($copy, 'calc_child_seat', 'Детское кресло')) ?></span> <span class="text-ink/35" x-text="calc.child_seat_price ? `+${money(calc.child_seat_price)}` : copyText('ui_free')"></span>
                  </label>
                  <label class="flex cursor-pointer items-center gap-2">
                    <input type="checkbox" class="h-4 w-4 rounded accent-ink" x-model="extraStop" />
                    <span ><?= esc_html(pt_copy($copy, 'calc_extra_stop', 'Доп. остановка')) ?></span> <span class="text-ink/35" x-text="`+${money(calc.extra_stop_price)}`"></span>
                  </label>
                </div>

                <div x-show="routeInfo" x-cloak class="mt-4 flex flex-wrap items-center gap-2">
                  <span class="chip">
                    <svg class="icon h-3.5 w-3.5 text-ink/40" aria-hidden="true"><use href="#i-route" /></svg>
                    <span x-text="routeInfo ? routeKmLabel : ''"></span>
                  </span>
                  <span class="chip">
                    <svg class="icon h-3.5 w-3.5 text-ink/40" aria-hidden="true"><use href="#i-clock" /></svg>
                    <span x-text="durationLabel"></span>
                  </span>
                  <span class="chip border-emerald-200 bg-emerald-50 text-emerald-700">
                    <svg class="icon h-3.5 w-3.5" aria-hidden="true"><use href="#i-shield" /></svg>
                    <span ><?= esc_html(pt_copy($copy, 'calc_fixed_price', 'Фиксированная цена')) ?></span>
                  </span>
                </div>
                <p x-show="!routeInfo" x-cloak class="mt-4 text-[12px] text-ink/40">
                  <span ><?= esc_html(pt_copy($copy, 'calc_route_hint', 'Выберите откуда и куда из подсказок — покажем расстояние, время в пути и цену.')) ?></span>
                </p>

                <div class="mt-6 rounded-2xl border border-ink/10 bg-paper/70 p-4">
                  <p class="text-[10px] font-extrabold uppercase tracking-[0.14em] text-ink/35" ><?= esc_html(pt_copy($copy, 'calc_included_title', 'В стоимость уже входит')) ?></p>
                  <ul class="mt-3 grid gap-2 text-[12px] leading-snug text-ink/60 sm:grid-cols-2">
                    <li class="flex items-start gap-2">
                      <svg class="icon mt-px h-3.5 w-3.5 shrink-0 text-emerald-600" aria-hidden="true"><use href="#i-check" /></svg>
                      <span ><?= esc_html(pt_copy($copy, 'calc_included_1', 'Ожидание рейса — 60 минут бесплатно')) ?></span>
                    </li>
                    <li class="flex items-start gap-2">
                      <svg class="icon mt-px h-3.5 w-3.5 shrink-0 text-emerald-600" aria-hidden="true"><use href="#i-check" /></svg>
                      <span ><?= esc_html(pt_copy($copy, 'calc_included_2', 'Встреча с табличкой и помощь с багажом')) ?></span>
                    </li>
                    <li class="flex items-start gap-2">
                      <svg class="icon mt-px h-3.5 w-3.5 shrink-0 text-emerald-600" aria-hidden="true"><use href="#i-check" /></svg>
                      <span ><?= esc_html(pt_copy($copy, 'calc_included_3', 'Детское кресло — бесплатно по запросу')) ?></span>
                    </li>
                    <li class="flex items-start gap-2">
                      <svg class="icon mt-px h-3.5 w-3.5 shrink-0 text-emerald-600" aria-hidden="true"><use href="#i-check" /></svg>
                      <span ><?= esc_html(pt_copy($copy, 'calc_included_4', 'Оплата только после поездки')) ?></span>
                    </li>
                  </ul>
                </div>
              </div>

              <!-- right: tariffs + total -->
              <div class="min-w-0 lg:col-span-5 lg:border-l lg:border-ink/10 lg:pl-8">
                <div class="flex items-center justify-between">
                  <div class="step-label">
                    <span class="step-num">3</span>
                    <span ><?= esc_html(pt_copy($copy, 'calc_step_car', 'Авто')) ?></span>
                  </div>
                  <span class="text-[10px] font-semibold uppercase tracking-wider text-ink/35" ><?= esc_html(pt_copy($copy, 'calc_price_per_trip', 'Цена за поездку')) ?></span>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-2.5">
                  <template x-for="t in tariffOptions" :key="t.id">
                    <button
                      type="button"
                      @click="selectTariff(t)"
                      :disabled="!t.fits"
                      class="relative rounded-xl border p-3 text-left transition"
                      :class="[
                        tariffId === t.id ? 'border-ink bg-ink text-white shadow-[0_18px_40px_-24px_rgba(11,20,34,.9)]' : 'border-ink/10 bg-white hover:border-ink/30',
                        !t.fits ? 'cursor-not-allowed opacity-40' : ''
                      ]"
                    >
                      <span class="flex items-start justify-between gap-1">
                        <span class="text-[13px] font-extrabold leading-tight" x-text="t.name"></span>
                        <svg x-show="tariffId === t.id" class="icon h-3.5 w-3.5 shrink-0 text-accent" aria-hidden="true">
                          <use href="#i-check" />
                        </svg>
                      </span>
                      <span class="mt-1 block text-[10px] leading-none" :class="tariffId === t.id ? 'text-white/50' : 'text-ink/40'">
                        <span x-text="seatsLabel(t.seats)"></span> · <span x-text="t.bags + copyText('ui_baggage_short')"></span>
                      </span>
                      <span class="mt-2 block text-[14px] font-extrabold leading-none" :class="tariffId === t.id ? 'text-accent' : 'text-ink'">
                        <span x-show="t.onRequest && t.price == null"><?= esc_html(pt_copy($copy, 'ui_on_request')) ?></span>
                        <span x-show="!t.onRequest || t.price != null" x-text="t.price ? money(t.price) : '—'"></span>
                      </span>
                      <span x-show="!t.fits" class="absolute inset-0 grid place-items-center rounded-xl bg-white/75 text-[10px] font-extrabold text-ink/60">
                        <?= esc_html(pt_copy($copy, 'ui_few_seats')) ?>
                      </span>
                    </button>
                  </template>

                  <a
                    href="#contacts"
                    class="rounded-xl border border-dashed border-ink/25 bg-paper/60 p-3 text-left transition hover:border-ink/50"
                  >
                    <span class="flex items-center gap-1.5 text-[12px] font-extrabold leading-tight">
                      <svg class="icon h-3.5 w-3.5 text-ink/50" aria-hidden="true"><use href="#i-sign" /></svg>
                      <span ><?= esc_html(pt_copy($copy, 'calc_help_title', 'Поможем выбрать')) ?></span>
                    </span>
                    <span class="mt-1 block text-[10px] leading-snug text-ink/45" ><?= esc_html(pt_copy($copy, 'calc_help_text', 'Подберём авто под багаж и маршрут')) ?></span>
                    <span class="mt-2 block text-[11px] font-extrabold text-ink underline decoration-ink/20 underline-offset-2">
                      <span ><?= esc_html((string) ($site['phone'] ?? '')) ?></span>
                    </span>
                  </a>
                </div>

                <div class="mt-4 rounded-2xl bg-paper p-4 sm:p-5">
                  <p x-show="routeLoading" x-cloak class="mb-2 flex items-center gap-1.5 text-[11px] font-semibold text-amber-700">
                    <svg class="icon h-3.5 w-3.5 animate-pulse" aria-hidden="true"><use href="#i-route" /></svg>
                    <span ><?= esc_html(pt_copy($copy, 'calc_checking_km', 'Уточняем километраж по дорогам…')) ?></span>
                  </p>
                  <div class="space-y-1.5 text-[13px]">
                    <div class="flex items-center justify-between gap-3 text-ink/50">
                      <span ><?= esc_html(pt_copy($copy, 'calc_summary_route', 'Маршрут')) ?></span>
                      <span class="text-right font-semibold text-ink" x-text="routeInfo ? routeKmLabel + ' · ' + durationLabel : '—'"></span>
                    </div>
                    <div x-show="isCrossRegion" x-cloak class="flex items-center justify-between gap-3 text-ink/50">
                      <span ><?= esc_html(pt_copy($copy, 'calc_summary_crossing', 'Через пролив')) ?></span>
                      <span class="text-right font-semibold text-ink" x-text="activeCrossingMode === 'train' ? copyText('ui_auto_train') : copyText('ui_cross_bypass')"></span>
                    </div>
                    <template x-if="activeCrossingMode === 'train' && trainPriceParts.length">
                      <div class="space-y-1">
                        <template x-for="part in trainPriceParts" :key="part.from + part.to">
                          <div class="flex items-center justify-between gap-3 pl-2 text-[11px] text-ink/45">
                            <span class="truncate" x-text="pointName(part.from) + ' → ' + pointName(part.to)"></span>
                            <span class="shrink-0" x-text="part.km + copyText('ui_km') + ' · ' + money(part.basePrice)"></span>
                          </div>
                        </template>
                      </div>
                    </template>
                    <div class="flex items-center justify-between gap-3 text-ink/50">
                      <span ><?= esc_html(pt_copy($copy, 'calc_summary_tariff', 'Тариф')) ?></span>
                      <span class="font-semibold text-ink" x-text="selectedTariff ? selectedTariff.name : '—'"></span>
                    </div>
                    <div x-show="roundTrip" x-cloak class="flex items-center justify-between gap-3 text-ink/50">
                      <span ><?= esc_html(pt_copy($copy, 'calc_summary_round_trip', 'Туда и обратно')) ?></span>
                      <span class="font-semibold text-emerald-700" x-text="`×${calc.round_trip_factor}`"></span>
                    </div>
                    <div x-show="childSeat" x-cloak class="flex items-center justify-between gap-3 text-ink/50">
                      <span ><?= esc_html(pt_copy($copy, 'calc_summary_child_seat', 'Детское кресло')) ?></span>
                      <span class="font-semibold text-ink" x-text="calc.child_seat_price ? `+${money(calc.child_seat_price)}` : copyText('ui_free')"></span>
                    </div>
                    <div x-show="extraStop" x-cloak class="flex items-center justify-between gap-3 text-ink/50">
                      <span ><?= esc_html(pt_copy($copy, 'calc_summary_extra_stop', 'Доп. остановка')) ?></span>
                      <span class="font-semibold text-ink" x-text="`+${money(calc.extra_stop_price)}`"></span>
                    </div>
                  </div>

                  <div class="mt-3 flex items-end justify-between border-t border-ink/10 pt-3">
                    <span class="text-[13px] font-semibold text-ink/50" ><?= esc_html(pt_copy($copy, 'calc_total', 'Итого')) ?></span>
                    <span class="text-[26px] font-extrabold leading-none tracking-tight" x-text="totalLabel"></span>
                  </div>

                  <button type="button" class="btn btn-accent btn-lg mt-4 w-full" :disabled="!canBook" @click="openBooking()">
                    <span ><?= esc_html(pt_copy($copy, 'calc_book', 'Забронировать')) ?></span>
                    <svg class="icon h-4 w-4" aria-hidden="true"><use href="#i-arrow-right" /></svg>
                  </button>
                  <p class="mt-2.5 text-center text-[11px] text-ink/40" ><?= esc_html(pt_copy($copy, 'calc_prepay_note', 'Без предоплаты · оплата водителю после поездки')) ?></p>
                </div>
              </div>
            </div>
          </div>

          <!-- stats -->
          <?php if (!empty($site['stats'])): ?>
          <div class="mt-6 grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-ink/10 bg-ink/10 sm:grid-cols-4">
            <?php
if (!defined('ABSPATH')) {
    exit;
}
 foreach (($site['stats'] ?? []) as $stat): ?>
              <div class="bg-paper px-4 py-4 text-center sm:px-5">
                <div class="text-lg font-extrabold tracking-tight sm:text-xl"><?= esc_html((string) ($stat['value'] ?? '')) ?></div>
                <div class="mt-0.5 text-[11px] leading-tight text-ink/45"><?= esc_html((string) ($stat['label'] ?? '')) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </section>
