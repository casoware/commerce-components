# Casoware Commerce Components

Five checkout and order components for WooCommerce in one WordPress plugin. Each is switched on and configured separately, and one that is off changes nothing.

| Module | What it does | Default |
|---|---|---|
| [Recipient Customs Tax ID](https://casoware.github.io/commerce-components/tax-id/) | Collects a customs or tax identifier at checkout: required for some destinations, optional for others | On |
| [Guest Order Linking](https://casoware.github.io/commerce-components/guest-order-linking/) | Attaches a new guest order to the account matching its billing email | Off |
| [Dummy Shipping Postcode](https://casoware.github.io/commerce-components/dummy-shipping-postcode/) | Uses a fallback postcode for shipping-rate lookups to configured countries | Off |
| [Normalized Checkout Blocklist](https://casoware.github.io/commerce-components/checkout-blocklist/) | Rejects orders that match email, address, phone, name or IP rules | Off |
| [Shipping Address Characters](https://casoware.github.io/commerce-components/shipping-address-characters/) | Rejects shipping addresses with characters that carrier labels cannot print | Off |

**[Documentation](https://casoware.github.io/commerce-components/)**: every setting, what shoppers see, known limits, and [tax ID rules by country](https://casoware.github.io/commerce-components/tax-id-countries/).

## Install

Download `casoware-commerce-components.zip` from the [latest release](https://github.com/casoware/commerce-components/releases/latest) and upload it under **Plugins → Add Plugin → Upload Plugin**. Settings are under **WooCommerce → Commerce Components**. Later versions arrive as normal WordPress plugin updates.

Requires WordPress 6.7, WooCommerce 9.9 and PHP 8.3 or newer. Works with the Checkout block, the Store API and High-Performance Order Storage. The classic shortcode checkout is not supported.

## Development

`composer install`, then `composer check` for syntax, coding standards and tests. The plugin has no runtime dependencies. [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) describes the code, and [CONTRIBUTING.md](CONTRIBUTING.md) the rules for changes and the release process.

## License

[MIT](LICENSE)
