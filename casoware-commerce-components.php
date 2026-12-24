<?php
/**
 * Plugin Name:       Casoware Commerce Components
 * Description:       Checkout and order components for WooCommerce: recipient tax ID, guest order linking, placeholder postcode, blocklist, address character check.
 * x-release-please-start-version
 * Version:           0.1.0
 * x-release-please-end
 * Plugin URI:        https://github.com/casoware/commerce-components
 * Author:            casoware
 * Author URI:        https://github.com/casoware
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * WC requires at least: 9.9
 * WC tested up to:   11.4
 * Update URI:        https://github.com/casoware/commerce-components
 * Text Domain:       casoware-commerce-components
 * License:           MIT
 * License URI:       https://opensource.org/license/mit
 *
 * @package           CasowareCommerceComponents
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'CWCOMP_VERSION' ) ) {
	define( 'CWCOMP_VERSION', '0.1.0' ); // x-release-please-version
}

if ( ! defined( 'CWCOMP_FILE' ) ) {
	define( 'CWCOMP_FILE', __FILE__ );
}

if ( ! defined( 'CWCOMP_PATH' ) ) {
	define( 'CWCOMP_PATH', plugin_dir_path( __FILE__ ) );
}

require_once CWCOMP_PATH . 'src/Autoloader.php';

\Casoware\CommerceComponents\Autoloader::register();

register_activation_hook(
	__FILE__,
	array( '\Casoware\CommerceComponents\Plugin', 'activate' )
);

\Casoware\CommerceComponents\Plugin::instance( __FILE__ )->boot();

// GITHUB UPDATER: a WordPress.org build leaves out this line, src/Updater/ and the Update URI header.
\Casoware\CommerceComponents\Updater\GitHubReleaseUpdater::register();
