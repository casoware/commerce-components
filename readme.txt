=== Casoware Commerce Components ===
Contributors: casoware
Tags: checkout, customs, tax id, fraud, shipping address
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.3
License: MIT
License URI: https://opensource.org/license/mit
Version marker: x-release-please-start-version
Stable tag: 0.1.0
Version marker: x-release-please-end

Checkout and order components for WooCommerce: recipient tax ID, guest order linking, placeholder postcode, blocklist, address character check.

== Description ==

Casoware Commerce Components contains five modules, each enabled and configured separately under WooCommerce > Commerce Components:

* Recipient Customs Tax ID: collects a customs or tax identifier, required for some shipping destinations and optional for others. Enabled by default.
* Guest Order Linking: links a new guest order to the single account matching its billing email.
* Dummy Shipping Postcode: uses a fallback postcode for shipping-rate lookups to configured countries.
* Normalized Checkout Blocklist: rejects orders that match email, address, phone, name or IP rules.
* Shipping Address Characters: rejects shipping addresses with characters that carrier labels cannot print, and tells the shopper which fields to retype.

Casoware Commerce Components requires WooCommerce 9.9 or newer. It supports the Checkout Block, the Store API and High-Performance Order Storage. Classic shortcode checkout is not supported.

Documentation: https://casoware.github.io/commerce-components/

== Installation ==

1. Download `casoware-commerce-components.zip` from the latest release at https://github.com/casoware/commerce-components/releases.
2. In WordPress, go to Plugins > Add Plugin > Upload Plugin.
3. Select the ZIP, install it, and activate Casoware Commerce Components.
4. Configure the modules under WooCommerce > Commerce Components.

== Updates ==

Stable GitHub Releases are offered through the normal WordPress plugin update screens. The plugin installs the `casoware-commerce-components.zip` asset attached to each release. Drafts and prereleases are ignored.

== Changelog ==

See https://github.com/casoware/commerce-components/releases
