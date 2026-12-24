<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents;

use Casoware\CommerceComponents\Admin\SettingsPage;
use Casoware\CommerceComponents\Modules\CheckoutBlocklist\Module as CheckoutBlocklistModule;
use Casoware\CommerceComponents\Modules\DummyShippingPostcode\Module as DummyShippingPostcodeModule;
use Casoware\CommerceComponents\Modules\GuestOrderLinking\Module as GuestOrderLinkingModule;
use Casoware\CommerceComponents\Modules\RecipientTaxId\Module as RecipientTaxIdModule;
use Casoware\CommerceComponents\Modules\ShippingAddressCharacters\Module as ShippingAddressCharactersModule;
use Casoware\CommerceComponents\Settings\Settings;

final class Plugin {
	private const MINIMUM_WOOCOMMERCE_VERSION = '9.9.0';

	private static ?self $instance = null;

	private ModuleRegistry $registry;

	private Settings $settings;

	private string $plugin_file;

	private bool $booted = false;

	private function __construct( string $plugin_file ) {
		$this->plugin_file = $plugin_file;
		$this->registry    = new ModuleRegistry();
		$this->registry->register( new RecipientTaxIdModule() );
		$this->registry->register( new GuestOrderLinkingModule() );
		$this->registry->register( new DummyShippingPostcodeModule() );
		$this->registry->register( new CheckoutBlocklistModule() );
		$this->registry->register( new ShippingAddressCharactersModule() );
		$this->settings = new Settings( $this->registry->all() );
	}

	public static function instance( string $plugin_file ): self {
		if ( null === self::$instance ) {
			self::$instance = new self( $plugin_file );
		}

		return self::$instance;
	}

	public static function activate(): void {
		if ( null !== self::$instance ) {
			self::$instance->settings->initialize_option();
		}
	}

	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->settings->register();

		$settings_page = new SettingsPage( $this->registry, $this->settings );
		$settings_page->register();

		add_action( 'before_woocommerce_init', array( $this, 'declare_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'boot_modules' ), 20 );
		add_action( 'admin_notices', array( $this, 'render_dependency_notice' ) );

		$this->booted = true;
	}

	public function declare_compatibility(): void {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			$this->plugin_file,
			true
		);
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'cart_checkout_blocks',
			$this->plugin_file,
			true
		);
	}

	public function boot_modules(): void {
		if ( ! $this->has_supported_woocommerce() ) {
			return;
		}

		$recipient_tax_id = $this->registry->get( RecipientTaxIdModule::ID );

		if ( $recipient_tax_id instanceof RecipientTaxIdModule ) {
			$recipient_tax_id->register_order_admin_display( $this->settings );
		}

		$this->registry->boot_enabled( $this->settings );
	}

	public function render_dependency_notice(): void {
		if ( $this->has_supported_woocommerce() || ! current_user_can( $this->admin_capability() ) ) {
			return;
		}

		$message = defined( 'WC_VERSION' )
			? sprintf(
				/* translators: 1: required WooCommerce version, 2: active WooCommerce version. */
				__( 'Casoware Commerce Components requires WooCommerce %1$s or newer. The active version is %2$s.', 'casoware-commerce-components' ),
				self::MINIMUM_WOOCOMMERCE_VERSION,
				WC_VERSION
			)
			: __( 'Casoware Commerce Components requires WooCommerce 9.9 or newer. WooCommerce is not active.', 'casoware-commerce-components' );

		printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( $message ) );
	}

	public function has_supported_woocommerce(): bool {
		return defined( 'WC_VERSION' ) && version_compare( (string) WC_VERSION, self::MINIMUM_WOOCOMMERCE_VERSION, '>=' );
	}

	public function registry(): ModuleRegistry {
		return $this->registry;
	}

	public function settings(): Settings {
		return $this->settings;
	}

	private function admin_capability(): string {
		return defined( 'WC_VERSION' ) ? 'manage_woocommerce' : 'manage_options';
	}
}
