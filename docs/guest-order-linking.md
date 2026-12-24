# Guest Order Linking

When someone who has an account checks out without logging in, WooCommerce saves a guest order that does not appear in their account. This module attaches the order to the account. **Off by default.**

## What it does

When a guest places an order, the module looks for accounts whose login email or saved billing email equals the billing email on the order.

| Accounts found | Result |
|---|---|
| Exactly one | The order is assigned to that account |
| None | The order stays a guest order |
| Several | The order stays a guest order |

The shopper sees nothing different during checkout, and is not logged in. The order appears under **My account → Orders** the next time they log in, and the order screen in wp-admin shows the account as the customer:

![Order placed as a guest, showing the matching account in the Customer field](images/guest-order-linked.png)

## Settings

![Settings of the Guest Order Linking module](images/settings-guest-order-linking.png)

**Enabled** is the only setting.

## Known limits

- **WooCommerce does not verify a saved billing email.** If an account has saved someone else's address as its billing email, and no other account uses that address, that person's later guest orders are attached to the wrong account, where its owner can see them. Leave the module off if that matters for your store.
- Only the order being placed is handled. WooCommerce 11.0 and newer links earlier guest orders itself after the customer verifies their email address.
- Turning the module off does not unlink orders. Change the customer on the order screen if you need to.
