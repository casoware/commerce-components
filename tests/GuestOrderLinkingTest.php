<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\ModuleRegistry;
use Casoware\CommerceComponents\Modules\GuestOrderLinking\Module;
use Casoware\CommerceComponents\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class GuestOrderLinkingTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['cwcomp_test_actions']             = array();
		$GLOBALS['cwcomp_test_users']               = array();
		$GLOBALS['cwcomp_test_user_meta']           = array();
		$GLOBALS['cwcomp_test_user_query_results']  = array();
		$GLOBALS['cwcomp_test_orders']              = array();
		$GLOBALS['cwcomp_test_order_query_args']    = array();
		$GLOBALS['cwcomp_test_order_query_results'] = array();
	}

	public function test_module_is_opt_in_and_registers_current_checkout_hooks_when_enabled(): void {
		$module   = new Module();
		$settings = new Settings(
			array( $module ),
			array( 'modules' => array( Module::ID => true ) ),
			array()
		);

		$module->boot( $settings );

		$this->assertFalse( $module->default_enabled() );
		$this->assertArrayHasKey( 'woocommerce_store_api_checkout_order_processed', $GLOBALS['cwcomp_test_actions'] );
		$this->assertArrayHasKey( 'woocommerce_checkout_order_processed', $GLOBALS['cwcomp_test_actions'] );
		$this->assertCount( 2, $GLOBALS['cwcomp_test_actions'] );
	}

	/**
	 * @dataProvider account_events
	 */
	public function test_account_events_link_no_earlier_guest_orders( string $hook, string $account_email, mixed ...$args ): void {
		$order = $this->guest_order( 101, 'victim@example.com' );
		$this->account( 42, $account_email );
		$GLOBALS['cwcomp_test_user_meta'][42]['billing_email'] = 'victim@example.com';
		$GLOBALS['cwcomp_test_user_query_results']             = array( 42 );
		$this->boot_module();

		$this->fire( $hook, ...$args );

		$this->assertSame( 0, $order->get_customer_id() );
		$this->assertSame( 0, $order->save_count );
		$this->assertSame( array(), $GLOBALS['cwcomp_test_order_query_args'] );
	}

	/**
	 * @return array<string, array<int, mixed>>
	 */
	public static function account_events(): array {
		return array(
			'account created'       => array( 'woocommerce_created_customer', 'victim@example.com', 42 ),
			'billing email added'   => array( 'added_user_meta', 'customer@example.com', 7, 42, 'billing_email', 'victim@example.com' ),
			'billing email updated' => array( 'updated_user_meta', 'customer@example.com', 7, 42, 'billing_email', 'victim@example.com' ),
			'primary email changed' => array( 'profile_update', 'victim@example.com', 42, new \WP_User( 42, 'customer@example.com' ) ),
		);
	}

	public function test_new_guest_order_links_to_one_unique_matching_account(): void {
		$module = new Module();
		$user   = new \WP_User( 42, 'buyer@example.com' );
		$GLOBALS['cwcomp_test_users']['email']['buyer@example.com'] = $user;
		$order                = new \WC_Order();
		$order->billing_email = 'Buyer@Example.com';

		$module->link_guest_order_to_existing_user( $order );

		$this->assertSame( 42, $order->get_customer_id() );
		$this->assertSame( 1, $order->save_count );
	}

	public function test_ambiguous_email_does_not_link_order(): void {
		$module = new Module();
		$GLOBALS['cwcomp_test_users']['email']['buyer@example.com'] = new \WP_User( 42, 'buyer@example.com' );
		$GLOBALS['cwcomp_test_user_query_results']                  = array( 99 );
		$order                = new \WC_Order();
		$order->billing_email = 'buyer@example.com';

		$module->link_guest_order_to_existing_user( $order );

		$this->assertSame( 0, $order->get_customer_id() );
		$this->assertSame( 0, $order->save_count );
	}

	public function test_disabled_module_registers_no_operational_hooks(): void {
		$module   = new Module();
		$registry = new ModuleRegistry();
		$registry->register( $module );
		$settings = new Settings(
			array( $module ),
			array( 'modules' => array( Module::ID => false ) ),
			array()
		);

		$registry->boot_enabled( $settings );

		$this->assertSame( array(), $GLOBALS['cwcomp_test_actions'] );
	}

	private function boot_module(): void {
		$module = new Module();
		$module->boot( new Settings( array( $module ), array(), array() ) );
	}

	/**
	 * Calls whatever the module registered on a hook, the way WordPress would.
	 */
	private function fire( string $hook, mixed ...$args ): void {
		foreach ( $GLOBALS['cwcomp_test_actions'][ $hook ] ?? array() as $action ) {
			call_user_func_array( $action['callback'], array_slice( $args, 0, $action['accepted_args'] ) );
		}
	}

	private function account( int $id, string $email ): void {
		$user = new \WP_User( $id, $email );
		$GLOBALS['cwcomp_test_users']['id'][ (string) $id ]            = $user;
		$GLOBALS['cwcomp_test_users']['email'][ strtolower( $email ) ] = $user;
	}

	private function guest_order( int $id, string $email ): \WC_Order {
		$order                                      = new \WC_Order();
		$order->id                                  = $id;
		$order->billing_email                       = $email;
		$GLOBALS['cwcomp_test_orders'][ $id ]       = $order;
		$GLOBALS['cwcomp_test_order_query_results'] = array( $id );

		return $order;
	}
}
