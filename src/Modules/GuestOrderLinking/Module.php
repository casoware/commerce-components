<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Modules\GuestOrderLinking;

use Casoware\CommerceComponents\Contracts\ModuleInterface;
use Casoware\CommerceComponents\Settings\Settings;

final class Module implements ModuleInterface {
	public const ID = 'guest_order_linking';

	public function id(): string {
		return self::ID;
	}

	public function name(): string {
		return __( 'Guest Order Linking', 'casoware-commerce-components' );
	}

	public function description(): string {
		return __( 'Links a new guest order at checkout to the single account matching the billing email.', 'casoware-commerce-components' );
	}

	public function default_enabled(): bool {
		return false;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public function settings_fields(): array {
		return array();
	}

	public function boot( Settings $settings ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'link_guest_order_to_existing_user' ), 10, 1 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'link_guest_order_to_existing_user' ), 10, 1 );
	}

	public function find_unique_customer_id_by_email( mixed $email ): int {
		$email = $this->normalize_email( $email );

		if ( '' === $email ) {
			return 0;
		}

		$user_ids     = array();
		$primary_user = get_user_by( 'email', $email );

		if ( $primary_user instanceof \WP_User ) {
			$user_ids[ (int) $primary_user->ID ] = true;
		}

		// The billing email exists only as user meta. The query is limited to two rows.
		$billing_query = new \WP_User_Query(
			array(
				'meta_key'     => 'billing_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'   => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'meta_compare' => '=',
				'fields'       => 'ID',
				'number'       => 2,
				'count_total'  => false,
			)
		);

		foreach ( $billing_query->get_results() as $user_id ) {
			$user_ids[ (int) $user_id ] = true;
		}

		if ( 1 !== count( $user_ids ) ) {
			return 0;
		}

		return (int) array_key_first( $user_ids );
	}

	public function link_guest_order_to_existing_user( mixed $order_or_id ): void {
		$order = is_numeric( $order_or_id ) ? wc_get_order( absint( $order_or_id ) ) : $order_or_id;

		if ( ! $order instanceof \WC_Order || 'shop_order' !== $order->get_type() || $order->get_customer_id() > 0 ) {
			return;
		}

		$customer_id = $this->find_unique_customer_id_by_email( $order->get_billing_email() );

		if ( 0 === $customer_id ) {
			return;
		}

		$order->set_customer_id( $customer_id );
		$order->save();
	}

	private function normalize_email( mixed $email ): string {
		return strtolower( sanitize_email( is_scalar( $email ) ? (string) $email : '' ) );
	}
}
