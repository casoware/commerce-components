<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Modules\RecipientTaxId;

use Casoware\CommerceComponents\Contracts\ModuleInterface;
use Casoware\CommerceComponents\Settings\Settings;
use Automattic\WooCommerce\StoreApi\Utilities\LocalPickupUtils;

final class Module implements ModuleInterface {
	public const ID = 'recipient_tax_id';

	public const FIELD_ID = 'casoware-commerce-components/recipient-tax-id';

	public const DEFAULT_LABEL = 'Recipient Customs / Tax ID (RFC, CPF, PCCC, etc.)';

	public const DEFAULT_MAX_LENGTH = 64;

	/**
	 * Customs or carriers hold or return ordinary consumer parcels without the identifier.
	 *
	 * @var array<int, string>
	 */
	public const DEFAULT_REQUIRED_COUNTRIES = array( 'AR', 'BR', 'CL', 'EC', 'ID', 'IL', 'KR', 'MX', 'OM', 'PY', 'SA', 'UY', 'VN' );

	/**
	 * The identifier is needed only for some parcels or collected later, or the evidence is mixed.
	 *
	 * @var array<int, string>
	 */
	public const DEFAULT_OPTIONAL_COUNTRIES = array( 'AE', 'AW', 'BH', 'BW', 'CN', 'DO', 'ES', 'IN', 'IQ', 'IT', 'JO', 'KW', 'KZ', 'NA', 'NO', 'PA', 'PE', 'PH', 'PK', 'QA', 'RU', 'TH', 'TR', 'TW', 'ZA' );

	private const ORDER_CONFIRMATION_BLOCK = 'woocommerce/order-confirmation-additional-fields';

	private ?Settings $settings = null;

	/**
	 * Whether WooCommerce is printing order fields for the customer at this moment.
	 */
	private bool $customer_output = false;

	public function id(): string {
		return self::ID;
	}

	public function name(): string {
		return __( 'Recipient Customs Tax ID', 'casoware-commerce-components' );
	}

	public function description(): string {
		return __( 'Collects one customs or tax identifier at checkout: required for some shipping destinations, optional for others, hidden for the rest and for orders that are not shipped.', 'casoware-commerce-components' );
	}

	public function default_enabled(): bool {
		return true;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public function settings_fields(): array {
		return array(
			'required_countries' => array(
				'label'       => static fn (): string => __( 'Required destinations', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'The field is shown and must be filled in for these shipping destinations.', 'casoware-commerce-components' ),
				'type'        => 'country_multi_select',
				'default'     => self::DEFAULT_REQUIRED_COUNTRIES,
			),
			'optional_countries' => array(
				'label'       => static fn (): string => __( 'Optional destinations', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'The field is shown but may be left empty. A country on both lists is required.', 'casoware-commerce-components' ),
				'type'        => 'country_multi_select',
				'exclude'     => 'required_countries',
				'default'     => self::DEFAULT_OPTIONAL_COUNTRIES,
			),
			'label'              => array(
				'label'       => static fn (): string => __( 'Field label', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Displayed to customers in the Checkout Order Information block.', 'casoware-commerce-components' ),
				'type'        => 'text',
				'default'     => self::DEFAULT_LABEL,
			),
			'max_length'         => array(
				'label'       => static fn (): string => __( 'Maximum length', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Maximum number of characters accepted for the identifier.', 'casoware-commerce-components' ),
				'type'        => 'number',
				'min'         => 1,
				'max'         => 255,
				'default'     => self::DEFAULT_MAX_LENGTH,
			),
			'show_full_value'    => array(
				'label'       => static fn (): string => __( 'Show the full tax ID to the customer', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'When off, order pages and emails for the customer show only the last characters. The order screen and emails to the store always show the full value.', 'casoware-commerce-components' ),
				'type'        => 'checkbox',
				'default'     => false,
			),
		);
	}

	public function boot( Settings $settings ): void {
		$this->settings = $settings;

		// The rules list the pickup methods, and plugins may add shipping methods until init has finished.
		add_action( 'wp_loaded', array( $this, 'register_checkout_field' ) );

		if ( empty( $settings->module_settings( self::ID )['show_full_value'] ) ) {
			$this->register_customer_mask();
		}
	}

	/**
	 * WooCommerce has no filter for the displayed value of an additional field. The value is therefore
	 * masked where WooCommerce reads it from the order, but only while one of the three places that show
	 * it to the customer is being printed. Every other reader, such as the order screen, emails to the
	 * store, the REST API and shipping software, gets the stored value.
	 */
	private function register_customer_mask(): void {
		add_filter( 'woocommerce_order_get__wc_other/' . self::FIELD_ID, array( $this, 'mask_for_customer' ) );

		// Order emails.
		add_action( 'woocommerce_email_customer_details', array( $this, 'start_email_output' ), PHP_INT_MIN, 2 );
		add_action( 'woocommerce_email_customer_details', array( $this, 'end_customer_output' ), PHP_INT_MAX, 0 );

		// Order details on My Account and on the order received page without blocks.
		add_action( 'woocommerce_order_details_after_customer_details', array( $this, 'start_customer_output' ), PHP_INT_MIN, 0 );
		add_action( 'woocommerce_order_details_after_customer_details', array( $this, 'end_customer_output' ), PHP_INT_MAX, 0 );

		// Order Confirmation block.
		add_filter( 'pre_render_block', array( $this, 'start_block_output' ), PHP_INT_MAX, 2 );
		add_filter( 'render_block_' . self::ORDER_CONFIRMATION_BLOCK, array( $this, 'end_block_output' ), PHP_INT_MIN );
	}

	public function start_customer_output(): void {
		$this->customer_output = true;
	}

	public function end_customer_output(): void {
		$this->customer_output = false;
	}

	public function start_email_output( mixed $order, mixed $sent_to_admin = false ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
		$this->customer_output = ! $sent_to_admin;
	}

	/**
	 * @param mixed $content Null unless another plugin already supplied the block's content.
	 * @param mixed $block   Parsed block.
	 */
	public function start_block_output( mixed $content, mixed $block ): mixed {
		if ( null === $content && is_array( $block ) && self::ORDER_CONFIRMATION_BLOCK === ( $block['blockName'] ?? '' ) ) {
			$this->customer_output = true;
		}

		return $content;
	}

	public function end_block_output( mixed $content ): mixed {
		$this->customer_output = false;

		return $content;
	}

	/**
	 * Keep the last characters, at most four and never more than half of the value.
	 */
	public function mask_for_customer( mixed $value ): mixed {
		if ( ! $this->customer_output || ! is_scalar( $value ) || '' === (string) $value ) {
			return $value;
		}

		$value  = (string) $value;
		$length = mb_strlen( $value, 'UTF-8' );

		return '****' . mb_substr( $value, $length - min( 4, intdiv( $length, 2 ) ), null, 'UTF-8' );
	}

	/**
	 * Keep historical order values visible even when collection is disabled.
	 */
	public function register_order_admin_display( Settings $settings ): void {
		$this->settings = $settings;
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'display_order_value' ), 20 );
	}

	public function register_checkout_field(): void {
		if ( null === $this->settings || ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}

		$module_settings = $this->settings->module_settings( self::ID );

		// Without destinations the field would never be shown.
		if ( empty( $module_settings['required_countries'] ) && empty( $module_settings['optional_countries'] ) ) {
			return;
		}

		woocommerce_register_additional_checkout_field( $this->registration_args( $this->settings ) );
	}

	/**
	 * Build the native WooCommerce registration configuration.
	 *
	 * @return array<string, mixed>
	 */
	public function registration_args( Settings $settings ): array {
		$module_settings = $settings->module_settings( self::ID );
		$required        = $module_settings['required_countries'];
		$optional        = $module_settings['optional_countries'];
		$label           = $this->setting_label( $module_settings );
		$max_length      = $this->setting_max_length( $module_settings );

		return array(
			'id'                => self::FIELD_ID,
			'label'             => $label,
			'location'          => 'order',
			'type'              => 'text',
			// JSON Schema does not allow an empty list of values.
			'required'          => array() === $required ? false : self::required_schema( $required ),
			'hidden'            => self::hidden_schema( array_merge( $required, $optional ) ),
			'attributes'        => array(
				'autocomplete' => 'off',
				'maxLength'    => $max_length,
			),
			'validation'        => array(
				'type'      => 'string',
				'maxLength' => $max_length,
			),
			'sanitize_callback' => 'sanitize_text_field',
		);
	}

	/**
	 * Matches when the order is shipped to one of the given countries.
	 *
	 * A shipping country alone is not enough: WooCommerce keeps the saved country of a shopper who buys
	 * only virtual products or collects the order.
	 *
	 * @param array<int, string> $countries
	 * @return array<string, mixed>
	 */
	public static function required_schema( array $countries ): array {
		// A rate ID is the ID of its method, usually followed by a colon and an instance number.
		$pickup_rate = '^(' . implode( '|', LocalPickupUtils::get_local_pickup_method_ids() ) . ')(:|$)';

		return array(
			'cart'     => array(
				'properties' => array(
					'needs_shipping' => array( 'const' => true ),
					// The selected rate of each package. prefers_collection is no substitute: in the browser it
					// follows the pickup switch, not the rates, and it is true for a partly shipped order.
					'shipping_rates' => array(
						'type'     => 'array',
						'contains' => array(
							'not' => array( 'pattern' => $pickup_rate ),
						),
					),
				),
			),
			'customer' => array(
				'properties' => array(
					'shipping_address' => array(
						'properties' => array(
							'country' => array(
								'enum' => array_values( $countries ),
							),
						),
					),
				),
			),
		);
	}

	/**
	 * Matches whenever the order is not shipped to one of the given countries.
	 *
	 * WooCommerce 9.9 cannot evaluate a rule that covers the cart or the customer. There the field is
	 * hidden by country only, so it stays visible, but optional, when nothing is shipped.
	 *
	 * @param array<int, string> $countries
	 * @return array<string, mixed>
	 */
	public static function hidden_schema( array $countries ): array {
		if ( defined( 'WC_VERSION' ) && version_compare( (string) WC_VERSION, '10.0', '<' ) ) {
			return array(
				'customer' => array(
					'properties' => array(
						'shipping_address' => array(
							'properties' => array(
								'country' => array(
									'not' => array(
										'enum' => array_values( $countries ),
									),
								),
							),
						),
					),
				),
			);
		}

		return array(
			'type' => 'object',
			'not'  => array(
				'properties' => self::required_schema( $countries ),
			),
		);
	}

	public function display_order_value( \WC_Order $order ): void {
		if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Package' ) || ! class_exists( '\Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields' ) ) {
			return;
		}

		try {
			$checkout_fields = \Automattic\WooCommerce\Blocks\Package::container()->get(
				\Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields::class
			);

			// WooCommerce shows and edits the value itself while the field is registered.
			if ( $checkout_fields->is_field( self::FIELD_ID ) ) {
				return;
			}

			$fields = $checkout_fields->get_all_fields_from_object( $order, 'other', true );
		} catch ( \Throwable ) {
			return;
		}

		$value = is_array( $fields ) ? ( $fields[ self::FIELD_ID ] ?? '' ) : '';

		if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
			return;
		}

		$label = $this->setting_label( null === $this->settings ? array() : $this->settings->module_settings( self::ID ) );

		printf(
			'<p><strong>%s:</strong> %s</p>',
			esc_html( $label ),
			esc_html( (string) $value )
		);
	}

	/**
	 * The default is stored in English and translated when shown.
	 *
	 * @param array<string, mixed> $settings
	 */
	private function setting_label( array $settings ): string {
		$value = $settings['label'] ?? self::DEFAULT_LABEL;

		$label = is_scalar( $value ) && '' !== trim( (string) $value ) ? (string) $value : self::DEFAULT_LABEL;

		return self::DEFAULT_LABEL === $label ? __( 'Recipient Customs / Tax ID (RFC, CPF, PCCC, etc.)', 'casoware-commerce-components' ) : $label;
	}

	/**
	 * @param array<string, mixed> $settings
	 */
	private function setting_max_length( array $settings ): int {
		$value = $settings['max_length'] ?? self::DEFAULT_MAX_LENGTH;

		if ( ! is_int( $value ) && ! is_float( $value ) && ! is_string( $value ) ) {
			return self::DEFAULT_MAX_LENGTH;
		}

		return min( 255, max( 1, (int) $value ) );
	}
}
