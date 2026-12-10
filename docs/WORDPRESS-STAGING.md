# WordPress staging — Protransfer

## Runtime

- URL: https://protransfer.weblaba.ru/
- Admin: https://protransfer.weblaba.ru/wp-admin/
- REST: https://protransfer.weblaba.ru/wp-json/pt/v1/bootstrap
- SSH: `u1396397@server199.hosting.reg.ru`, key `~/.ssh/weblaba_deploy_ci` (or `PT_SSH_KEY` in `.env`)
- Docroot: `~/www/protransfer.weblaba.ru/`
- DB: `u1396397_wp545`, table prefix `pt_`
- Tools: `~/.local/share/protransfer/tools/{wp-cli,composer}.phar`
- Credentials / old-DB dump path: server `~/.local/share/protransfer/access.json` (also local `.sites-runtime/wordpress-access.json`, gitignored)

Pre-WordPress dump of the previous site: `~/.local/share/protransfer/backups/wp545-before-wordpress-*.sql.gz`.

Stack: WordPress (ru), GeneratePress parent + `protransfer` child, Carbon Fields via Composer in `pt-core`, MU `pt-staging.php` (noindex, no mail, order notifications suppressed).

## Local Vite → WP proxy

`npm run dev` proxies:

- `/wp-json` → `https://protransfer.weblaba.ru`
- `/wp-content/uploads` → same

The WordPress theme embeds bootstrap data in its response. Local Vite uses `/wp-json/pt/v1/bootstrap` through the proxy. An API error, eight-second timeout, or empty points/tariffs enables bundled demo JSON. Force JSON: `VITE_DATA_SOURCE=json`. Staging owns editor data and uploads; Git owns code and build inputs.

Use the same staging backend for local previews and the published landing; do not copy its database or credentials into Git.

## Deploy from `main` → this staging stand

Target: **https://protransfer.weblaba.ru/** (пока единственный деплой-стенд).

GitHub Actions: [`.github/workflows/deploy-weblaba.yml`](../.github/workflows/deploy-weblaba.yml) — push to `main` (frontend + wordpress paths) or `workflow_dispatch`.

Pipeline: `npm ci` → `vite build --mode weblaba` → WordPress installation check → upload built assets into child theme `assets/` + PHP templates + `pt-core` + MU → Composer install from lockfile / activate / verify WordPress. Routine deployments do not rerun seed or rewrite permalinks. Homepage, route pages and legal documents are rendered by PHP templates in the child theme.

GitHub repository secret **`WEBLABA_SSH_PRIVATE_KEY`** holds the `github-actions-weblaba-2026-12` deploy key. Never place the key material in Git or logs.

Local:

```bash
npm run deploy:weblaba
```

Local credentials live in the ignored `.env` file; copy the keys from `.env.example`. `deploy-weblaba.mjs` loads `.env` and, when `PT_SSH_PASSWORD` is set, uses a temporary `SSH_ASKPASS` helper so the password never appears in the command line or repository.

## Seed / debug

```bash
wp pt seed
wp pt seed --force
```

Seed is an explicit initial/import operation; `--force` overwrites saved values and is not part of deployment. The bundled seed now excludes the closed Simferopol airport and the Yalta–Alushta, Yalta–Gurzuf and Yalta–Alupka rows; it still publishes the six demo reviews with the 4.9 / 1247 summary.

For editor-facing section descriptions and examples, see [WordPress admin: sections and workflows](WORDPRESS-ADMIN.md).

## Calculator settings and testing

Calculator defaults are shared by PHP and the browser calculator through `wordpress/plugins/pt-core/data/calc.json`. In WordPress, edit the saved values under **Тарифы → Калькулятор** and each tariff in **Тарифы**. **Тарифы → Проверка расчёта** embeds the real frontend calculator, a client-side formula breakdown, a synchronized server comparison and editable settings alongside it. The laboratory response is available only to users with `manage_options`; unsaved settings are sent to the same-origin iframe for preview and do not change stored values. Edits immediately update the preview without changing the site; press **Сохранить настройки** to apply them. Invalid non-positive divisors and speeds fall back to defaults.

The website requests Yandex and OSRM before falling back to manual route distances and a coordinate estimate. The server debugger does not call those services. The embedded calculator synchronizes its displayed distance to the server comparison; it can also be entered manually; the displayed server time remains an estimate. The debugger does not submit an order. The landing posts real orders to `pt/v1/order`; WordPress validates them, recalculates the price and stores a `pt_order`. The order endpoint is not a payment integration.

Run `node --test scripts/calculator.test.js` with PHP and Node installed to compare the client and server formulas. Landing copy and legal text are managed through the site settings fields described below.

## Landing content and theme integration

Edit **Контент сайта → Настройки сайта** to manage brand, contacts, SEO title/description, the hero image, and grouped landing copy. The content schema in `wordpress/plugins/pt-core/data/content.json` defines labels and initial text for the same fields used by PHP and Vite. An unset field receives its initial text; explicitly saving empty text keeps it empty. The historical files under `mvp` are not modified by content updates.

FAQ, reviews, fleet and points retain their own editors. **Контент сайта → Популярные направления** controls the displayed card tariff; route flags control the lists after the updated code is published. **Маршруты** holds fallback distances, route prices, the «Быстрый выбор»/«Карточка на главной» ticks and Kerch Strait settings. The passenger limit is derived from fleet capacity. Content labels and messages are managed in site settings; SVG decoration and layout remain template code.

The child theme renders the landing, route pages, hub and legal documents in PHP, applies escaped content and SEO metadata, embeds public bootstrap data, and calls `wp_head`, `wp_body_open` and `wp_footer`. The frontend uses that embedded data without a second bootstrap request. Vite builds only JS/CSS assets and a manifest. Route pages use `/napravleniya/{from}/{to}/`; the theme serves `sitemap.xml`, `llms.txt` and `llms-full.txt`.

Landing partials under `landing/partials/` are HTML fragments with inline PHP, not standalone PHP files. An `if (!defined('ABSPATH'))` guard only makes sense inside a PHP block; outside one it is printed as page text. `php scripts/theme-render.test.php` renders the real templates and fails if `ABSPATH` or `defined(` reaches the HTML.

Legal documents are edited in the site's **Документы** content group and filtered through `wp_kses_post`. Links use `/?pt_legal=1#privacy`, `#consent` and `#offer`; the theme renders the legal page in PHP. Existing legal copy is only an initial template and still needs the business owner's approval before publication.

Additional verification: `node --test scripts/content.test.js` and `php scripts/theme-render.test.php`. These check schema consistency, server-rendered content, route pages and JSON-LD without a full WordPress runtime. A complete save/reload/render walkthrough against WordPress with Carbon Fields 3.6.11 remains an acceptance task; HTTP smoke checks alone do not prove editorial coverage. Content keys must match `[a-z][a-z0-9_]*`; Carbon Fields rejects names containing spaces or slashes, and client bindings use these keys as property names.

## Deployment backups and rollback

The script accepts only the documented Protransfer docroot and checks the WordPress installation before uploading. By the site owner's request, routine deployments do not create backup archives on the hosting account. Existing archives are left untouched. Arrange any required backup separately outside the hosting account. The deployed-commit file identifies the source commit; a local deployment may also include uncommitted changes.

GitHub deployments are serialized without cancelling an in-progress upload. SSH scripts are sent through stdin to Bash so shell variables and multiline commands reach the server intact. Failed WordPress checks and Composer commands stop deployment. Existing uploads, configuration and editor data are preserved; seed remains a separate, explicit first-install/content-import operation.

For rollback, restore a matching independently prepared code archive if one is available. Restore its database only when required and explicitly authorized; do not use the older pre-WordPress database dump for ordinary rollback. Inspect the backup manifest and archive contents before restoring. Deployment is currently an in-place upload, so review the run log and public responses if a transfer fails midway.

The installed WP-CLI needs `--no-tablespaces=true` when exporting with `--column-statistics=0`; the bare `--no-tablespaces` flag was converted to an unsupported `tablespaces=` option. The deployment script uses the explicit form and verifies the compressed result before uploading.

## Order editor synchronization

A `pt_order` stores its list values in `pt_*` post meta and the same fields in Carbon's `_pt_*` copies. `pt_create_order()` writes both. When the «Заявка» container is saved, `pt_sync_order_editor_meta()` copies every editor value, including intentionally cleared ones, back to the list meta so the list and the card cannot drift apart. The hook only runs for Carbon's generated container id `carbon_fields_container_pt-order-details`; the bare `pt-order-details` name is what Carbon puts in the form. Editing an order never resends its notification. Records created before this fix are backfilled with `wp pt migrate-order-editor` (preview) and `--apply` (copy missing fields only, never overwrite edits).

## Order notifications on staging

`wordpress/mu-plugins/pt-staging.php` registers `pt_order_notify_enabled` and returns the value of the `pt_tg_notify_staging` option. Notifications are off on the stand by default, even with credentials saved in «Интеграции». The option gates both Telegram and MAX. WordPress still validates, prices and stores orders. It records the notification attempt as skipped and leaves the «Уведомление» column empty.

Safe testing:
- use a dedicated test bot and a private test chat/group, never the real business chat;
- fill the channel fields on the stand («Telegram: токен бота» + «Telegram: chat id» and/or «MAX: токен бота» + «MAX: chat id группы»), then run `wp option update pt_tg_notify_staging 1`;
- submit a test booking and check the chat plus the order's «Уведомление» column;
- run `wp option update pt_tg_notify_staging 0` afterwards to return the stand to silent mode. Do not put production Telegram or MAX credentials into staging or Git.

Expected failures such as a missing token or a wrong chat id appear in the order's notification meta and in the «Уведомление» column. The order itself is never rolled back by a failed notification.

## Verification boundary

For each publication, inspect the Actions conclusion and the private `deployed-commit` file (`~/.local/share/protransfer/deployed-commit`), then check the homepage, `/?pt_legal=1`, bootstrap API and admin/login response. Verify built JS/CSS responses and MIME types, valid content identifiers and public `noindex` headers. Local `/wp-json/pt/v1/bootstrap` must reach the same staging backend. These read-only checks do not verify logging in or saving content.

The calculator still uses provider distances in the browser and estimated/manual distances in admin. Orders now use server-side intake: the public form creates a `pt_order`, the price is recalculated on the server, and Telegram delivery is attempted only where notifications are enabled. Run an authenticated field-by-field acceptance pass after migrating content and images; HTTP smoke checks alone do not prove editorial persistence.

## Point relationship migration

A point can link to an existing published `city` or `resort` point by ID; the public `city` string is derived from that parent while it is available. Existing `_pt_city` text is retained and used for unlinked or unavailable parents. Explicitly choosing no parent is distinct from an unlinked legacy record. The selector rejects self-links and cycles. The Yandex map in the point editor writes to the existing Carbon latitude/longitude fields; manual entry remains available if the map is unavailable.

After deploying the updated plugin, run `wp pt migrate-points` for a read-only preview. It reports unambiguous links, default type labels and unmatched point slugs. `wp pt migrate-points --apply` stores a non-autoloaded rollback record, creates only unique links and translates unchanged default term names while keeping their slugs. It leaves ambiguous and unmatched names intact. Inspect the preview and make a current database backup before applying. `wp pt migrate-points --rollback` reverts only values still matching the migration and retains rollback entries for later editor changes. Routine deployments never invoke this migration.

This stand has already been migrated: 13 point-to-settlement links exist, all five type labels are Russian, and three slugs (`dzhubga`, `min-vody-air`, `nikolaevka`) stay unlinked because the demo seed has no matching settlement point for them. The pre-migration database export is kept under `~/.local/share/protransfer/backups/`, and `wp pt migrate-points --rollback` still reverts the applied values.

Verify `php scripts/point-editor.test.php`, `php scripts/point-migration.test.php`, `node --test scripts/point-map.test.js` and `php scripts/calculator-lab.test.php`, in addition to the existing calculator tests. These tests do not replace an authenticated WordPress browser check of the actual map, Carbon Fields persistence and lab iframe.

## Route list data migration on staging

On 2026-12-10, the seven legacy card pairs were copied into the route rows with both card and quick-pick flags, preserving all 44 original rows. Five pairs required new rows. Fifteen previously bundled SEO route pairs were also added as rows so their pages remain available after the code switches to stored routes. A database export was verified at `~/.local/share/protransfer/backups/route-lists-20261210T193808Z/database.sql.gz`; `pt_route_lists_migration_backup` also stores the original route and legacy card lists. The public bootstrap returned seven cards and seven quick picks after the change. Do not rerun `migrate-route-lists --apply` on this installation: its backup already exists. The corresponding code changes were deployed to staging on 2026-12-10.

## December content cleanup

The missing `sip-air` routes and Yalta–Alushta, Yalta–Gurzuf and Yalta–Alupka rows were removed; the points remain. The duplicate Kerch–Feodosia rows were merged without changing their distance or display flags. Six demo reviews were moved to trash and the matching demo rating and statistics cleared; at the owner's request the same six reviews and the 4.9 / 1247 summary were restored to the CMS the next day, while demo statistics stay cleared. Demo email and address were cleared at the owner's request; the default consent text now points to the contacts on the site. Fourteen existing orders had their eight fields copied to Carbon editor metadata without overwriting conflicts; order save synchronization was deployed the same day. The review section, review cards and the 4.9 / 1247 summary are live again; the section hides itself if every review is later unpublished.
