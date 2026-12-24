<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Modules\ShippingAddressCharacters;

use Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields;
use Automattic\WooCommerce\Blocks\Package;
use Automattic\WooCommerce\StoreApi\Utilities\LocalPickupUtils;
use Casoware\CommerceComponents\Contracts\ModuleInterface;
use Casoware\CommerceComponents\Settings\Settings;

final class Module implements ModuleInterface {
	public const ID = 'shipping_address_characters';

	public const ERROR_CODE = 'cwcomp_shipping_address_characters';

	public const DEFAULT_ERROR_MESSAGE = 'Please enter your shipping address using English letters and numbers only. Our shipping labels cannot print other characters.';

	/**
	 * Fields printed on a shipping label, in checkout order.
	 */
	private const FIELDS = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode' );

	private ?Settings $settings = null;

	private CharacterMatcher $matcher;

	public function __construct( ?CharacterMatcher $matcher = null ) {
		$this->matcher = $matcher ?? new CharacterMatcher();
	}

	public function id(): string {
		return self::ID;
	}

	public function name(): string {
		return __( 'Shipping Address Characters', 'casoware-commerce-components' );
	}

	public function description(): string {
		return __( 'Rejects checkouts whose shipping address contains characters that carrier labels cannot print, and asks the shopper to retype it.', 'casoware-commerce-components' );
	}

	public function default_enabled(): bool {
		return false;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public function settings_fields(): array {
		return array(
			'allow_accented_latin' => array(
				'label'       => static fn (): string => __( 'Also allow accented Latin letters', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Accepts letters such as é, ñ, ü, ø and ł. Other scripts are still rejected. Turn this on only if your label software prints them.', 'casoware-commerce-components' ),
				'type'        => 'checkbox',
				'default'     => false,
			),
			'allow_curly_quotes'   => array(
				'label'       => static fn (): string => __( 'Also allow curly apostrophes and quotes (’ ‘ “ ”)', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Phones type them automatically, for example in O’Neil. The address is saved as typed. Turn this off if your label software cannot print them.', 'casoware-commerce-components' ),
				'type'        => 'checkbox',
				'default'     => true,
			),
			'error_message'        => array(
				'label'       => static fn (): string => __( 'Checkout message', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Shown to the shopper, followed by the names of the fields to correct.', 'casoware-commerce-components' ),
				'type'        => 'text',
				'wide'        => true,
				'default'     => self::DEFAULT_ERROR_MESSAGE,
			),
		);
	}

	public function boot( Settings $settings ): void {
		$this->settings = $settings;
		add_action( 'woocommerce_blocks_validate_location_address_fields', array( $this, 'validate_address' ), 10, 3 );
	}

	/**
	 * WooCommerce calls this for the billing and the shipping address, first with the checkout
	 * request before an order exists, then with the order before payment.
	 */
	public function validate_address( \WP_Error $errors, mixed $fields, mixed $group ): void {
		if ( null === $this->settings || 'shipping' !== $group || ! is_array( $fields ) || $this->is_local_pickup() ) {
			return;
		}

		$settings = $this->settings->module_settings( self::ID );
		$invalid  = $this->invalid_fields( $fields, (bool) $settings['allow_accented_latin'], (bool) $settings['allow_curly_quotes'] );

		if ( array() === $invalid ) {
			return;
		}

		$errors->add(
			self::ERROR_CODE,
			sprintf(
				/* translators: 1: configured message, 2: comma-separated field names. */
				__( '%1$s Please check: %2$s.', 'casoware-commerce-components' ),
				$this->error_message( (string) $settings['error_message'] ),
				implode( ', ', $this->field_labels( $invalid, $this->country( $fields ) ) )
			)
		);
	}

	/**
	 * The default is stored in English and translated when shown.
	 */
	private function error_message( string $message ): string {
		return self::DEFAULT_ERROR_MESSAGE === $message
			? __( 'Please enter your shipping address using English letters and numbers only. Our shipping labels cannot print other characters.', 'casoware-commerce-components' )
			: $message;
	}

	/**
	 * @param array<string, mixed> $fields
	 * @return array<int, string>
	 */
	public function invalid_fields( array $fields, bool $allow_accented, bool $allow_curly_quotes ): array {
		$invalid = array();

		foreach ( self::FIELDS as $key ) {
			$value = $fields[ $key ] ?? '';

			// A state picked from WooCommerce's list is stored as a code, so there is nothing to retype.
			if ( ! is_string( $value ) || ( 'state' === $key && $this->has_state_list( $this->country( $fields ) ) ) ) {
				continue;
			}

			if ( ! $this->matcher->is_printable( $value, $allow_accented, $allow_curly_quotes ) ) {
				$invalid[] = $key;
			}
		}

		return $invalid;
	}

	/**
	 * Labels as the Checkout Block shows them: WooCommerce's defaults with the country's overrides.
	 *
	 * @param array<int, string> $keys
	 * @return array<int, string>
	 */
	private function field_labels( array $keys, string $country ): array {
		$fields = Package::container()->get( CheckoutFields::class )->get_core_fields();
		$locale = WC()->countries->get_country_locale()[ $country ] ?? array();

		return array_map(
			static fn ( string $key ): string => (string) ( $locale[ $key ]['label'] ?? $fields[ $key ]['label'] ?? $key ),
			$keys
		);
	}

	/**
	 * @param array<string, mixed> $fields
	 */
	private function country( array $fields ): string {
		return is_string( $fields['country'] ?? null ) ? strtoupper( $fields['country'] ) : '';
	}

	private function has_state_list( string $country ): bool {
		return '' !== $country && ! empty( WC()->countries->get_states( $country ) );
	}

	/**
	 * A collected order gets no label, and the Checkout Block does not show its shipping address.
	 */
	private function is_local_pickup(): bool {
		$methods = wc_get_chosen_shipping_method_ids();

		return array() !== $methods && array() === array_diff( $methods, LocalPickupUtils::get_local_pickup_method_ids() );
	}
}
