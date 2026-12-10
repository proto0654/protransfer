# Project context

Protransfer is a transfer booking landing with WordPress content management. Vite/Alpine sources live at the repository root; `wordpress/plugins/pt-core` owns WordPress data and calculator settings, and `wordpress/themes/protransfer` renders the landing, route pages and legal documents. WordPress staging and its operations are documented in [WORDPRESS-STAGING.md](WORDPRESS-STAGING.md).

The original static snapshot is preserved in [mvp/README.md](../mvp/README.md); it is historical and is not the source of the WordPress landing. Current fallback JSON remains in `src/data`; calculator defaults shared by PHP and JavaScript are in `wordpress/plugins/pt-core/data/calc.json`.

Landing copy defaults and editor labels are shared in `wordpress/plugins/pt-core/data/content.json`. The schema covers the static visible landing copy, including navigation, calculator labels, booking-form labels and input placeholders; route-page templates, calculator messages, notification labels and repeated card captions are editable fields; named placeholders are substituted from live records. The theme renders the landing, route pages and legal documents in PHP, escapes text, builds SEO metadata/JSON-LD and embeds public bootstrap data. Routes live at `/napravleniya/{from}/{to}/`; the theme also serves `sitemap.xml`, `llms.txt` and `llms-full.txt`. Vite builds only hashed JS/CSS assets and a manifest. Legal documents are served through `/?pt_legal=1`.

Staging owns CMS records and uploaded media. Local Vite proxies its API/media paths; a push to the configured main-branch paths builds and publishes through GitHub Actions/SSH. Routine deployments preserve editor data and do not rerun seed or create backup archives on the hosting account. See the deployment domain document for access locations and rollback.

The booking form now creates real orders: the public form posts to `POST /wp-json/pt/v1/order`, and WordPress validates the request, recalculates the price on the server, stores a `pt_order` record and sends a Telegram and MAX notification when the matching bot settings are filled. A static/browser-only build without a backend keeps the localStorage draft and messenger handoff as a fallback. Landing-copy save-and-render and order creation were verified on the stand; a field-by-field acceptance across every editor screen is still incomplete.

Crossing the Kerch strait: pairs between Crimea and the mainland use a land bypass corridor via Dzhankoy/Chonhar (not Armyansk), Melitopol, Berdyansk, Mariupol and Rostov; the UI labels it «по материку». An optional two-car train transfer goes via Kerch-Yuzhnaya and Taman-Passazhirskaya. The station and timing settings live in «Маршруты → Керченский пролив», and the corridor coordinates live in `routes.json` under `crossing.corridor`.

Documentation index: [README.md](README.md).

Tariff photos use WordPress featured images. The logo, hero and social images use site media fields; the CLI provides opt-in migration for legacy images and initialization of missing copy fields.
