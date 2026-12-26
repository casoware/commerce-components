<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\ModuleRegistry;
use Casoware\CommerceComponents\Modules\CheckoutBlocklist\Matcher;
use Casoware\CommerceComponents\Modules\CheckoutBlocklist\Module;
use Casoware\CommerceComponents\Modules\CheckoutBlocklist\Normalizer;
use Casoware\CommerceComponents\Settings\Settings;
use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use PHPUnit\Framework\TestCase;

final class CheckoutBlocklistTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['cwcomp_test_actions']     = array();
		$GLOBALS['cwcomp_test_ip_address']  = '';
		$GLOBALS['cwcomp_test_options']     = array( 'admin_email' => 'owner@example.com' );
		$GLOBALS['wpdb']->rows              = array();
		$GLOBALS['cwcomp_test_log_records'] = array();
		$GLOBALS['cwcomp_test_mails']       = array();
		$GLOBALS['cwcomp_test_mail_result'] = true;
	}

	public function test_module_is_opt_in_and_registers_store_api_validation(): void {
		$module   = new Module();
		$settings = new Settings( array( $module ), array(), array() );

		$module->boot( $settings );

		$this->assertFalse( $module->default_enabled() );
		$this->assertSame(
			2,
			$GLOBALS['cwcomp_test_actions']['woocommerce_store_api_checkout_update_order_from_request'][0]['accepted_args']
		);
	}

	public function test_disabled_module_registers_no_checkout_hook(): void {
		$module   = new Module();
		$registry = new ModuleRegistry();
		$registry->register( $module );
		$settings = new Settings(
			array( $module ),
			array( 'modules' => array( Module::ID => false ) ),
			array()
		);

		$registry->boot_enabled( $settings );

		$this->assertArrayNotHasKey( 'woocommerce_store_api_checkout_update_order_from_request', $GLOBALS['cwcomp_test_actions'] );
	}

	public function test_gmail_periods_plus_tags_and_googlemail_alias_are_normalized(): void {
		$matcher  = new Matcher();
		$settings = $this->settings(
			array(
				'blocked_emails'      => 'john.doe@googlemail.com',
				'email_alias_domains' => Module::DEFAULT_EMAIL_ALIAS_DOMAINS,
			)
		);

		$match = $matcher->match( array( 'email' => 'j.o.h.n.d.o.e+shop@gmail.com' ), $settings );

		$this->assertSame( 'email', $match['type'] ?? null );
	}

	public function test_periods_and_plus_are_preserved_for_unconfigured_domains(): void {
		$matcher  = new Matcher();
		$settings = $this->settings(
			array(
				'blocked_emails'      => 'john.doe@example.com',
				'email_alias_domains' => Module::DEFAULT_EMAIL_ALIAS_DOMAINS,
			)
		);

		$this->assertNull( $matcher->match( array( 'email' => 'johndoe+shop@example.com' ), $settings ) );
	}

	public function test_domain_and_domain_suffix_email_rules_match(): void {
		$matcher = new Matcher();

		$this->assertSame(
			'email',
			$matcher->match(
				array( 'email' => 'buyer@sub.spam.example' ),
				$this->settings( array( 'blocked_emails' => '.spam.example' ) )
			)['type'] ?? null
		);
		$this->assertSame(
			'email',
			$matcher->match(
				array( 'email' => 'buyer@spam.example' ),
				$this->settings( array( 'blocked_emails' => '@spam.example' ) )
			)['type'] ?? null
		);
	}

	public function test_address_suffixes_accents_and_line_order_are_normalized(): void {
		$matcher = new Matcher();

		$match = $matcher->match(
			array( 'addresses' => array( '123 José Avenue Apartment 2' ) ),
			$this->settings( array( 'blocked_addresses' => '123 Jose Ave., Apt. 2' ) )
		);

		$this->assertSame( 'address', $match['type'] ?? null );
	}

	public function test_phone_country_prefix_and_ipv6_cidr_are_normalized(): void {
		$matcher = new Matcher();

		$this->assertSame(
			'phone',
			$matcher->match(
				array( 'phones' => array( '+1 (202) 555-0142' ) ),
				$this->settings( array( 'blocked_phones' => '202.555.0142' ) )
			)['type'] ?? null
		);
		$this->assertSame(
			'ip',
			$matcher->match(
				array( 'ip' => '2001:db8::1234' ),
				$this->settings( array( 'blocked_ips' => '2001:db8::/32' ) )
			)['type'] ?? null
		);
		$this->assertNull(
			$matcher->match(
				array( 'phones' => array( '555-0142' ) ),
				$this->settings( array( 'blocked_phones' => '202-555-0142' ) )
			)
		);
	}

	public function test_store_api_checkout_uses_request_values_and_swapped_address_lines(): void {
		$module   = new Module();
		$settings = new Settings(
			array( $module ),
			array(
				'modules'  => array( Module::ID => true ),
				'settings' => array(
					Module::ID => array(
						'blocked_addresses' => '742 Sample Street',
						'error_message'     => 'Please contact support.',
					),
				),
			),
			array()
		);
		$request  = new \WP_REST_Request(
			array(
				'billing_address'  => array( 'email' => 'buyer@example.com' ),
				'shipping_address' => array(
					'address_1' => 'Sample St.',
					'address_2' => '742',
				),
			)
		);

		$order = new \WC_Order();
		$module->boot( $settings );

		try {
			$module->validate_checkout( $order, $request );
			$this->fail( 'Expected checkout to be rejected.' );
		} catch ( RouteException $exception ) {
			$this->assertSame( 'woocommerce_rest_checkout_error', $exception->error_code );
			$this->assertSame( 'Please contact support.', $exception->getMessage() );
			$this->assertSame( 400, $exception->getCode() );
		}

		$this->assertCount( 1, $order->notes );
		$this->assertStringContainsString( '742 Sample Street', $order->notes[0] );
		$this->assertCount( 1, $GLOBALS['cwcomp_test_log_records'] );
		$this->assertSame( 'address', $GLOBALS['cwcomp_test_log_records'][0]['context']['match_type'] );
		$this->assertSame( 'casoware-commerce-components-blocklist', $GLOBALS['cwcomp_test_log_records'][0]['context']['source'] );
		$this->assertCount( 1, $GLOBALS['cwcomp_test_mails'] );
		$this->assertSame( array( 'owner@example.com' ), $GLOBALS['cwcomp_test_mails'][0]['to'] );
		$this->assertStringContainsString( 'Order/draft ID: 1', $GLOBALS['cwcomp_test_mails'][0]['message'] );
		$this->assertEqualsWithDelta( time() + 15 * MINUTE_IN_SECONDS, reset( $GLOBALS['wpdb']->rows ), 5 );

		try {
			$module->validate_checkout( $order, $request );
		} catch ( RouteException ) {
			// Expected: the second attempt is still blocked and logged.
		}

		$this->assertCount( 2, $order->notes );
		$this->assertCount( 2, $GLOBALS['cwcomp_test_log_records'] );
		$this->assertCount( 1, $GLOBALS['cwcomp_test_mails'] );
	}

	public function test_notifications_can_be_disabled_without_disabling_logs(): void {
		$module   = new Module();
		$settings = new Settings(
			array( $module ),
			array(
				'modules'  => array( Module::ID => true ),
				'settings' => array(
					Module::ID => array(
						'blocked_emails'     => '@spam.example',
						'send_notifications' => false,
					),
				),
			),
			array()
		);
		$request  = new \WP_REST_Request(
			array( 'billing_address' => array( 'email' => 'buyer@spam.example' ) )
		);

		$module->boot( $settings );

		try {
			$module->validate_checkout( new \WC_Order(), $request );
		} catch ( RouteException ) {
			// Expected.
		}

		$this->assertCount( 1, $GLOBALS['cwcomp_test_log_records'] );
		$this->assertSame( array(), $GLOBALS['cwcomp_test_mails'] );
	}

	public function test_a_failing_notification_changes_neither_the_rejection_nor_the_cooldown(): void {
		$module = new Module();
		$module->boot(
			new Settings(
				array( $module ),
				array(
					'modules'  => array( Module::ID => true ),
					'settings' => array( Module::ID => array( 'blocked_emails' => '@spam.example' ) ),
				),
				array()
			)
		);

		$request = new \WP_REST_Request( array( 'billing_address' => array( 'email' => 'buyer@spam.example' ) ) );
		$broken  = new class() extends \WC_Order {
			public function get_edit_order_url(): string {
				throw new \TypeError( 'Broken by another plugin.' );
			}
		};
		$reject  = function ( \WC_Order $order ) use ( $module, $request ): void {
			try {
				$module->validate_checkout( $order, $request );
				$this->fail( 'Expected checkout to be rejected.' );
			} catch ( RouteException $exception ) {
				$this->assertSame( Module::DEFAULT_ERROR_MESSAGE, $exception->getMessage() );
			}
		};

		// Preparing the email fails.
		$reject( $broken );
		$this->assertSame( array(), $GLOBALS['cwcomp_test_mails'] );

		// Sending it fails, first with a result and then with an error.
		$GLOBALS['cwcomp_test_mail_result'] = false;
		$reject( new \WC_Order() );
		$GLOBALS['cwcomp_test_mail_result'] = static fn (): bool => throw new \TypeError( 'Broken by another plugin.' );
		$reject( new \WC_Order() );
		$this->assertCount( 2, $GLOBALS['cwcomp_test_mails'] );

		// The next attempt is reported. Another one that arrives while its email is being sent is not.
		$GLOBALS['cwcomp_test_mail_result'] = static function () use ( $reject ): bool {
			$GLOBALS['cwcomp_test_mail_result'] = true;
			$reject( new \WC_Order() );
			return true;
		};
		$reject( new \WC_Order() );
		$this->assertCount( 3, $GLOBALS['cwcomp_test_mails'] );

		// Neither is a later one, until the cooldown ends.
		$reject( new \WC_Order() );
		$this->assertCount( 3, $GLOBALS['cwcomp_test_mails'] );
		$GLOBALS['wpdb']->rows = array_fill_keys( array_keys( $GLOBALS['wpdb']->rows ), time() - 1 );
		$reject( new \WC_Order() );
		$this->assertCount( 4, $GLOBALS['cwcomp_test_mails'] );
	}

	public function test_draft_updates_are_not_checked_or_recorded(): void {
		$module   = new Module();
		$settings = new Settings(
			array( $module ),
			array(
				'modules'  => array( Module::ID => true ),
				'settings' => array( Module::ID => array( 'blocked_emails' => '@spam.example' ) ),
			),
			array()
		);
		$order    = new \WC_Order();

		$module->boot( $settings );
		$module->validate_checkout(
			$order,
			new \WP_REST_Request( array( 'billing_address' => array( 'email' => 'buyer@spam.example' ) ), 'PATCH' )
		);

		$this->assertSame( array(), $order->notes );
		$this->assertSame( array(), $GLOBALS['cwcomp_test_log_records'] );
	}

	public function test_ipv6_rules_match_any_spelling_and_invalid_rules_are_ignored(): void {
		$matcher = new Matcher();

		$this->assertSame(
			'2001:DB8:0:0::1',
			$matcher->match(
				array( 'ip' => '2001:db8::1' ),
				$this->settings( array( 'blocked_ips' => "junk\njunk/24\n2001:DB8:0:0::1" ) )
			)['rule'] ?? null
		);
	}

	public function test_store_api_checkout_falls_back_to_billing_when_shipping_has_no_street(): void {
		$module   = new Module();
		$settings = new Settings(
			array( $module ),
			array(
				'modules'  => array( Module::ID => true ),
				'settings' => array(
					Module::ID => array( 'blocked_addresses' => '12 Main Street' ),
				),
			),
			array()
		);
		$request  = new \WP_REST_Request(
			array(
				'billing_address'  => array( 'address_1' => '12 Main St.' ),
				'shipping_address' => array( 'country' => 'US' ),
			)
		);

		$module->boot( $settings );

		$this->expectException( RouteException::class );
		$module->validate_checkout( new \WC_Order(), $request );
	}

	/**
	 * @dataProvider shipping_phone_checkouts
	 * @param array<string, string> $shipping_request
	 * @param array<string, string> $shipping_order
	 */
	public function test_phone_rules_match_the_shipping_phone( array $shipping_request, array $shipping_order, bool $blocked ): void {
		$module                  = new Module();
		$settings                = new Settings(
			array( $module ),
			array(
				'modules'  => array( Module::ID => true ),
				'settings' => array( Module::ID => array( 'blocked_phones' => '+1 (202) 555-0177' ) ),
			),
			array()
		);
		$order                   = new \WC_Order();
		$order->shipping_address = $shipping_order;
		$caught                  = false;

		$module->boot( $settings );

		try {
			$module->validate_checkout(
				$order,
				new \WP_REST_Request(
					array(
						'billing_address'  => array( 'phone' => '202-555-0100' ),
						'shipping_address' => $shipping_request,
					)
				)
			);
		} catch ( RouteException ) {
			$caught = true;
		}

		$this->assertSame( $blocked, $caught );

		if ( $blocked ) {
			$this->assertSame( 'phone', $GLOBALS['cwcomp_test_log_records'][0]['context']['match_type'] );
			$this->assertSame( '202.555.0177', $GLOBALS['cwcomp_test_log_records'][0]['context']['attempted_value'] );
		}
	}

	/**
	 * @return array<string, array{array<string, string>, array<string, string>, bool}>
	 */
	public static function shipping_phone_checkouts(): array {
		return array(
			'blocked in the request'         => array(
				array(
					'address_1' => '1 Test Street',
					'phone'     => '202.555.0177',
				),
				array(),
				true,
			),
			'blocked, sent without a street' => array( array( 'phone' => '202.555.0177' ), array(), true ),
			'blocked on the order only'      => array( array(), array( 'phone' => '202.555.0177' ), true ),
			'another number'                 => array(
				array(
					'address_1' => '1 Test Street',
					'phone'     => '202.555.0178',
				),
				array(),
				false,
			),
		);
	}

	public function test_the_shipping_name_is_matched_without_a_shipping_street(): void {
		$module = new Module();
		$module->boot(
			new Settings(
				array( $module ),
				array(
					'modules'  => array( Module::ID => true ),
					'settings' => array( Module::ID => array( 'blocked_names' => 'Robin Blocked' ) ),
				),
				array()
			)
		);

		$this->expectException( RouteException::class );
		$module->validate_checkout(
			new \WC_Order(),
			new \WP_REST_Request(
				array(
					'billing_address'  => array(
						'first_name' => 'Alex',
						'last_name'  => 'Example',
						'address_1'  => '1 Test Street',
					),
					'shipping_address' => array(
						'first_name' => 'Robin',
						'last_name'  => 'Blocked',
					),
				)
			)
		);
	}

	public function test_normalizer_uses_word_boundaries_for_address_fragments(): void {
		$matcher = new Matcher( new Normalizer() );

		$this->assertNull(
			$matcher->match(
				array( 'addresses' => array( '312 Main Street' ) ),
				$this->settings( array( 'blocked_addresses' => '12 Main Street' ) )
			)
		);
	}

	/**
	 * @param array<string, mixed> $overrides
	 * @return array<string, mixed>
	 */
	private function settings( array $overrides ): array {
		return array_merge(
			array(
				'blocked_emails'      => '',
				'email_alias_domains' => Module::DEFAULT_EMAIL_ALIAS_DOMAINS,
				'blocked_addresses'   => '',
				'blocked_phones'      => '',
				'blocked_names'       => '',
				'blocked_ips'         => '',
			),
			$overrides
		);
	}
}
