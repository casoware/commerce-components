# Recipient Customs Tax ID

Customs in many countries wants the recipient's tax or identity number on a parcel, and holds or returns the parcel without it. This module asks for that number at checkout, only when the order ships to a country that needs it. **On by default.**

## What the shopper sees

One text field in the **Additional order information** step of the Checkout block. It follows the **shipping** country, not the billing country, and changes as soon as the shopper picks another country.

| Shipping country is on | Field |
|---|---|
| Required destinations | Shown. The order cannot be placed while it is empty |
| Optional destinations | Shown, marked "(optional)". The order can be placed with or without it |
| Neither list | Not shown |

The field is also not shown, and not required, when nothing is shipped: the cart holds only virtual products, or the shopper collects the whole order, by **Local pickup** in a shipping zone or at a pickup location. If one part is collected and another is shipped, the table above applies. WooCommerce 9.9 cannot hide the field in these cases; there it is shown as optional.

Older WooCommerce versions keep the error of an empty required field when the field becomes optional while the page is open. The shopper then has to type something in the field, and may delete it again, before the order can be placed. In WooCommerce 9.9 this happens after a switch to pickup, and up to at least 10.4 after a switch from a required to an optional country. WooCommerce 11.4 does not have this problem.

Shipping to Mexico, a required destination, after clicking **Place Order** with the field empty:

![Checkout field with an error asking for a valid tax ID](images/tax-id-required.png)

Shipping to Norway, an optional destination:

![The same field marked optional](images/tax-id-optional.png)

WooCommerce checks the field in the browser and again on the server, so an order sent straight to the Store API is held to the same rule.

## Where the number ends up

It is stored once on the order. The number can be a passport number, so only the store sees all of it:

| Where | What is shown |
|---|---|
| Order screen in wp-admin, order emails to the store, WooCommerce REST API for users who may read orders | The full number |
| Order received page, **My account → Orders**, order emails to the customer | `****` and the last characters, four at most |

Turn on **Show the full tax ID to the customer** to show the whole number everywhere. The setting changes only what is displayed, never the stored number, and applies to earlier orders too. The number stays visible on the order screen if you later turn the module off.

![Order details in wp-admin with the tax ID under the shipping address](images/tax-id-order.png)

The plugin does not send the number to a carrier. Copy it into the recipient tax ID or importer reference field of your label software, or map it there if the software can read WooCommerce's additional checkout fields. The field's ID is `casoware-commerce-components/recipient-tax-id`.

## Settings

![Settings of the Recipient Customs Tax ID module](images/settings-tax-id.png)

| Setting | What it does |
|---|---|
| **Enabled** | Turns the field on. When off, checkout does not ask for the number |
| **Required destinations** | Countries where the field is shown and must be filled in. Default: Argentina, Brazil, Chile, Ecuador, Indonesia, Israel, Mexico, Oman, Paraguay, Saudi Arabia, South Korea, Uruguay, Vietnam |
| **Optional destinations** | Countries where the field is shown but may be left empty. Default: Aruba, Bahrain, Botswana, China, Dominican Republic, India, Iraq, Italy, Jordan, Kazakhstan, Kuwait, Namibia, Norway, Pakistan, Panama, Peru, Philippines, Qatar, Russia, South Africa, Spain, Taiwan, Thailand, Türkiye, United Arab Emirates |
| **Field label** | The text on the field. Name the identifiers your customers know |
| **Maximum length** | Longest accepted value, 1 to 255 characters. Default 64 |
| **Show the full tax ID to the customer** | Shows the whole number on the customer's order pages and in the customer's emails. Default off: only the last characters are shown |

To change a country list, hold ++ctrl++ (++cmd++ on a Mac) and click countries. A click without the key replaces the whole selection. The line under the list shows what is saved.

A country selected in both lists is treated as required, and is removed from the optional list when you save.

[Recipient Tax ID by country](tax-id-countries.md) explains the defaults and what each country asks for.

## Known limits

- Only presence and length are checked, not the format. Formats differ by country, many contain letters, and most countries accept a passport number from foreigners.
- The field asks for a number, never for a copy of a document. Where customs wants a copy, the carrier collects it.
- The field is part of the Checkout block's order information step. If that step was removed from your checkout page, add it back in the block editor.
