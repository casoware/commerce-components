<?php

declare( strict_types=1 );

namespace Automattic\WooCommerce\Blocks\Domain\Services;

final class CheckoutFields {
	public function is_field( string $key ): bool {
		return in_array( $key, array_column( $GLOBALS['cwcomp_test_registered_fields'], 'id' ), true );
	}

	/**
	 * @return array<string, array<string, string>>
	 */
	public function get_core_fields(): array {
		return array(
			'first_name' => array( 'label' => 'First name' ),
			'last_name'  => array( 'label' => 'Last name' ),
			'company'    => array( 'label' => 'Company' ),
			'address_1'  => array( 'label' => 'Address' ),
			'address_2'  => array( 'label' => 'Apartment, suite, etc.' ),
			'city'       => array( 'label' => 'City' ),
			'state'      => array( 'label' => 'State/County' ),
			'postcode'   => array( 'label' => 'Postal code' ),
		);
	}

	/**
	 * @return array<string, string>
	 */
	public function get_all_fields_from_object( \WC_Order $order, string $group, bool $all ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		return array( 'casoware-commerce-components/recipient-tax-id' => 'XAXX010101000' );
	}
}
