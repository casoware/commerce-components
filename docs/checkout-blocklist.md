# Normalized Checkout Blocklist

Rejects an order before payment when the shopper's email, shipping address, phone, name or IP address matches one of your rules. **Off by default**, and with no rules it blocks nothing.

## What the shopper sees

A general message at the top of checkout. It does not say which rule matched, and no payment is taken.

![Checkout with the message that the store is unable to accept the order](images/blocklist-checkout.png)

Express payment buttons that use WooCommerce's Store API are checked too.

## What you see

Each blocked attempt leaves two records. Both contain customer data: the matched rule, the attempted value and the IP address.

- A note on the draft order, under **WooCommerce → Orders → Draft**. WooCommerce deletes old draft orders by itself.

    ![Order note with the type, rule, attempted value and IP address of the blocked attempt](images/blocklist-order-note.png)

- A warning under **WooCommerce → Status → Logs**, source `casoware-commerce-components-blocklist`.

The recipients you chose also get an email, unless you turn that off.

## Settings

![Settings of the Normalized Checkout Blocklist module](images/settings-blocklist.png)

Rules are plain text, one per line. Lines starting with `#` are comments.

| Setting | What it does |
|---|---|
| **Enabled** | Turns the check on |
| **Blocked emails** | `name@example.com` blocks one address, `@example.com` a domain, `.example.com` a domain and its subdomains |
| **Email alias domains** | For these domains, periods and `+tags` before the `@` are ignored, so `j.doe+shop@gmail.com` equals `jdoe@gmail.com`. Default `gmail.com` and `googlemail.com`, which are also treated as one domain |
| **Blocked shipping addresses** | Part of an address, such as street and number. Ignores case, accents and punctuation, treats `Street` and `St.` or `Suite` and `Ste.` as equal, and ignores the order of the two address lines |
| **Blocked phone numbers** | Compared with the billing and the shipping phone. Ignores formatting, and an optional country code on numbers of at least eight digits |
| **Blocked names** | A name or part of one, compared with the billing name and with the shipping name, each on its own. Ignores case, accents, punctuation and extra spaces |
| **Blocked IP addresses** | One IPv4 or IPv6 address, or a CIDR range such as `203.0.113.0/24` |
| **Checkout message** | The text the shopper sees. Keep it general, so it does not help someone work around the rule |
| **Email notifications** | Sends an email about a blocked attempt. Default on |
| **Notification recipients** | Who gets that email: all administrators, or the administrators and shop managers you tick. Default: all administrators, also if nobody is ticked. An address from an earlier version that belongs to none of them is listed as "Other address"; once you untick it and save, it is gone |
| **Notification cooldown** | Minutes between two emails, 1 to 1440. Default 15. The pause starts only after an email was sent, so a failed one is tried again at the next attempt. Order notes and logs are written for every attempt |

## Known limits

- Address and name rules match whole words. `12 Main St` does not block `312 Main St`, but a short rule such as `Main St` blocks everyone on every Main Street.
- If an order has no shipping street, address rules are compared with the billing address. Name and phone rules still check the shipping name and phone.
- IP rules need the visitor's real address. Behind a proxy or CDN, check that WooCommerce records the right one.
- Orders created in wp-admin are not checked.
