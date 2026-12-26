<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\ModuleRegistry;
use Casoware\CommerceComponents\Modules\RecipientTaxId\Module;
use Casoware\CommerceComponents\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class RecipientTaxIdTest extends TestCase {
	private const KNOWN_COUNTRIES = array( 'US', 'CA', ...Module::DEFAULT_REQUIRED_COUNTRIES, ...Module::DEFAULT_OPTIONAL_COUNTRIES );

	protected function setUp(): void {
		$GLOBALS['cwcomp_test_actions']           = array();
		$GLOBALS['cwcomp_test_filters']           = array();
		$GLOBALS['cwcomp_test_registered_fields'] = array();
	}

	public function test_registration_uses_order_location_and_shipping_country_conditions(): void {
		$module = new Module();
		$args   = $module->registration_args( $this->settings() );

		$this->assertSame( Module::FIELD_ID, $args['id'] );
		$this->assertSame( 'order', $args['location'] );
		$this->assertSame( 'text', $args['type'] );
		$this->assertSame( Module::DEFAULT_REQUIRED_COUNTRIES, $this->required_countries( $args ) );
		$this->assertSame( array( ...Module::DEFAULT_REQUIRED_COUNTRIES, ...Module::DEFAULT_OPTIONAL_COUNTRIES ), $this->visible_countries( $args ) );
		$this->assertArrayNotHasKey( 'billing_address', $args['required']['customer']['properties'] );
	}

	public function test_the_field_applies_only_to_orders_that_are_shipped(): void {
		$args = ( new Module() )->registration_args( $this->settings() );
		$cart = $args['required']['cart']['properties'];

		$this->assertSame( array( 'const' => true ), $cart['needs_shipping'] );
		$this->assertSame( $args['required']['cart'], $args['hidden']['not']['properties']['cart'] );

		// Not shipped only when there are selected rates and all of them are pickup rates. An empty list
		// means that no rate has been calculated yet, and the order still needs the tax ID.
		$this->assertSame( array( 'needs_shipping', 'shipping_rates' ), array_keys( $cart ) );
		$collected = $cart['shipping_rates']['not'];
		$this->assertSame( array( 'type', 'minItems', 'items' ), array_keys( $collected ) );
		$this->assertSame( 1, $collected['minItems'] );
		$pickup = '/' . $collected['items']['pattern'] . '/';
		$this->assertMatchesRegularExpression( $pickup, 'local_pickup:2' );
		$this->assertMatchesRegularExpression( $pickup, 'pickup_location:0' );
		$this->assertDoesNotMatchRegularExpression( $pickup, 'flat_rate:1' );
		$this->assertDoesNotMatchRegularExpression( $pickup, 'local_pickup_courier:1' );
	}

	/**
	 * @dataProvider destination_country_provider
	 */
	public function test_destination_country_matrix( string $country, bool $visible, bool $required ): void {
		$args = ( new Module() )->registration_args( $this->settings() );

		$this->assertSame( $visible, in_array( $country, $this->visible_countries( $args ), true ) );
		$this->assertSame( $required, in_array( $country, $this->required_countries( $args ), true ) );
	}

	/**
	 * @return array<string, array{string, bool, bool}>
	 */
	public static function destination_country_provider(): array {
		return array(
			'US is hidden'   => array( 'US', false, false ),
			'CA is hidden'   => array( 'CA', false, false ),
			'MX is required' => array( 'MX', true, true ),
			'IL is required' => array( 'IL', true, true ),
			'NO is optional' => array( 'NO', true, false ),
			'ZA is optional' => array( 'ZA', true, false ),
		);
	}

	public function test_attributes_use_camel_case_max_length_and_sanitization(): void {
		$args = ( new Module() )->registration_args( $this->settings() );

		$this->assertSame( 'off', $args['attributes']['autocomplete'] );
		$this->assertSame( Module::DEFAULT_MAX_LENGTH, $args['attributes']['maxLength'] );
		$this->assertArrayNotHasKey( 'maxlength', $args['attributes'] );
		$this->assertSame(
			array(
				'type'      => 'string',
				'maxLength' => Module::DEFAULT_MAX_LENGTH,
			),
			$args['validation']
		);
		$this->assertSame( 'sanitize_text_field', $args['sanitize_callback'] );
	}

	public function test_changed_settings_change_registration_configuration(): void {
		$settings = new Settings(
			array( new Module() ),
			array(
				'settings' => array(
					'recipient_tax_id' => array(
						'required_countries' => array( 'US' ),
						'optional_countries' => array( 'CA' ),
						'label'              => 'Importer ID',
						'max_length'         => 20,
					),
				),
			),
			self::KNOWN_COUNTRIES
		);
		$args     = ( new Module() )->registration_args( $settings );

		$this->assertSame( array( 'US' ), $this->required_countries( $args ) );
		$this->assertSame( array( 'US', 'CA' ), $this->visible_countries( $args ) );
		$this->assertSame( 'Importer ID', $args['label'] );
		$this->assertSame( 20, $args['attributes']['maxLength'] );
		$this->assertSame( 20, $args['validation']['maxLength'] );
	}

	public function test_empty_lists_never_produce_an_empty_schema_enum(): void {
		$optional_only = $this->settings( array( 'required_countries' => array() ) );
		$args          = ( new Module() )->registration_args( $optional_only );

		$this->assertFalse( $args['required'] );
		$this->assertSame( Module::DEFAULT_OPTIONAL_COUNTRIES, $this->visible_countries( $args ) );

		$module = new Module();
		$module->boot(
			$this->settings(
				array(
					'required_countries' => array(),
					'optional_countries' => array(),
				)
			)
		);
		$module->register_checkout_field();

		$this->assertSame( array(), $GLOBALS['cwcomp_test_registered_fields'] );
	}

	public function test_disabled_module_does_not_register_operational_hooks(): void {
		$module   = new Module();
		$registry = new ModuleRegistry();
		$registry->register( $module );
		$settings = new Settings(
			array( $module ),
			array( 'modules' => array( Module::ID => false ) ),
			self::KNOWN_COUNTRIES
		);

		$registry->boot_enabled( $settings );

		$this->assertSame( array(), $GLOBALS['cwcomp_test_actions'] );
	}

	public function test_enabled_module_registers_the_native_field(): void {
		$module = new Module();
		$module->boot( $this->settings() );
		$module->register_checkout_field();

		$this->assertCount( 1, $GLOBALS['cwcomp_test_registered_fields'] );
		$this->assertSame( Module::FIELD_ID, $GLOBALS['cwcomp_test_registered_fields'][0]['id'] );
	}

	public function test_historical_admin_display_registers_without_checkout_hooks(): void {
		$module   = new Module();
		$settings = new Settings(
			array( $module ),
			array( 'modules' => array( Module::ID => false ) ),
			self::KNOWN_COUNTRIES
		);
		$registry = new ModuleRegistry();
		$registry->register( $module );

		$module->register_order_admin_display( $settings );
		$registry->boot_enabled( $settings );

		$this->assertArrayHasKey( 'woocommerce_admin_order_data_after_shipping_address', $GLOBALS['cwcomp_test_actions'] );
		$this->assertArrayNotHasKey( 'wp_loaded', $GLOBALS['cwcomp_test_actions'] );
	}

	public function test_admin_display_shows_the_value_only_while_woocommerce_does_not(): void {
		$module = new Module();
		$module->register_order_admin_display( $this->settings() );

		ob_start();
		$module->display_order_value( new \WC_Order() );
		$this->assertStringContainsString( 'XAXX010101000', (string) ob_get_clean() );

		$module->boot( $this->settings() );
		$module->register_checkout_field();

		ob_start();
		$module->display_order_value( new \WC_Order() );
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_only_customer_output_masks_the_value(): void {
		$filter = 'woocommerce_order_get__wc_other/' . Module::FIELD_ID;
		$block  = 'woocommerce/order-confirmation-additional-fields';
		$module = new Module();
		$module->boot( $this->settings() );

		$read = static fn (): string => $GLOBALS['cwcomp_test_filters'][ $filter ][0]['callback']( 'XAXX010101000' );

		// Runs the callbacks registered for a hook in priority order and reads the value in the middle, as WooCommerce does.
		$read_during = static function ( array $callbacks, array $args ) use ( $read ): string {
			usort( $callbacks, static fn ( array $a, array $b ): int => $a['priority'] <=> $b['priority'] );
			$callbacks[0]['callback']( ...array_slice( $args, 0, $callbacks[0]['accepted_args'] ) );
			$value = $read();
			$callbacks[1]['callback']( ...array_slice( $args, 0, $callbacks[1]['accepted_args'] ) );

			return $value;
		};
		$email       = $GLOBALS['cwcomp_test_actions']['woocommerce_email_customer_details'];
		$details     = $GLOBALS['cwcomp_test_actions']['woocommerce_order_details_after_customer_details'];

		$this->assertSame( 'XAXX010101000', $read(), 'order screen, REST API and other readers' );
		$this->assertSame( 'XAXX010101000', $read_during( $email, array( new \WC_Order(), true ) ), 'email to the store' );
		$this->assertSame( '****1000', $read_during( $email, array( new \WC_Order(), false ) ), 'email to the customer' );
		$this->assertSame( 'XAXX010101000', $read(), 'after an email' );
		$this->assertSame( '****1000', $read_during( $details, array( new \WC_Order() ) ), 'order details' );
		$this->assertSame( 'XAXX010101000', $read(), 'after the order details' );

		$module->start_block_output( null, array( 'blockName' => 'core/paragraph' ) );
		$this->assertSame( 'XAXX010101000', $read(), 'another block' );
		$module->start_block_output( null, array( 'blockName' => $block ) );
		$this->assertSame( '****1000', $read(), 'order confirmation block' );
		$this->assertSame( '****23', $module->mask_for_customer( '0123' ), 'half of a short value stays hidden' );
		$this->assertSame( '****', $module->mask_for_customer( '7' ) );
		$GLOBALS['cwcomp_test_filters'][ 'render_block_' . $block ][0]['callback']( '' );
		$this->assertSame( 'XAXX010101000', $read(), 'after the order confirmation block' );

		$GLOBALS['cwcomp_test_filters'] = array();
		( new Module() )->boot( $this->settings( array( 'show_full_value' => true ) ) );
		$this->assertSame( array(), $GLOBALS['cwcomp_test_filters'], 'full value allowed by the setting' );
	}

	/**
	 * @param array<string, mixed> $values
	 */
	private function settings( array $values = array() ): Settings {
		return new Settings( array( new Module() ), array( 'settings' => array( Module::ID => $values ) ), self::KNOWN_COUNTRIES );
	}

	/**
	 * @param array<string, mixed> $args
	 * @return array<int, string>
	 */
	private function required_countries( array $args ): array {
		return $args['required']['customer']['properties']['shipping_address']['properties']['country']['enum'];
	}

	/**
	 * @param array<string, mixed> $args
	 * @return array<int, string>
	 */
	private function visible_countries( array $args ): array {
		return $args['hidden']['not']['properties']['customer']['properties']['shipping_address']['properties']['country']['enum'];
	}
}
