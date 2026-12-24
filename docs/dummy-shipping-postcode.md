# Dummy Shipping Postcode

Some shipping methods return no rates without a postcode, even for countries that do not use postcodes. This module gives them a placeholder. **Off by default.**

## What it does

For the configured countries, the postcode in the shipping-rate lookup is replaced with the fallback postcode. This also happens when the shopper typed a postcode.

The shopper sees shipping options where there were none before. The address they entered, the address on the order and your shipping labels are not changed.

## Settings

![Settings of the Dummy Shipping Postcode module](images/settings-dummy-postcode.png)

| Setting | What it does |
|---|---|
| **Enabled** | Turns the replacement on |
| **Destinations** | Countries whose rate lookups use the fallback postcode. Default: Hong Kong, Jamaica, Panama, Qatar, United Arab Emirates |
| **Fallback postcode** | The postcode passed to shipping methods. Default `00000` |

To change the list, hold ++ctrl++ (++cmd++ on a Mac) and click countries. A click without the key replaces the whole selection. The line under the list shows what is saved.

## Known limits

- WooCommerce also uses this address to choose the shipping zone. If you have a zone limited to certain postcodes in one of these countries, it is matched against the fallback postcode.
- It helps only with methods that need *some* postcode. A carrier that checks whether the postcode exists may still return no rates.
