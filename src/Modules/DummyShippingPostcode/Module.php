<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Modules\DummyShippingPostcode;

use Casoware\CommerceComponents\Contracts\ModuleInterface;
use Casoware\CommerceComponents\Settings\Settings;

final class Module implements ModuleInterface {
	public const ID = 'dummy_shipping_postcode';

	public const DEFAULT_POSTCODE = '00000';

	/**
	 * @var array<int, string>
	 */
	public const DEFAULT_COUNTRIES = array( 'AE', 'HK', 'QA', 'PA', 'JM' );

	private ?Settings $settings = null;

	public function id(): string {
		return self::ID;
	}

	public function name(): string {
		return __( 'Dummy Shipping Postcode', 'casoware-commerce-components' );
	}

	public function description(): string {
		return __( 'Substitutes a fallback postcode in shipping-rate packages for configured destinations.', 'casoware-commerce-components' );
	}

	public function default_enabled(): bool {
		return false;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public function settings_fields(): array {
		return array(
			'countries' => array(
				'label'       => static fn (): string => __( 'Destinations', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Shipping-rate packages for these countries use the fallback postcode.', 'casoware-commerce-components' ),
				'type'        => 'country_multi_select',
				'default'     => self::DEFAULT_COUNTRIES,
			),
			'postcode'  => array(
				'label'       => static fn (): string => __( 'Fallback postcode', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Passed to shipping methods for rate lookup; the customer and order addresses are not changed.', 'casoware-commerce-components' ),
				'type'        => 'text',
				'default'     => self::DEFAULT_POSTCODE,
			),
		);
	}

	public function boot( Settings $settings ): void {
		$this->settings = $settings;
		add_filter( 'woocommerce_cart_shipping_packages', array( $this, 'filter_shipping_packages' ) );
	}

	public function filter_shipping_packages( mixed $packages ): mixed {
		if ( null === $this->settings || ! is_array( $packages ) ) {
			return $packages;
		}

		$module_settings = $this->settings->module_settings( self::ID );
		$countries       = isset( $module_settings['countries'] ) && is_array( $module_settings['countries'] )
			? array_map( static fn ( mixed $country ): string => strtoupper( (string) $country ), $module_settings['countries'] )
			: self::DEFAULT_COUNTRIES;
		$postcode        = isset( $module_settings['postcode'] ) && is_scalar( $module_settings['postcode'] )
			? trim( (string) $module_settings['postcode'] )
			: self::DEFAULT_POSTCODE;

		if ( '' === $postcode ) {
			$postcode = self::DEFAULT_POSTCODE;
		}

		foreach ( $packages as $index => $package ) {
			if ( ! is_array( $package ) || ! isset( $package['destination'] ) || ! is_array( $package['destination'] ) ) {
				continue;
			}

			$country = strtoupper( (string) ( $package['destination']['country'] ?? '' ) );

			if ( in_array( $country, $countries, true ) ) {
				$packages[ $index ]['destination']['postcode'] = $postcode;
			}
		}

		return $packages;
	}
}
