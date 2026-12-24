<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\ModuleRegistry;
use Casoware\CommerceComponents\Modules\DummyShippingPostcode\Module;
use Casoware\CommerceComponents\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class DummyShippingPostcodeTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['cwcomp_test_filters'] = array();
	}

	public function test_module_is_opt_in_and_exposes_configurable_defaults(): void {
		$module = new Module();

		$this->assertFalse( $module->default_enabled() );
		$this->assertSame( Module::DEFAULT_COUNTRIES, $module->settings_fields()['countries']['default'] );
		$this->assertSame( Module::DEFAULT_POSTCODE, $module->settings_fields()['postcode']['default'] );
	}

	public function test_targeted_package_postcode_is_replaced_without_changing_other_destinations(): void {
		$module   = new Module();
		$settings = new Settings(
			array( $module ),
			array(
				'modules'  => array( Module::ID => true ),
				'settings' => array(
					Module::ID => array(
						'countries' => array( 'HK' ),
						'postcode'  => '99999',
					),
				),
			),
			array( 'HK', 'US' )
		);
		$packages = array(
			array(
				'destination' => array(
					'country'  => 'HK',
					'postcode' => 'ABC',
				),
			),
			array(
				'destination' => array(
					'country'  => 'US',
					'postcode' => '10001',
				),
			),
		);

		$module->boot( $settings );
		$filtered = $module->filter_shipping_packages( $packages );

		$this->assertArrayHasKey( 'woocommerce_cart_shipping_packages', $GLOBALS['cwcomp_test_filters'] );
		$this->assertSame( '99999', $filtered[0]['destination']['postcode'] );
		$this->assertSame( '10001', $filtered[1]['destination']['postcode'] );
	}

	public function test_disabled_module_does_not_register_shipping_filter(): void {
		$module   = new Module();
		$registry = new ModuleRegistry();
		$registry->register( $module );
		$settings = new Settings(
			array( $module ),
			array( 'modules' => array( Module::ID => false ) ),
			array( 'AE', 'HK', 'QA', 'PA', 'JM' )
		);

		$registry->boot_enabled( $settings );

		$this->assertArrayNotHasKey( 'woocommerce_cart_shipping_packages', $GLOBALS['cwcomp_test_filters'] );
	}
}
