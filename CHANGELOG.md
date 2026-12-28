# Changelog

## [0.5.1](https://github.com/casoware/commerce-components/compare/v0.5.0...v0.5.1) (2026-12-28)


### Documentation

* link the footer to the project list ([5773b12](https://github.com/casoware/commerce-components/commit/5773b12d8bb3fc0326f9f9e88f3f82c17cb03134))

## [0.5.0](https://github.com/casoware/commerce-components/compare/v0.4.0...v0.5.0) (2026-12-26)


### Features

* choose countries in a filterable table ([b43c80d](https://github.com/casoware/commerce-components/commit/b43c80db8c3f0a8ea3d4d4c1d2611ebeb6e66780))
* choose who receives the blocked checkout email ([365a5f1](https://github.com/casoware/commerce-components/commit/365a5f10f0c3939ec01d7b1d7d17bfe06e356356))
* give every component its own settings tab ([76c8e85](https://github.com/casoware/commerce-components/commit/76c8e85abfcfe4d4b83511656c32449e33229aa7))
* hide the Casoware menu when a user can open none of its entries ([20a3207](https://github.com/casoware/commerce-components/commit/20a32073c6c5571574d1d35c8f5e8ca8a2bbc7a7))
* move the settings page to the shared Casoware menu ([c93f6dd](https://github.com/casoware/commerce-components/commit/c93f6dd8295e8fbffd164d2f528697f504506e9c))
* show rejected address characters while the shopper types ([3fc6b44](https://github.com/casoware/commerce-components/commit/3fc6b44b2b97d33410ecd6e2c3d5007f069a09f6))


### Bug Fixes

* **tax-id:** require the tax ID when the shipping rate is only known at checkout ([f458faf](https://github.com/casoware/commerce-components/commit/f458faf4d341e9e9e6f571b7b158c91637b7f6a5))


### Documentation

* describe the new settings page and the live address check ([0399aa3](https://github.com/casoware/commerce-components/commit/0399aa3bbeeb39f7f7736977fa6345f92eaad857))
* update the screenshots for 0.5.0 ([fb7fa4f](https://github.com/casoware/commerce-components/commit/fb7fa4ff32f56d77c4e39d21355b2fe1be1aef99))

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
