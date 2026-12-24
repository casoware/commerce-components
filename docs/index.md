# Casoware Commerce Components

Casoware Commerce Components is one WordPress plugin with five checkout and order components for WooCommerce. Each is a module with its own switch and settings. A module that is off changes nothing in checkout, orders or shipping.

| Module | What it does | Default |
|---|---|---|
| [Recipient Customs Tax ID](tax-id.md) | Collects a customs or tax identifier at checkout: required for some destinations, optional for others, hidden for the rest | On |
| [Guest Order Linking](guest-order-linking.md) | Attaches a new guest order to the one account that matches its billing email | Off |
| [Dummy Shipping Postcode](dummy-shipping-postcode.md) | Uses a fallback postcode when asking shipping methods for rates to configured countries | Off |
| [Normalized Checkout Blocklist](checkout-blocklist.md) | Rejects orders that match email, address, phone, name or IP rules | Off |
| [Shipping Address Characters](shipping-address-characters.md) | Rejects shipping addresses with characters that carrier labels cannot print | Off |

## Where the settings are

All modules are on one page, **WooCommerce → Commerce Components**. Tick **Enabled** for the modules you want and click **Save Changes** at the bottom. Saving needs the `manage_woocommerce` capability, which administrators and shop managers have.

![Commerce Components page under the WooCommerce menu, showing the Recipient Customs Tax ID module](images/settings-page.png)

If WooCommerce is inactive, the page moves to **Settings → Commerce Components** and no module runs.

## Requirements

| | Minimum | Tested with |
|---|---|---|
| WordPress | 6.7 | 7.2 |
| WooCommerce | 9.9 | 11.3 and 11.4 |
| PHP | 8.3 | 8.3 to 8.6 |

The Checkout block, the Store API and High-Performance Order Storage (HPOS) are supported. **The classic shortcode checkout is not supported**: the tax ID field, the blocklist and the address check do nothing there.

## Data

- All settings are in one WordPress option, `cwcomp_settings`.
- Tax IDs are stored on the order by WooCommerce.
- Deactivating or deleting the plugin removes neither.
