# SSI-Extranet (ssi-web)

Laravel 13 / PHP 8.4 app, hosted on Laravel Cloud. Merging to `master` deploys it.

## UI conventions

- **Button labels use Title Case.** Every word in a multi-word button label is capitalized:
  "Clear Filters", "Add Site", "New Work Order", "Make Primary", "Find Sites Near Me".
  Short words in the middle stay lowercase ("Go to the Activity Page"). This covers `<button>`,
  links styled as buttons (`class="btn ..."`), dropdown toggles, and labels set from JavaScript.
- **Form field labels use Title Case too**: "Customer Order (PO)", "Zip Code", "Next Test Between",
  "Confirm New Password". This covers `partials.tw.field` labels, `<label>`/`<legend>` text and
  filter labels. Placeholders, help text and select options stay in sentence case.
- Pages use Tailwind + daisyUI (`layouts.tailwind`). After changing classes in views, rebuild
  the CSS with `bin/build-css.sh` and commit `public/css/tailwind.css`.
- Icons come from `partials.icon` (Bootstrap Icons, inline SVG). Never use glyphicon classes.
- Filterable, sortable tables use `public/js/live-filter.js`, `partials.tw.sort-th` and
  `partials.tw.pager`.

## Database

- New migrations only add things (new tables, new columns, new rows). Never change or drop
  existing columns or data.
- `database/schema/mysql-schema.sql` is the production baseline that tests load into an empty
  database before running the newer migrations.

## Tests

`vendor/bin/phpunit` runs against MySQL (see `phpunit.xml` and `.github/workflows/ci.yml`).
Shared sample data is in `tests/Feature/SeedsSampleData.php`.
