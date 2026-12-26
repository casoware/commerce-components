<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\Modules\CheckoutBlocklist\Module as CheckoutBlocklistModule;
use Casoware\CommerceComponents\Modules\RecipientTaxId\Module as RecipientTaxIdModule;
use Casoware\CommerceComponents\Plugin;
use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use PHPUnit\Framework\TestCase;

final class TranslationTest extends TestCase {
	public function test_startup_and_reading_settings_translate_nothing(): void {
		$GLOBALS['cwcomp_test_translation_count'] = 0;

		$plugin = Plugin::instance( CWCOMP_FILE );
		$plugin->settings()->all();
		$plugin->registry()->boot_enabled( $plugin->settings() );

		$this->assertSame( 0, $GLOBALS['cwcomp_test_translation_count'] );
	}

	public function test_every_field_has_a_label_and_a_description(): void {
		foreach ( Plugin::instance( CWCOMP_FILE )->registry()->all() as $module ) {
			foreach ( $module->settings_fields() as $key => $field ) {
				if ( isset( $field['shown_in'] ) ) {
					continue;
				}

				$this->assertNotSame( '', $field['label'](), $key );
				$this->assertNotSame( '', $field['description'](), $key );
			}
		}
	}

	public function test_translatable_default_texts_equal_the_stored_defaults(): void {
		$settings = Plugin::instance( CWCOMP_FILE )->settings();

		$this->assertSame( RecipientTaxIdModule::DEFAULT_LABEL, ( new RecipientTaxIdModule() )->registration_args( $settings )['label'] );

		$blocklist = new CheckoutBlocklistModule();
		$blocklist->boot(
			new \Casoware\CommerceComponents\Settings\Settings(
				array( $blocklist ),
				array( 'settings' => array( CheckoutBlocklistModule::ID => array( 'blocked_emails' => '@spam.example' ) ) ),
				array()
			)
		);

		$this->expectException( RouteException::class );
		$this->expectExceptionMessage( CheckoutBlocklistModule::DEFAULT_ERROR_MESSAGE );
		$blocklist->validate_checkout( new \WC_Order(), new \WP_REST_Request( array( 'billing_address' => array( 'email' => 'buyer@spam.example' ) ) ) );
	}
}
