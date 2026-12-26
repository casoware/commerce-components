# Casoware Commerce Components

Casoware Commerce Components is one WordPress plugin with four checkout and order components for WooCommerce. Each is a module with its own switch and settings. A module that is off changes nothing in checkout, orders or shipping.

| Module | What it does | Default |
|---|---|---|
| [Recipient Customs Tax ID](tax-id.md) | Collects a customs or tax identifier at checkout: required for some destinations, optional for others, hidden for the rest | On |
| [Dummy Shipping Postcode](dummy-shipping-postcode.md) | Uses a fallback postcode when asking shipping methods for rates to configured countries | Off |
| [Normalized Checkout Blocklist](checkout-blocklist.md) | Rejects orders that match email, address, phone, name or IP rules | Off |
| [Shipping Address Characters](shipping-address-characters.md) | Rejects shipping addresses with characters that carrier labels cannot print | Off |

## Where the settings are

Go to **Casoware → Commerce Components**. Each module has its own tab, which shows whether the module is on. Switch **Enabled** on or off, change the settings below it and click **Save Changes**. That saves only the open tab. The settings of a module that is off are dimmed but can still be changed.

Saving needs the `manage_woocommerce` capability, which administrators and shop managers have.

![Commerce Components page in the Casoware menu, with one tab per module and the Recipient Customs Tax ID tab open](images/settings-page.png)

## Choosing from a list

Countries and email recipients are chosen in a table with one row per entry.

- **Filter by name or code** narrows the table, for example `mex` or `MX`. **Show only selected** hides every row that is off.
- To change several rows at once, tick them. Click one row, then ++shift++-click another to tick everything between them. Where a row has more than two states, choose one next to **Set ticked to** and click **Apply**. Rows stay ticked while you change the filter.
- The line under the table counts the rows in each state.

Nothing is stored until you click **Save Changes**.

## Without WooCommerce

If WooCommerce is inactive, the page stays reachable and no module runs.

## Requirements

| | Minimum | Tested with |
|---|---|---|
| WordPress | 7.0 | 7.2 |
| WooCommerce | 11.3 | 11.3 and 11.4 |
| PHP | 8.3 | 8.3 to 8.6 |

The Checkout block, the Store API and High-Performance Order Storage (HPOS) are supported. **The classic shortcode checkout is not supported**: the tax ID field, the blocklist and the address check do nothing there.

## Data

- All settings are in one WordPress option, `cwcomp_settings`.
- Tax IDs are stored on the order by WooCommerce.
- Deactivating or deleting the plugin removes neither.
