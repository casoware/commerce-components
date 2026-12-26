# Contributing to Casoware Commerce Components

Bug reports and pull requests are welcome. For a larger change or a new module, open an issue first so the approach can be agreed before you write it.

## Setup

You need PHP 8.3 or newer and Composer.

```bash
git clone https://github.com/casoware/commerce-components.git casoware-commerce-components
cd casoware-commerce-components
composer install
```

Composer is for development tools only; the plugin runs without `vendor/`. To try the plugin, put the folder in `wp-content/plugins/` of a WordPress 7.0+ site with WooCommerce 11.3+ and activate it.

The plugin is **one plugin containing independently switchable internal modules**; modules are not separate WordPress plugins. [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) describes the source layout, startup, settings, each module and how to add one.

## Checks

CI runs these on every pull request. To run them yourself:

| Command | What it does |
|---|---|
| `composer check` | Composer validation, syntax, coding standards and tests |
| `composer lint` | `php -l` and PHPCS only |
| `composer test` | PHPUnit only |
| `bin/build-zip.sh` | Builds `dist/casoware-commerce-components.zip` from committed files and verifies it; fails if the versions or requirements differ or a file does not belong in it |
| `pip install -r docs/requirements.txt && mkdocs build --strict` | Documentation site |

Tests cover registry contents, disabled modules not booting, settings sanitizing and merging, unknown keys not persisting, the tax ID schema per country, blocklist matching, address characters, and no translation during startup. Extend them when you change any of these. Use `example.com` addresses and `555-01xx` phone numbers in fixtures.

The checkout field is rendered by WooCommerce, so also try changes to it in a real Checkout block.

## Code rules

### Compatibility

- PHP 8.3+, WordPress 7.0+, WooCommerce 11.3+. Declare only what is supported and tested: HPOS (`custom_order_tables`) and Cart and Checkout Blocks. Classic shortcode checkout is not supported; do not build a second implementation for it.
- When WooCommerce is missing or too old: no fatal error, no modules booted, an admin notice, settings still reachable. No polyfills for WooCommerce APIs.
- Native APIs first: WooCommerce CRUD (`wc_get_order()`, never `wp_posts` or `wp_postmeta` for orders), Blocks and Store API over DOM manipulation, the Settings API over custom POST handlers, documented hooks over output surgery. Check the current WooCommerce API before inventing a workaround.
- Zero runtime dependencies. No JavaScript or CSS build: files in `assets/` ship as written. The settings page must save without JavaScript; scripts only add convenience.

### Admin menu

All Casoware plugins share one top-level menu, slug `casoware`. Each registers it on `admin_menu` priority 9 only if it does not exist yet, with the same title, icon and position, adds exactly one entry on priority 10, and on priority 999 removes the menu if it has no entry for the current user. This plugin's entry is **Commerce Components**, position 1. Further screens are tabs inside the page.

### Modules and settings

- `boot()` runs only for enabled modules. A disabled module registers no operational hooks, but its metadata and settings definitions still load.
- Shared code moves to the core only when two modules need it. No global functions or helper files.
- There is one option, `cwcomp_settings`, with a schema `version`. Sanitize everything, merge defaults on read, do not write on every request, and delete nothing on deactivation. Add only field types a module needs.
- Country codes and names come from WooCommerce, but only on the settings page and when saving: settings are read before `init`, and loading the translated country list that early breaks its translations.

### Names, text and security

- Global names start with `cwcomp_` or `CWCOMP_`, CSS classes and element ids with `cwcomp-`.
- Everything shown to people is escaped and goes through a translation function with the text domain `casoware-commerce-components` as a literal. Never translate before `init`: field labels and descriptions are closures, and default texts are stored in English and translated when shown.
- Use capability checks, Settings API nonces, escaped admin output, and sanitized settings and checkout values. Do not trust a value because it came from the Store API. If raw SQL is unavoidable, use `$wpdb->prepare()` and explain why in a comment.

### Module rules

- **Recipient Customs Tax ID**: the field's `location` is `order` (never `address`), one value per order, driven by the **shipping** country through WooCommerce's conditional JSON Schema (`required` and `hidden`). There are two country lists: required, and optional (shown but may be empty). A country on both is required. The field is shown only when the order ships: never for virtual-only carts or orders collected entirely by local pickup; a split order with one shipped package ships. Customer pages and emails show a masked value unless `show_full_value` is on; staff, the REST API and `get_meta()` always get the stored value, and the checkout is never masked, because a masked value there would be saved. Never emit an empty `enum`. The defaults follow `docs/tax-id-countries.md`; change both together. No DOM selectors, custom JavaScript or duplicate validation, and no country-specific format checks. The input attribute is camelCase `maxLength`. Read the value through WooCommerce's `CheckoutFields` service, not the raw meta key, and do not copy it into other meta.
- **Checkout Blocklist**: logging and notification failures must never change the checkout decision, and the customer message must not reveal which rule matched.
- **Shipping Address Characters**: checks only fields printed on a label, and only in the shipping address. `woocommerce_blocks_validate_location_address_fields` decides on the server; `assets/checkout-address.js` shows the same result at the field while the shopper types. That script is the only custom JavaScript on the storefront, uses WooCommerce's data stores and no DOM selectors, and gets its pattern from `CharacterMatcher`. Never change, normalize or transliterate what the shopper typed. The error names the characters and, on the server, the fields at fault. Curly apostrophes and quotes have their own setting, on by default. Use Unicode-aware patterns only; invalid UTF-8 counts as not printable.

## Names that must not change

Existing sites store or depend on these:

| What | Name |
|---|---|
| Slug, plugin folder, main file and text domain | `casoware-commerce-components` |
| Option | `cwcomp_settings`, including its keys |
| Module IDs | `recipient_tax_id`, `dummy_shipping_postcode`, `checkout_blocklist`, `shipping_address_characters`. `guest_order_linking` belonged to a removed module; do not use it again |
| Checkout field | `casoware-commerce-components/recipient-tax-id` |
| Release asset | `casoware-commerce-components.zip` |
| Release tag | `v1.2.3`. The updater reads the requirements of a release from `readme.txt` at its tag |
| `Update URI` header | `https://github.com/casoware/commerce-components` |

The ID of a new module is permanent once it has been released.

## WordPress.org rules

The plugin is released on GitHub only. The WordPress.org directory forbids plugins that update from other servers, so nothing outside the line marked `GITHUB UPDATER` in the main file may refer to the updater class. A directory build leaves out that line, `src/Updater/` and the `Update URI` header.

## Documentation and screenshots

Keep `README.md`, `readme.txt`, `docs/` and the tests in step with behavior changes. After a visible change, commit it and regenerate the images:

```bash
docs/screenshots/run.sh
```

It needs Docker, about 3 GB of images and 2 GB of memory. It starts a throwaway demo store, installs the plugin, rewrites the PNG files in `docs/images/` and removes the store. Look at the new images before committing them. The store data is in `docs/screenshots/setup.sh`, the shots in `docs/screenshots/capture.mjs`.

## Commits and releases

Commit subjects follow [Conventional Commits](https://www.conventionalcommits.org/) (`feat:`, `fix:`, `docs:`, `chore:`, `ci:`), because [release-please](https://github.com/googleapis/release-please) derives the next version and the changelog from them.

release-please keeps a release pull request open on `main`. Merging it creates the tag and a draft GitHub release; the workflow then runs the checks on the tag, builds and verifies `casoware-commerce-components.zip`, attaches it and only then publishes the release. If a step fails, the release stays a draft and is not offered to anyone. Installed copies of the plugin find the new version once it is published.

To make a release by hand, run `composer check` on the release commit, then `bin/build-zip.sh <commit> <version>`. The script does every check on the zip itself and leaves no file behind when one fails. Then attach the zip before the release becomes public:

```bash
# The release exists as a draft:
gh release upload v1.2.3 dist/casoware-commerce-components.zip
gh release edit v1.2.3 --draft=false

# There is no release yet; gh publishes it after the upload:
gh release create v1.2.3 dist/casoware-commerce-components.zip --target <commit> --notes-file notes.md
```

Do not edit version numbers or `CHANGELOG.md` by hand. release-please writes the version into the lines marked `x-release-please-version` or enclosed by `x-release-please-start-version` / `x-release-please-end`. Keep the markers on their own lines in the plugin header and `readme.txt`: text after a header value becomes part of it. In `readme.txt` they must look like `Name: value`, because the WordPress.org parser stops reading headers at any other line.
