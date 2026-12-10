# Deferred: move remaining content into WordPress

The route lists, route text and contact values are handled separately from this backlog. Before converting the remaining content, inventory each visible string and decide whether it is editor content, a computed value or a technical control. Preserve the current text as initial field data, support intentionally empty fields, and verify save → reload → rendered output.

- Calculator and booking interface: dynamic status, validation, price-source, route-mode, option and success/error messages generated in JavaScript and repeated templates.
- Tariff and route cards: remaining repeated captions and computed price, duration and availability labels.
- Route pages and SEO: generated headings, descriptions, FAQ templates, schema and hub copy; define editable global templates and route-level overrides without losing existing URLs or metadata.
- Legal page and navigation: audit remaining labels, accessibility text and metadata; the document bodies already have fields.
- System and notification copy: decide which order confirmation, messenger handoff and administrative notification messages need editor control.
- Audit defaults and fallback data throughout PHP and JavaScript, including SEO and standalone/demo mode. Explicitly document where defaults are necessary for an uninitialized install and ensure clearing a saved field is respected.
- Run a field-by-field authenticated WordPress acceptance pass for every editor screen, including empty values, published/unpublished records, ordering, images and save/reload behavior.
