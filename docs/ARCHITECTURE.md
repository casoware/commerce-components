# Casoware Commerce Components architecture

Casoware Commerce Components is one WordPress plugin with internal modules. The core loads modules, stores their settings and renders one settings page. It knows each module's ID, metadata, settings definitions and enabled state, but not how the module works.

## Source layout

| Path | Responsibility |
|---|---|
| `casoware-commerce-components.php` | Plugin header, constants, autoloader registration, activation hook, startup |
| `src/Plugin.php` | Builds the registry and settings, registers core hooks, checks the WooCommerce version, boots modules |
| `src/Autoloader.php` | PSR-4 loader for the `Casoware\CommerceComponents` namespace; Composer is not used at runtime |
| `src/ModuleRegistry.php` | Holds module instances and boots the enabled ones once |
| `src/Contracts/ModuleInterface.php` | The interface every module implements |
| `src/Settings/Settings.php` | Defaults, reads, sanitizing and the Settings API registration |
| `src/Settings/Recipients.php` | Email recipients: users who can be chosen, stored form and addresses |
| `src/Admin/SettingsPage.php` | Menu and server-rendered settings page, one tab per module |
| `src/Admin/SelectionTable.php` | Table with one form control per entry, used by the list settings |
| `assets/` | Hand-written CSS and JavaScript, no build: `settings.*` for the settings page, `checkout-address.js` for Shipping Address Characters |
| `src/Updater/GitHubReleaseUpdater.php` | WordPress updates from GitHub Releases |
| `src/Modules/<Name>/` | One directory per module |
| `tests/` | PHPUnit tests with WordPress and WooCommerce stubs in `tests/bootstrap.php` and `tests/Stubs/` |
| `bin/build-zip.sh` | Builds the installable zip |
| `docs/` | Documentation site (MkDocs Material); this file is not part of it |

## Startup

1. WordPress loads `casoware-commerce-components.php`, which defines `CWCOMP_VERSION`, `CWCOMP_FILE` and `CWCOMP_PATH` and registers the autoloader.
2. `Plugin::instance()` registers all modules and creates the settings service. Metadata of disabled modules is therefore always available to the settings page.
3. `Plugin::boot()` registers the settings, the settings page and these hooks:
   - `before_woocommerce_init`: declares `custom_order_tables` and `cart_checkout_blocks` compatibility through `Automattic\WooCommerce\Utilities\FeaturesUtil`.
   - `plugins_loaded`, priority 20: checks for WooCommerce 11.3 or newer and boots the enabled modules.
   - `admin_notices`: explains a missing or too-old WooCommerce.
4. The line marked `GITHUB UPDATER` in the main file registers the updater.

Without a supported WooCommerce version no module boots, and nothing fails. The settings page stays at **Casoware → Commerce Components**. The top-level **Casoware** menu (slug `casoware`, position 55.4) is shared by all Casoware plugins: the first one to load adds it on `admin_menu` priority 9, each adds one entry on priority 10, and on priority 999 the menu is removed for a user who can open none of them.

Activation creates the settings option with its defaults if it does not exist. Deactivation and uninstall delete nothing.

## Settings

Everything is stored in one option, `cwcomp_settings`:

```php
array(
	'version'  => 1,
	'modules'  => array(
		'recipient_tax_id'            => true,
		'dummy_shipping_postcode'     => false,
		'checkout_blocklist'          => false,
		'shipping_address_characters' => false,
	),
	'settings' => array(
		'recipient_tax_id'            => array( /* values keyed by field */ ),
		'dummy_shipping_postcode'     => array( /* ... */ ),
		'checkout_blocklist'          => array( /* ... */ ),
		'shipping_address_characters' => array( /* ... */ ),
	),
)
```

Defaults live in each module's `settings_fields()`. `Settings` merges stored values over them on read and passes reads and writes through the same normalization, so unknown modules and keys, including those of a removed module, are ignored on read and dropped at the next save, and a key missing from older stored settings gets its default.

| Field type | Sanitizing |
|---|---|
| `checkbox` | Boolean |
| `number` | Integer; values below `min` or invalid values use the default, values above `max` are capped |
| `text` | `sanitize_text_field()`; an empty value uses the default. `wide` makes the input full width |
| `textarea` | `sanitize_textarea_field()`; may be empty |
| `recipients` | A list of `administrators`, user IDs and email addresses; an empty list becomes `administrators`. A string is the text box of 0.4.0 and is split into addresses |
| `country_list` | Uppercase, unique codes; on save, only codes known to WooCommerce. With `exclude`, codes already selected in the named field, which must be defined first, are removed. With `states`, one table edits several such lists: each key of `states` names the setting that holds the countries in that state, and those other settings carry `shown_in` |

A tab submits only its own module. `Settings::sanitize()` puts the submitted keys over the stored settings, so the other modules keep theirs. A list with `states` is submitted as one state per country and split into the stored lists there.

The settings page works without JavaScript. `assets/settings.js` adds the filter, range selection and bulk changes.

Settings are read before `init`, when translations must not be loaded yet. Field labels and descriptions are therefore closures that only the settings page calls. For the same reason codes are compared with WooCommerce's translated country list only when saving. When the list is unavailable, only default and previously stored codes are accepted, so saving the page does not lose a selection.

Default texts for shoppers (the tax ID label and the two checkout messages) are stored in English. When a stored text still equals the default, its translation is shown instead.

The page and the option group both require `manage_woocommerce` while WooCommerce is active and `manage_options` otherwise.

## Modules

`ModuleInterface` defines `id()`, `name()`, `description()`, `default_enabled()`, `settings_fields()` and `boot( Settings $settings )`. All hooks that change store behavior are registered in `boot()`, which runs only for enabled modules.

To add a module:

1. Create `src/Modules/<Name>/Module.php` implementing `ModuleInterface`. The ID is stored in settings, so it cannot change after a release.
2. Register it in the `Plugin` constructor.
3. Add tests, including one showing that the disabled module registers no operational hooks.
4. Document it in `README.md`, `readme.txt` and `docs/`.

### Recipient Customs Tax ID (`recipient_tax_id`)

Registers the Additional Checkout Field `casoware-commerce-components/recipient-tax-id` on `wp_loaded`, when every shipping method can be registered.

- The location is `order`, not `address`: address fields exist separately for billing and shipping, while a shipment needs one identifier. WooCommerce renders order fields in the `woocommerce/checkout-order-information-block` block.
- `required` and `hidden` are JSON Schema conditions on `cart.needs_shipping`, `cart.shipping_rates` and `customer.shipping_address.country`: required when the order ships to a country in `required_countries`, hidden when it ships to a country in neither list or does not ship at all. The order counts as collected only when it has selected rates and all of them belong to a method in `LocalPickupUtils::get_local_pickup_method_ids()`. A cart that needs shipping but has no rate yet counts as shipped, because the Store API can set the address and place the order in one request. `cart.prefers_collection` is not used: in the browser it stays false for the **Local pickup** method of a shipping zone, and it is true for an order that is only partly collected. `hidden` is the negation of "ships to a listed country", so it is a complete schema instead of a list of document properties. A country in `optional_countries` matches neither condition, so the field is shown and may stay empty.
- An empty `enum` is not valid JSON Schema. Without required countries `required` is `false`, and without any countries the field is not registered.
- WooCommerce evaluates them in the browser and on the server, so the module adds no validation of its own beyond a maximum length.
- `maxLength` is camelCase because WooCommerce maps input attributes to React properties.
- WooCommerce stores the value. The module reads it through the `CheckoutFields` service and does not duplicate it.
- WooCommerce prints the value for the customer in three places: the `woocommerce_email_customer_details` action of emails not sent to the store, the `woocommerce_order_details_after_customer_details` action, and the `woocommerce/order-confirmation-additional-fields` block. It offers no filter for the displayed value, so the module masks the order meta read (`woocommerce_order_get_...`) only while one of these three runs, unless `show_full_value` is on. All other readers, including `get_meta_data()` and the REST API, get the stored value. The checkout itself is not masked: a masked value there would be saved with the order.

WooCommerce shows the value on the order admin screen while the field is registered. `Plugin` also registers a read-only display on `woocommerce_admin_order_data_after_shipping_address`, regardless of the module's state. It prints the stored value only when the field is not registered, so older orders keep showing it after the module is disabled.

### Dummy Shipping Postcode (`dummy_shipping_postcode`)

Filters `woocommerce_cart_shipping_packages` and replaces the destination postcode for configured countries before shipping methods calculate rates. Malformed packages and other destinations pass through unchanged, and customer and order addresses are not touched.

### Normalized Checkout Blocklist (`checkout_blocklist`)

Runs on `woocommerce_store_api_checkout_update_order_from_request`, before payment, and throws the Store API `RouteException` with the configured message when a rule matches. Only `POST` requests are checked, because `PUT` and `PATCH` save changes to a draft and never place an order.

- `Module` collects the checkout data, records blocked attempts and sends notifications. Request values take precedence over values on the order. The shipping address falls back to the billing address when it has no street; the shipping name and phone are read before that and are always checked.
- `Matcher` compares the data with the rules in this order: email, phone, name, address, IP. The first match wins.
- `Normalizer` produces the comparable form of each value.

Rules are literal text, not regular expressions, which keeps matching predictable and cheap. Address and name rules match whole words, so `12 Main St` does not match `312 Main St`. Both orders of the two address lines are checked. Phone numbers with at least eight digits also match on their ending, which covers an optional country code. IP rules compare binary addresses, so any IPv6 spelling matches.

Each blocked attempt adds an order note and a WooCommerce log warning with the source `casoware-commerce-components-blocklist`. Email notifications are throttled by the `cwcomp_blocklist_cooldown` option, which holds the end of the cooldown. A request claims it in one SQL statement before it sends, so only one of several simultaneous attempts sends an email. The claim lasts one minute; it becomes the full cooldown when `wp_mail()` succeeds and is released when it fails. Recording and notifying each run inside a `try` that catches everything, so an error in either never affects the checkout decision or its message.

### Shipping Address Characters (`shipping_address_characters`)

Runs on `woocommerce_blocks_validate_location_address_fields`, the hook WooCommerce provides for validating an address as a whole. It fires twice for a checkout:

1. While the checkout request is validated, before an order exists. An error returns HTTP 400, and the Checkout Block shows it in its shipping address step.
2. With the order's stored addresses before payment. This covers requests without a shipping address, for which WooCommerce uses the billing address. An error here also returns HTTP 400, but WooCommerce has already created the draft order; it stays unpaid and is cleaned up like any abandoned draft.

- `Module` picks the fields, adds one error that names all fields at fault by their checkout labels together with the rejected characters, and skips local pickup.
- `CharacterMatcher` holds the allowed characters: a basic set, plus accented Latin letters and curly quotes when their settings allow them. It uses one Unicode-aware pattern without normalizing, so decomposed accents and look-alike letters are rejected.
- `state` is skipped for countries with a state list, because WooCommerce stores a code there.

WooCommerce validates its core address inputs in the browser without an extension point: a `pattern` attribute would apply to the billing address too, and its message could not name the characters. `assets/checkout-address.js` therefore watches the `wc/store/cart` data store and keeps an error for each field at fault in `wc/store/validation`, where WooCommerce shows it at the input and holds back the order. It reads and changes no DOM. The pattern, the field list, the pickup methods and the message come from PHP, so the rule exists once. It skips the same cases as the server check, and with **Force shipping to the customer billing address** it marks the billing inputs. The server check decides; the script is only an earlier message.

## Updates

The plugin's `Update URI` is `https://github.com/casoware/commerce-components`, so WordPress asks the `update_plugins_github.com` filter for update data instead of WordPress.org. The updater:

- reads the public `releases/latest` endpoint without authentication; that endpoint excludes drafts and prereleases
- accepts only `x.y.z` versions, with an optional `v` prefix, and requires a `casoware-commerce-components.zip` asset
- takes the WordPress and PHP requirements and the tested version from the `readme.txt` at the release's tag, never from the installed copy; if that file cannot be read, names another version or lacks either requirement, no update is offered, because WordPress's automatic updater skips its PHP check for an update that states no requirement
- caches a release for one hour and a failed check, including one without the requirements, for 15 minutes in the `cwcomp_github_release` site transient
- supplies the plugin details dialog through `plugins_api`

WordPress.org does not accept plugins that update from another server. The updater is therefore one class that nothing else refers to: a build for that directory leaves out the marked line in the main file, `src/Updater/` and the `Update URI` header.

## Tests and releases

The unit tests run without WordPress. They cover module state, settings, field registration, matching and the updater. The checkout field itself is rendered by WooCommerce, so check changes to it in a real Checkout Block as well: with a configured and a non-configured shipping country, after switching between them, with local pickup, with only virtual products, and with a billing country that differs from the shipping country.

`.github/workflows/ci.yml` runs `composer check` on every supported PHP version and builds the zip. `.github/workflows/docs.yml` builds the documentation site and publishes it from `main`.

`.github/workflows/release.yml` runs release-please on `main`. It keeps a release pull request open with the next version and changelog. Merging that pull request creates the tag and a draft GitHub Release (`draft` and `force-tag-creation` in `release-please-config.json`; the tag must exist at once, because release-please finds the previous release by it). The workflow then runs the checks on the tag, builds `casoware-commerce-components.zip` with `bin/build-zip.sh`, attaches it and publishes the release as the last step, so a release without a verified zip is never public. The script packages only `casoware-commerce-components.php`, `assets/`, `src/`, `readme.txt` and `LICENSE`. It fails if the header, the constant, the stable tag and the release version differ, if the requirements in the header and `readme.txt` differ, or if the zip contains anything else.
