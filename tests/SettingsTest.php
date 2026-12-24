<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\Modules\RecipientTaxId\Module;
use Casoware\CommerceComponents\Modules\CheckoutBlocklist\Module as CheckoutBlocklistModule;
use Casoware\CommerceComponents\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {
	private const KNOWN_COUNTRIES = array( 'US', ...Module::DEFAULT_REQUIRED_COUNTRIES, ...Module::DEFAULT_OPTIONAL_COUNTRIES );

	public function test_defaults_merge_into_partial_stored_configuration(): void {
		$module   = new Module();
		$settings = new Settings(
			array( $module ),
			array( 'modules' => array( 'recipient_tax_id' => false ) ),
			self::KNOWN_COUNTRIES
		);

		$all = $settings->all();

		$this->assertSame( Settings::SCHEMA_VERSION, $all['version'] );
		$this->assertFalse( $all['modules']['recipient_tax_id'] );
		$this->assertSame( Module::DEFAULT_REQUIRED_COUNTRIES, $all['settings']['recipient_tax_id']['required_countries'] );
		$this->assertSame( Module::DEFAULT_OPTIONAL_COUNTRIES, $all['settings']['recipient_tax_id']['optional_countries'] );
		$this->assertSame( Module::DEFAULT_LABEL, $all['settings']['recipient_tax_id']['label'] );
		$this->assertSame( Module::DEFAULT_MAX_LENGTH, $all['settings']['recipient_tax_id']['max_length'] );
	}

	public function test_unknown_modules_and_settings_are_not_persisted(): void {
		$settings = new Settings(
			array( new Module() ),
			array(
				'modules'  => array( 'unknown' => true ),
				'settings' => array(
					'unknown'          => array( 'enabled' => true ),
					'recipient_tax_id' => array( 'unknown' => 'discard me' ),
				),
			),
			self::KNOWN_COUNTRIES
		);

		$all = $settings->sanitize( $settings->all() );

		$this->assertArrayNotHasKey( 'unknown', $all['modules'] );
		$this->assertArrayNotHasKey( 'unknown', $all['settings']['recipient_tax_id'] );
		$this->assertArrayNotHasKey( 'unknown', $all['settings'] );
	}

	public function test_values_are_sanitized_and_country_codes_are_limited_to_woocommerce_codes(): void {
		$settings = new Settings(
			array( new Module() ),
			array(
				'modules'  => array( 'recipient_tax_id' => '0' ),
				'settings' => array(
					'recipient_tax_id' => array(
						'required_countries' => array( 'mx', 'US', 'NO', 'MX' ),
						'optional_countries' => array( 'us', 'br', 'NO', 'BR' ),
						'label'              => "Custom <b>label</b>\n",
						'max_length'         => '999',
					),
				),
			),
			array( 'US', 'MX', 'BR' )
		);

		$all = $settings->sanitize( $settings->all() );

		$this->assertFalse( $all['modules']['recipient_tax_id'] );
		// Reading must not load WooCommerce's country list, so the unknown code is dropped on save.
		$this->assertSame( array( 'MX', 'US', 'NO' ), $settings->module_settings( Module::ID )['required_countries'] );
		$this->assertSame( array( 'MX', 'US' ), $all['settings']['recipient_tax_id']['required_countries'] );
		$this->assertSame( array( 'BR' ), $all['settings']['recipient_tax_id']['optional_countries'] );
		$this->assertSame( 'Custom label', $all['settings']['recipient_tax_id']['label'] );
		$this->assertSame( 255, $all['settings']['recipient_tax_id']['max_length'] );
	}

	public function test_invalid_values_fall_back_to_safe_defaults(): void {
		$settings = new Settings(
			array( new Module() ),
			array(
				'settings' => array(
					'recipient_tax_id' => array(
						'required_countries' => 'MX',
						'label'              => array( 'invalid' ),
						'max_length'         => 0,
					),
				),
			),
			self::KNOWN_COUNTRIES
		);

		$all = $settings->all();

		$this->assertSame( array(), $all['settings']['recipient_tax_id']['required_countries'] );
		$this->assertSame( Module::DEFAULT_LABEL, $all['settings']['recipient_tax_id']['label'] );
		$this->assertSame( Module::DEFAULT_MAX_LENGTH, $all['settings']['recipient_tax_id']['max_length'] );
	}

	public function test_custom_country_survives_when_woocommerce_country_data_is_unavailable(): void {
		$stored   = array(
			'settings' => array(
				Module::ID => array( 'required_countries' => array( 'US', 'MX' ) ),
			),
		);
		$settings = new Settings( array( new Module() ), $stored, array() );

		$this->assertSame( array( 'US', 'MX' ), $settings->module_settings( Module::ID )['required_countries'] );
		$this->assertSame(
			array( 'US' ),
			$settings->sanitize(
				array( 'settings' => array( Module::ID => array( 'required_countries' => array( 'US', 'ZZ' ) ) ) )
			)['settings'][ Module::ID ]['required_countries']
		);
	}

	public function test_a_country_on_both_lists_is_only_required(): void {
		$settings = new Settings(
			array( new Module() ),
			array( 'settings' => array( Module::ID => array( 'required_countries' => array( 'NO', 'MX' ) ) ) ),
			self::KNOWN_COUNTRIES
		);

		$module_settings = $settings->module_settings( Module::ID );

		$this->assertContains( 'NO', $module_settings['required_countries'] );
		$this->assertNotContains( 'NO', $module_settings['optional_countries'] );
		$this->assertContains( 'ZA', $module_settings['optional_countries'] );
	}

	public function test_default_country_lists_do_not_overlap(): void {
		$this->assertSame( array(), array_intersect( Module::DEFAULT_REQUIRED_COUNTRIES, Module::DEFAULT_OPTIONAL_COUNTRIES ) );
	}

	public function test_settings_registration_uses_the_page_capability_filter(): void {
		$GLOBALS['cwcomp_test_filters'] = array();
		$settings                       = new Settings( array( new Module() ), array(), array( 'US' ) );

		$settings->register();

		$this->assertArrayHasKey( 'option_page_capability_' . Settings::OPTION_GROUP, $GLOBALS['cwcomp_test_filters'] );
		$this->assertSame( 'manage_options', $settings->required_capability() );
	}

	public function test_textarea_settings_preserve_lines_and_allow_empty_alias_domains(): void {
		$module   = new CheckoutBlocklistModule();
		$settings = new Settings(
			array( $module ),
			array(
				'settings' => array(
					CheckoutBlocklistModule::ID => array(
						'blocked_emails'        => "<b>bad@example.com</b>\n@spam.example",
						'email_alias_domains'   => '',
						'notification_cooldown' => 9999,
					),
				),
			),
			array()
		);

		$module_settings = $settings->module_settings( CheckoutBlocklistModule::ID );

		$this->assertSame( "bad@example.com\n@spam.example", $module_settings['blocked_emails'] );
		$this->assertSame( '', $module_settings['email_alias_domains'] );
		$this->assertSame( 1440, $module_settings['notification_cooldown'] );
	}
}
