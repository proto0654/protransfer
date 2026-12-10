# WordPress admin: sections and workflows

This is an operator guide to the current Protransfer staging site. The quoted labels below are the Russian labels in the admin interface. Use the [staging site](https://protransfer.weblaba.ru/) and its [WordPress admin](https://protransfer.weblaba.ru/wp-admin/). Credentials are stored outside Git as described in [staging operations](WORDPRESS-STAGING.md).

**Current boundary:** the site is a staging/demo environment. Prices, contacts, reviews and legal documents need business approval. Saving an editor change affects the staging site and the data used by the local frontend; Git deployment updates code, while editor content and media are stored on the staging server. A form submission on the site creates a «Заявка» in WordPress and, on production, sends a Telegram notification when the bot settings are filled. Staging stores orders but suppresses notifications (see [staging operations](WORDPRESS-STAGING.md)).

## Find the right section

| Admin section | What it controls | Typical task |
|---|---|---|
| «Контент сайта» → «Настройки сайта» | Shared contacts, homepage copy, collections, SEO, hero image and legal text | Change a phone number, heading or photo |
| «Контент сайта» → «Популярные направления» | Homepage route cards, their order and the tariff used for their prices | Add a route card to the homepage |
| «Точки» | Places offered by the route picker, their coordinates and search aliases | Add an airport, station or city |
| «Маршруты» | Fallback distances, route-specific prices, calculator/homepage/route-page flags and Kerch Strait settings | Set a fixed price for a route, add it to the homepage or create its landing page |
| «Тарифы» | Vehicle classes, capacity, photos and pricing inputs | Change the minimum price or add a class |
| «Тарифы» → «Калькулятор» | Saved global calculation settings | Change rounding or an option price |
| «Тарифы» → «Проверка расчёта» | Interactive quote preview and global settings | Test a route and understand the formula |
| «Вопросы и ответы» | Question titles and answers | Add or edit a question |
| «Отзывы» | Review author and review fields | Edit a review |
| «Заявки» | Incoming orders, their prices, statuses and notification state | Inspect a new booking, confirm or cancel it, diagnose a Telegram failure |
| «Медиафайлы» | WordPress media library | Upload and reuse images |

Standard WordPress items such as «Записи», «Страницы», «Комментарии», «Внешний вид», «Плагины», «Пользователи» and «Настройки» also appear. They are WordPress administration areas; the landing's main editor is the project-specific menu above, not the default sample post or page. Do not change themes, plugin activation, users, permalinks or indexing settings as part of ordinary content editing.

## General workflow for an editor

1. Open the relevant section and select an existing record, or use its «Добавить» command.
2. Edit the named fields. For groups with multiple rows, add, edit, remove or reorder rows in the group editor as needed.
3. Save using the applicable button: «Обновить»/«Опубликовать» for a record, or «Сохранить изменения» for an options screen. The debugger has its own «Сохранить настройки» button.
4. Open or refresh the staging landing and check the changed section. For local development, reload the local page too; it reads the same staging backend through the development proxy.

All project post types use the named project boxes only. The standard «Произвольные поля» (Custom Fields) panel is not available on these screens, so there is no second, technical place to edit the same values. Carbon Fields controls and messages (for example «Добавить», «Свернуть все») follow the Russian admin language.

Only published points, tariffs, FAQs and reviews are read into the public data. Page attributes/order can affect the display order; check the landing after changing it. Avoid changing a point's slug after routes refer to it, because route rows store that slug as text.

## «Контент сайта» → «Настройки сайта»

Click «Контент сайта» to open the existing «Настройки сайта» record directly. Open «Контактные данные» for the phone, phone link, Telegram, MAX, email, address and hours. Update both phone fields when the number changes. Telegram is a handle and MAX is a full URL such as `https://web.max.ru/888630310`. Check the messenger buttons on the site after editing. Email and address are optional: an empty field hides that contact card together with the footer email link, so the remaining cards close up instead of showing an empty value.

«Интеграции» contains the Yandex Maps key and the bot tokens and chat IDs for order notifications. See the notification instructions under «Заявки».

Edit the brand and tagline in «Бренд», and edit the displayed rating and review count in «Отзывы». Repeatable rows sit with the copy for their section. Find «Статистика» in «Первый экран», «Преимущества» in «Преимущества», «Шаги» in «Как это работает», and «Услуги» and «Оплата» in «Услуги». Their content and order feed the homepage lists. Keep an existing icon identifier when changing only text.

Boxes named «Лендинг: …» contain the visible landing copy by section: «Первый экран», «Навигация», «Преимущества», «Автопарк», «Направления», «Как это работает», «Услуги», «Отзывы», «Вопросы и ответы», «Калькулятор», «Бронирование», «Бренд», «Контакты», «Подвал» and «Документы». The box «Лендинг: Контакты и связь» contains additional contact/call-to-action text. The hero title is split into beginning, highlighted word and ending. The copy boxes cover the static visible text of the landing: header and mobile navigation, section headings and subtitles, calculator step labels and options, the booking dialog with its form labels and placeholders, contact-card captions, footer navigation and legal link labels. A placeholder field changes the grey hint inside a calculator or booking input. Values assembled from live records — prices, selected point and tariff names, review and FAQ content, rating and kilometre counts — are not copy fields; edit the source record instead. Captions inside the repeated tariff-card template and dynamic button states also stay in code.

To find a specific line, open the box for its section — «Навигация» for the header and mobile menu, «Калькулятор» for the calculation form, «Бронирование» for the booking dialog and form, «Подвал» for footer links — then scan the field labels, which name the visible location. The sticky tab strip opens any box directly.

«Поисковые системы и обложка» contains the SEO title/description and the first-screen image. Pick an image from the media library and save the record. An unset hero image falls back to the image in the built site. The two social cover fields select separate media-library images for the homepage and all other pages; when empty, the theme uses its bundled social covers. These fields do not change the first-screen image. The legal copy in «Лендинг: Документы» feeds the WordPress documents page; have the business owner approve its contents before public use.

For landing-copy fields, an unset field uses initial text; an explicitly saved empty field can be empty on the site. Verify the visible result after saving. The MVP snapshot under `mvp/` is historical and is not the source of the WordPress landing.

### Navigating the settings screen

A sticky strip of tabs sits above the first project box. It has one entry per project box. The tab «Первый экран» opens «Лендинг: Первый экран», while «Контактные данные» and «Поисковые системы и обложка» keep their full headings. Selecting a tab shows that box. The standard WordPress panels, including «Опубликовать», «Ярлык» and «Настройки экрана», remain visible.

The active tab is highlighted. Its identifier is stored in the URL hash, for example `#pt-settings-pervyy-ekran`, so a link can open one group directly, and the last opened group is also remembered in the browser's local storage for the current WordPress user. A reload therefore returns to the same group. Use the arrow keys to move between tabs and Enter or Space to open the focused tab.

A red dot on a tab means that the group contains edits whose current values differ from the values loaded with the page; the same mark appears if a repeatable row is removed or duplicated. If any group still has such edits, leaving the page triggers the browser's standard unsaved-changes prompt. «Обновить» or «Опубликовать» saves and clears the marks. Do not use the prompt as a substitute for saving: it only warns, and it does not keep a copy of the draft.

On wide screens, plain single-line text, number and checkbox fields in a project box are arranged two per row to shorten the group. Text areas, images and repeatable/complex rows keep their full width and existing field proportions.

### Scenario: change contacts

1. Open «Контент сайта» → «Настройки сайта» → «Контактные данные».
2. Update the visible phone, its link value, and any affected messenger/email fields.
3. Click «Обновить», reload the landing, and test the phone and messenger links. Do not rely only on the text displayed in the editor.

## «Точки»

Each published point represents a named place that can be selected in the calculator. Its record has a title, an optional linked settlement, latitude, longitude and «Варианты поиска». Coordinates drive map placement and distance estimation; search variants are alternate names. The former point type field was removed: a point is identified by its name alone («станция Керчь-Южная»), and the title is what route lists and the calculator show. The `pt_point_type` taxonomy stays registered only for legacy stored terms; it is hidden from the editor and is not part of the public point payload, so do not look for a type selector in the point screen.

The point screen has no separate city text field and no «Произвольные поля» panel. The city is defined by «Относится к населённому пункту»; legacy city text from older records is kept server-side for unlinked or unavailable parents and is not shown as an editable input. The former «Pt City» field was removed, so do not look for it in the «Точка» box.

### Scenario: add a point

1. Choose «Точки» → «Добавить: Точка» and enter its name. Under «Расположение и принадлежность», optionally select an existing top-level point as its parent. Click the map or drag its marker to set coordinates; manual latitude/longitude fields remain available when the map fails.
2. Add useful «Варианты поиска», one row per variant, when the point is known by other names (for example «жд керчь южная»).
3. Publish the record. Note its slug: route options refer to this identifier, not the displayed title.
4. Refresh the landing and verify search, map placement and a route to another point. The calculator accepts the published point list; it is not a general arbitrary-address geocoder.

Parent choices are published points that do not belong to another point themselves (no stored parent link, or an explicit «не относится»); a linked point is a station, an airport or a district inside its settlement and is not offered as a parent. A point cannot be its own parent or create a cycle. A linked parent supplies its current name; unchanged legacy text is retained for unlinked or unavailable parents. The migration dry run and rollback are documented in [staging operations](WORDPRESS-STAGING.md). If a point is missing, check publication status, search variants and whether the browser is showing the current staging data. Do not assume that changing a title also updates references to its slug.

## «Контент сайта» → «Популярные направления»

Choose «Тариф для цен на карточках» here. Homepage cards and calculator quick picks are selected independently using the corresponding checkboxes in «Маршруты», and follow the route row order. Both points must be published. Use «Изменить заголовок и текст блока» to edit the heading and text.

For an existing installation, transfer the old card list during the deployment of this version: preview with `wp pt migrate-route-lists`, then run `wp pt migrate-route-lists --apply` during an explicitly authorized migration. The command keeps a backup in `pt_route_lists_migration_backup`, preserves route prices, distances and bundled route pages, and recreates the old quick picks when no route flags were in use.

## «Маршруты»

Open «Маршруты» in the main menu. The «Расстояния и цены» tab contains «Км и цены маршрутов», with one row per pair of published points. Each row applies in both directions. The site uses the fallback kilometres until a routing provider supplies a distance.

«Быстрый выбор в калькуляторе» adds the pair to the «Часто заказывают» buttons; «Карточка на главной» adds it to «Популярные направления». These flags work independently. Each complete route row also has a route page. Rows are retained without kilometres or prices; the order of cards and buttons follows the route rows.

- «Цена за весь маршрут — <тариф> (₽)» sets the final price in whole rubles for that pair and tariff. The amount applies to either crossing mode and takes precedence over the tariff minimum, round-trip multiplier, surcharges, rounding and «Цена по запросу». You can save a fixed price without entering kilometres.
- With the fixed price left empty, «₽/км — <тариф>» can replace the tariff's kilometre rate while keeping the usual base, minimum and surcharges. When both price fields are empty, the route uses the tariff's own rate.

The «Керченский пролив» tab contains both train stations, the train and transfer times, and the switch for offering a combined car–train–car trip.

The route editor offers an alphabetical list of published points. If a saved code no longer matches a published point, the list includes a preserving option such as `old-point — точка не найдена`. Restore the point's publication or select a replacement. Renaming a point's title is safe because its code stays the same. If its code (slug) changes, re-select it in every affected row. Row headers show the selected point names and update when a selection changes. A «Км и цены маршрутов» row also shows its distance and own prices. Publishing a tariff adds its two price fields on the next page load.

The per-row «Цены по тарифам» panel groups the two price fields under each tariff. It opens automatically when the row already has a price. «Показать» and «Скрыть» only change the panel's visibility.

For the website calculator, routing is attempted through Yandex when configured, then OSRM; the manual distance or a coordinate-based estimate is the fallback. A successful provider response can replace the initial fallback. The admin debugger instead uses manual route distance or coordinate estimation unless a distance is entered explicitly. The estimated travel time can also differ from a provider's time.

## «Тарифы»

Each published tariff defines the vehicle class name, image, seats, baggage, vehicle examples, description, base amount, per-kilometre rate, minimum price, badge and «Цена по запросу». The tariff photo is its featured image («Изображение записи»). The former «Фото авто» field is no longer used. Before upgrading an installation with legacy-only photos, preview `wp pt migrate-tariff-photos` and explicitly apply with `--apply` after deploying. Existing featured images are never overwritten. All seven staging tariffs already have featured images. The number of seats controls whether the tariff fits the passenger count; the maximum passenger selector is derived from the available tariffs.

### Scenario: change a tariff price or photo

1. Open «Тарифы» and the desired published class.
2. Edit «База, ₽», «₽ / км» and «Минималка, ₽»; use «Изображение записи» for a new photo.
3. Click «Обновить» and open «Тарифы» → «Проверка расчёта» to test a representative route. Then verify the tariff card and calculator on the landing.
4. To display «По запросу» instead of a calculated amount, enable «Цена по запросу» and check the result on the site.

The tariff formula is `max(minimum, base + distance × rate)`. Optional round-trip factor, extra stop and child seat are applied afterwards, followed by the configured price rounding. A tariff's minimum is not a fixed price for every route.

## «Тарифы» → «Калькулятор» and «Проверка расчёта»

«Калькулятор» holds global values shared across tariffs: road factor, distance rounding, three estimated speeds and their distance thresholds, time buffer and rounding, round-trip factor, extra-stop price, price rounding and child-seat price. A child-seat price of zero makes that option free. The road factor and estimated speeds apply to coordinate-based fallback estimates; live routing can provide its own distance and time.

The debugger embeds the actual customer calculator above a detailed live client-side formula. Its route, selected tariff, options and displayed distance synchronize to the server comparison below. The server comparison also has route and tariff selectors, option checkboxes, an optional «Расстояние с сайта, км» field, a calculation breakdown and editable global settings beside it. Selector, option and setting changes recalculate the preview. **Changing the settings in this preview does not change the site until «Сохранить настройки» is pressed.** The «Обновить расчёт» button requests a fresh calculation. Saving applies global settings, while tariff-specific amounts remain in each tariff record.

### Scenario: test a price without publishing a setting

1. In the embedded site calculator, choose different points under «Откуда» and «Куда», then select a tariff.
2. Turn options on or off. Read the distance source, `base + rate × distance`, minimum, multiplier, surcharges, rounding and total in «Расчёт».
3. The embedded calculator passes its displayed kilometres to the server comparison. You can replace that distance for the selected pair. Choosing a different pair in the server form clears the distance, so the server estimates the new route. The server's time is always an estimate.
4. Change a setting to explore a result in both previews. The client preview receives only values accepted by the server comparison. Leave without pressing «Сохранить настройки» if the change is only a test. Save only after confirming the intended global effect.
5. The embedded customer calculator can call Yandex/OSRM. Use the separate server comparison for the same price calculation with its own estimated time. Booking controls are disabled in the test view.

## «Вопросы и ответы», «Отзывы» and «Медиафайлы»

For «Вопросы и ответы», the record title is the question and «Ответ» is its answer. Publish the record and check the question/answer on the landing.

For «Отзывы», the title is the author/name. Edit city, route, rating, date label and review text. Publish only approved real content. Update the displayed rating and review count separately in «Контент сайта» → «Настройки сайта» → «Отзывы»; the average line and the star summary appear only when both values are filled, while the cards appear as soon as at least one review is published. The review section, its menu link and the footer link disappear completely when no review is published.

Use «Медиафайлы» to upload/select images. Changing a media library item or choosing a different hero/tariff image requires checking the affected public card or hero after saving. For tariffs, use the tariff featured image.

## «Заявки»: incoming orders

The public booking form posts to `POST /wp-json/pt/v1/order`. WordPress validates the request, resolves the selected points and tariff, recalculates the price on the server, stores a published `pt_order` record and then tries to notify the configured Telegram chat. The browser shows «Заявка принята» only after the endpoint returns `201`. A validation or server error leaves the booking form open with the server's Russian message; a browser-only/static build or an unavailable backend falls back to the offline draft and the messenger handoff.

Each order stores:
- a title in the form `Имя · Откуда → Куда · ГГГГ-ММ-ДД ЧЧ:ММ`;
- «Телефон» (normalised to 11 digits), «Откуда», «Куда», «Тариф», «Цена», «Дата/время» and «Снимок данных заявки» with the validated request and the distance source;
- status «Новая»;
- the server-calculated price. A fixed route price is stored in the quote snapshot and shown as «фиксированная цена» in the order details. For kilometre-based prices, if the browser supplied the kilometres it displayed, the server uses that distance so the stored price matches the quote the customer saw; otherwise it uses the manual kilometres or the coordinate estimate from «Маршруты». If the route has its own «₽/км» for the selected tariff, the server uses that rate instead of the tariff rate; the quote snapshot keeps both rates and the notification marks the price as «цена маршрута». A differing client-declared total is kept in a hidden record for comparison.

The «Заявки» list shows «Дата и время», «Телефон» as a clickable `tel:` link, «Маршрут», «Цена», «Статус» and «Уведомление». The date column is sortable, and the status filter above the list narrows the view. The edit screen still contains «Телефон», «Откуда», «Куда», «Тариф», «Цена», «Дата/время», «Снимок данных заявки» and «Статус».

Statuses are «Новая», «Подтверждена», «Выполнена» and «Отменена». They are maintained manually; the public form always creates a «Новая» record. An empty list now means that no order reached WordPress (or that the current filter hides it), not that the form is disconnected. The visitor's browser keeps a local draft as a convenience only; WordPress is the source of truth.

### Notification settings and failures

Enter the credentials in «Контент сайта» → «Настройки сайта» → «Интеграции».
- «Telegram: токен бота» — the token from Telegram's BotFather;
- «Telegram: chat id» — the personal, group or channel chat identifier (group IDs are usually negative). Add the bot to that chat first.
- «MAX: токен бота» — the token the MAX business bot gives you at `https://max.ru/business_bot` (MAX requires the bot to be registered to a company or self-employed account);
- «MAX: chat id группы» — the group identifier, usually negative, e.g. `-19000000000001`. Add the bot to that group first.

Each filled pair turns its channel on; an empty pair keeps it silent without recording an error. Every new order then goes to both channels with the same content — order number, route, date/time, tariff, passengers, price, name, phone, options and comment:

- Telegram gets an HTML message at `https://api.telegram.org/bot<token>/sendMessage`, values escaped, `parse_mode=HTML`;
- MAX gets a markdown message at `https://botapi.max.ru/messages?chat_id=<id>` with the token in the `Authorization` header and `format=markdown`.

The MAX message carries no buttons and no link to the order: MAX rejects non-http(s) button URLs, so a `tel:` «Позвонить» button is impossible, and the business decision is phone-only — the number sits on its own «Телефон» line and the MAX client makes it tappable. A missing setting or a network/broker error never deletes the order: the «Уведомление» column shows «Ошибка: …» with the channel name (`Telegram:` or `MAX:`), and the full text is stored with the order. Check the column after a test booking.

When Telegram fails:
1. Open the order and read the «Уведомление» error. «chat not found» or «bot was blocked» usually means a wrong «Telegram: chat id» or that the bot is not a member of the chat.
2. Correct the token/chat id in «Интеграции», save, and make another test booking. There is no retry button for an already stored order.
3. Contact the customer from the stored phone even if the notification failed. Never rely on the «Уведомление» column alone: an order with no notification settings is still a real order.
4. Staging deliberately suppresses notifications even when the fields are filled; see [staging operations](WORDPRESS-STAGING.md).

When MAX fails:
1. Read the «Уведомление» error after «MAX:». `verify.token` or `Invalid access_token` means the token is wrong or was reissued in the MAX business bot; `chat not found` (HTTP 404) means the bot is not a member of that group or the id is wrong.
2. Fix the field in «Интеграции», save, and make another test booking. There is no retry button for an already stored order.
3. Check the bot is still in the group: the MAX group admin can remove it, and the bot then loses the right to post.

MAX is an approved notification channel: the client asked for leads in a closed MAX group and registered the bot himself, so the code sends to both Telegram and MAX. Do not add a third external service without an approved business decision — the channels go through the `pt_order_notification_channels` filter and each one is a separate `pt_notify_<channel>()` function.

## Common checks and escalation

- **Change is missing:** confirm the right record and save button, published status, the correct staging URL and a fresh browser reload. On localhost, check that the staging API is reachable; an unavailable API or empty points/tariffs can activate demo JSON.
- **Price differs from the debugger:** compare the distance source and enter the site's kilometres in the debugger. Check tariff amounts, selected options, the round-trip factor and price rounding. Time can still differ.
- **A field or icon is missing on the landing:** check the matching «Лендинг: …» box first; text assembled from live data (prices, point names, reviews, FAQ, ratings) and captions inside repeated card templates are generated, so edit the source record instead. An unknown icon identifier may not exist. Record the exact section and field for development rather than changing unrelated WordPress settings.
- **A route card is missing:** check both exact slugs and that both points are published. A manual kilometre row is a fallback and does not guarantee the provider's result.
- **A form submission failed:** read the Russian message under the form. The visitor's data stays in place, so the message can be reported without asking for it again. A repeated failure on every submission may mean the order endpoint is unavailable, the nonce-free route is blocked by a security plugin, or the rate limit was reached.
- **An order arrived without a Telegram message:** open «Заявки» and compare «Уведомление». Fix the two Telegram fields and test with a new booking; the stored order is not lost and must still be handled from its record.
- **Need an initial import, deployment, rollback or access recovery:** use the operations instructions in [WordPress staging](WORDPRESS-STAGING.md). Normal editing does not require running seed, especially `--force`.

The menu, route and card forms, and their existing data were verified in a local WordPress installation. A field-by-field staging walkthrough is still pending.

## Text and image fields

«Настройки сайта» contains groups for route pages, calculator and booking messages, order notifications, SEO settings and the logo. Route templates accept the placeholders shown beside each field; an explicitly saved empty text stays empty. The home hero, logo and social images are selected from the media library.

For an existing installation, preview `wp pt initialize-content` and `wp pt migrate-site-images` after deploying the new code, then explicitly run each with `--apply`. These operations fill missing fields only; saved values are not overwritten. The image migration imports the former bundled logo, hero and social covers into the media library. Plan the deployment and image migration together: the site now displays the media fields, so a missing image has no bundled-image fallback.

## Order editor field migration

Orders created before the editor synchronization fix keep their values in the list metadata only; preview `wp pt migrate-order-editor` and apply with `--apply` after deploying. It copies only missing editor fields and reports conflicts without overwriting existing edits. On save the order editor writes «Телефон», «Откуда», «Куда», «Тариф», «Цена», «Дата/время», «Снимок данных заявки» and «Статус» back to the list metadata, including values the editor intentionally cleared, so the list and the card can no longer drift apart. The save handler identifies the Carbon Fields container by its prefixed id `carbon_fields_container_pt-order-details`. Editing an order does not resend its notification: the message is built once when the order arrives.

The closed Simferopol airport and Yalta routes up to 30 km have been removed from the current seed and staging data. Published settlement points remain available for other routes. The six bundled reviews are published again together with the 4.9 / 1247 summary, restored at the owner's request after the demo cleanup. The review section and navigation are hidden until a published review exists; aggregate ratings appear only when populated.
