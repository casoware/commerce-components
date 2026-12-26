# Install and update

## Install

1. Download `casoware-commerce-components.zip` from the [latest release](https://github.com/casoware/commerce-components/releases/latest). Use that file, not GitHub's "Source code" archives.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**, choose the zip and install it.
3. Activate **Casoware Commerce Components**.
4. Go to **Casoware → Commerce Components**. [Recipient Customs Tax ID](tax-id.md) is already on; check its country list. The other modules are off.

## Update

The plugin checks its GitHub releases through WordPress's own update system. A new version appears on the **Plugins** and **Dashboard → Updates** screens and installs with **Update now**. Auto-updates can be turned on as for any other plugin.

- Drafts and prereleases are ignored.
- The PHP and WordPress versions shown with an update are those the new version needs. If they cannot be read, the update is not offered until a later check finds them.
- A successful check is cached for one hour, a failed one for 15 minutes.
- If GitHub cannot be reached, that check is skipped. The store is not affected.
- The requests to GitHub contain the plugin name and version. They do not contain your site's address.

You can also upload a newer zip the way you installed the first one and choose **Replace current with uploaded**. Settings and order data are kept.

### Changes in 0.5.0

- The settings moved from the WooCommerce menu to **Casoware → Commerce Components**, with one tab per module. All settings are kept.
- Blocked-checkout emails go to users you choose instead of typed addresses. An address you had entered selects the administrator or shop manager it belongs to; any other address stays in the list as "Other address" and keeps receiving the email. If the box was empty, all administrators and the site's administration email receive it.

### Changes in 0.4.0

WordPress 7.0 and WooCommerce 11.3 are now the minimum. Update WooCommerce first: WordPress does not check the WooCommerce version before it installs a plugin update, and with an older WooCommerce no module runs.

### Changes in 0.3.0

The Guest Order Linking module is gone, because it matched accounts by an email address nobody had verified. WooCommerce 11.0 and later links past guest orders itself after the customer confirms the account's email address: see [Customer email confirmation and guest order linking](https://woocommerce.com/document/the-my-account-page/customer-email-confirmation/) in the WooCommerce documentation. Orders the module already linked stay linked.

## Remove

Deactivating the plugin stops every module. Deleting it leaves the settings and the tax IDs stored on orders in the database, so a later reinstall picks up where you left off.
