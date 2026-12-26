# Changelog

## [0.4.0](https://github.com/casoware/commerce-components/compare/v0.3.2...v0.4.0) (2026-12-26)


### ⚠ BREAKING CHANGES

* WordPress 7.0 and WooCommerce 11.3 are now the minimum. Update WooCommerce before the plugin: with an older version no module runs.

### Features

* require WooCommerce 11.3 ([5cf3914](https://github.com/casoware/commerce-components/commit/5cf39147d55d61debb5d6ffe0303b7d13f964789))

## [0.3.2](https://github.com/casoware/commerce-components/compare/v0.3.1...v0.3.2) (2026-12-26)


### Bug Fixes

* **tax-id:** do not ask for the tax ID with local pickup from a shipping zone ([c404e38](https://github.com/casoware/commerce-components/commit/c404e38e052d5706e613fac587d7498e058d59f3))

## [0.3.1](https://github.com/casoware/commerce-components/compare/v0.3.0...v0.3.1) (2026-12-26)


### Bug Fixes

* **blocklist:** send one email for simultaneous blocked checkouts ([ed3018d](https://github.com/casoware/commerce-components/commit/ed3018dcc8ab5148e11434b30cfade0b6cfe6c6b))
* **tax-id:** require the tax ID when one package of a split order ships ([c167766](https://github.com/casoware/commerce-components/commit/c1677664d99d8a0c0c0884a84d90230541e39eff))
* **updater:** withhold an update until its requirements are known ([09dd680](https://github.com/casoware/commerce-components/commit/09dd68080209d799e6986d8643f1b95f0cb119bc))

## [0.3.0](https://github.com/casoware/commerce-components/compare/v0.2.0...v0.3.0) (2026-12-25)


### ⚠ BREAKING CHANGES

* The Guest Order Linking module is gone. New guest orders are no longer attached to an account when they are placed. WooCommerce 11.0 and later links past guest orders after the customer confirms the account's email address. Orders that are already linked stay linked.

### Features

* remove the guest order linking module ([aa662de](https://github.com/casoware/commerce-components/commit/aa662de21e0cfe72917df9f11d4839952e3545f0))


### Bug Fixes

* ask for the tax ID only when the order is shipped ([681f339](https://github.com/casoware/commerce-components/commit/681f339b322c7f7b741d2dc449cb36aa837fc51e))
* keep blocklist notification failures away from the checkout decision ([870b2fa](https://github.com/casoware/commerce-components/commit/870b2fa1dfd744aa1ebcf0c1ebea94c92cedaef1))
* mask the tax ID on customer order pages and in customer emails ([bbde990](https://github.com/casoware/commerce-components/commit/bbde990cef86e1a24ff0f848f307fd4a15c64011))
* match the shipping name in the blocklist without a shipping street ([5bd9d17](https://github.com/casoware/commerce-components/commit/5bd9d171f69e044d642037261cddff24968ad176))
* take update requirements from the offered release ([6d319c4](https://github.com/casoware/commerce-components/commit/6d319c48fdddf4c8bd26ffdae01fcbaec2ee6fba))


### Documentation

* adopt the Casoware look for the documentation site ([ed3fa83](https://github.com/casoware/commerce-components/commit/ed3fa837b7754149edbea64a0ead094422450011))
* keep code names whole in tables and make the copy button visible ([a9df9be](https://github.com/casoware/commerce-components/commit/a9df9be90ef906bf6f4956d1fa16be85c36b064a))
* show the tax ID display setting in the screenshots ([5f2ecec](https://github.com/casoware/commerce-components/commit/5f2ecec9427d3a974044137ebf202cc4da175524))


### Continuous Integration

* publish a release only after its zip is verified ([15f7322](https://github.com/casoware/commerce-components/commit/15f73227b4f93237621cd193115be9a03f66f160))

## [0.2.0](https://github.com/casoware/commerce-components/compare/v0.1.0...v0.2.0) (2026-12-24)


### Features

* add docs and settings links to the plugin row ([b3a2da4](https://github.com/casoware/commerce-components/commit/b3a2da452b1fe6cee34483f8d53ee2705b4803db))

## 0.1.0 (2026-12-24)


### Features

* initial public release ([0abb4ab](https://github.com/casoware/commerce-components/commit/0abb4aba63b168cadc7d9034db8fb0c5f8351213))
