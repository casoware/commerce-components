# Install and update

## Install

1. Download `casoware-commerce-components.zip` from the [latest release](https://github.com/casoware/commerce-components/releases/latest). Use that file, not GitHub's "Source code" archives.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**, choose the zip and install it.
3. Activate **Casoware Commerce Components**.
4. Go to **WooCommerce → Commerce Components**. [Recipient Customs Tax ID](tax-id.md) is already on; check its country lists. The other modules are off.

## Update

The plugin checks its GitHub releases through WordPress's own update system. A new version appears on the **Plugins** and **Dashboard → Updates** screens and installs with **Update now**. Auto-updates can be turned on as for any other plugin.

- Drafts and prereleases are ignored.
- The PHP and WordPress versions shown with an update are those the new version needs. If they cannot be read, none are shown; WordPress still refuses to install a version that your site cannot run.
- A successful check is cached for one hour, a failed one for 15 minutes.
- If GitHub cannot be reached, that check is skipped. The store is not affected.
- The requests to GitHub contain the plugin name and version. They do not contain your site's address.

You can also upload a newer zip the way you installed the first one and choose **Replace current with uploaded**. Settings and order data are kept.

## Remove

Deactivating the plugin stops every module. Deleting it leaves the settings and the tax IDs stored on orders in the database, so a later reinstall picks up where you left off.
