<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Settings;

use Casoware\CommerceComponents\Contracts\ModuleInterface;

final class Settings {
	public const OPTION_GROUP = 'cwcomp_settings_group';

	public const OPTION_NAME = 'cwcomp_settings';

	public const SCHEMA_VERSION = 1;

	/**
	 * @var array<string, ModuleInterface>
	 */
	private array $modules = array();

	private ?array $stored = null;

	private bool $has_stored_value = false;

	/**
	 * @var array<int, string>|null
	 */
	private ?array $known_country_codes = null;

	private ?array $cached = null;

	/**
	 * @param array<int, ModuleInterface> $modules
	 * @param array<string, mixed>|null $stored
	 * @param array<int, string>|null    $known_country_codes
	 */
	public function __construct(
		array $modules,
		?array $stored = null,
		?array $known_country_codes = null
	) {
		foreach ( $modules as $module ) {
			$this->modules[ $module->id() ] = $module;
		}

		if ( null !== $stored ) {
			$this->stored           = $stored;
			$this->has_stored_value = true;
		}

		$this->known_country_codes = $known_country_codes;
	}

	public function register(): void {
		add_action( 'admin_init', array( $this, 'register_wp_setting' ) );
		add_filter( 'option_page_capability_' . self::OPTION_GROUP, array( $this, 'required_capability' ) );
	}

	public function required_capability(): string {
		return defined( 'WC_VERSION' ) ? 'manage_woocommerce' : 'manage_options';
	}

	public function register_wp_setting(): void {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => $this->defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function defaults(): array {
		$defaults = array(
			'version'  => self::SCHEMA_VERSION,
			'modules'  => array(),
			'settings' => array(),
		);

		foreach ( $this->modules as $module ) {
			$module_id                          = $module->id();
			$defaults['modules'][ $module_id ]  = $module->default_enabled();
			$defaults['settings'][ $module_id ] = array();

			foreach ( $module->settings_fields() as $key => $field ) {
				if ( is_array( $field ) && array_key_exists( 'default', $field ) ) {
					$defaults['settings'][ $module_id ][ $key ] = $field['default'];
				}
			}
		}

		return $defaults;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function all(): array {
		if ( null !== $this->cached ) {
			return $this->cached;
		}

		$stored = $this->stored;

		if ( ! $this->has_stored_value ) {
			$stored = function_exists( 'get_option' ) ? get_option( self::OPTION_NAME, array() ) : array();
		}

		$this->cached = $this->normalize( is_array( $stored ) ? $stored : array(), false );

		return $this->cached;
	}

	public function module_enabled( string $module_id ): bool {
		$module = $this->modules[ $module_id ] ?? null;

		if ( ! $module instanceof ModuleInterface ) {
			return false;
		}

		$all = $this->all();

		return (bool) ( $all['modules'][ $module_id ] ?? $module->default_enabled() );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function module_settings( string $module_id ): array {
		$module = $this->modules[ $module_id ] ?? null;

		if ( ! $module instanceof ModuleInterface ) {
			return array();
		}

		$all = $this->all();

		return $all['settings'][ $module_id ] ?? array();
	}

	/**
	 * Sanitize a value submitted by the Settings API. A tab of the settings page submits one module, so
	 * everything missing from the input keeps its stored value.
	 *
	 * @param mixed $input
	 * @return array<string, mixed>
	 */
	public function sanitize( mixed $input ): array {
		$input  = is_array( $input ) ? $input : array();
		$merged = $this->all();

		foreach ( array_keys( $this->modules ) as $module_id ) {
			if ( isset( $input['modules'][ $module_id ] ) ) {
				$merged['modules'][ $module_id ] = $input['modules'][ $module_id ];
			}

			if ( isset( $input['settings'][ $module_id ] ) && is_array( $input['settings'][ $module_id ] ) ) {
				$merged['settings'][ $module_id ] = array_merge( $merged['settings'][ $module_id ], $this->lists_from_states( $module_id, $input['settings'][ $module_id ] ) );
			}
		}

		return $this->normalize( $merged, true );
	}

	/**
	 * A country list with `states` is submitted as one state per country. Each state is the key of the
	 * setting that stores the countries in that state.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	private function lists_from_states( string $module_id, array $input ): array {
		foreach ( $this->modules[ $module_id ]->settings_fields() as $key => $field ) {
			$submitted = $input[ $key ] ?? null;

			if ( ! isset( $field['states'] ) || ( '' !== $submitted && ( ! is_array( $submitted ) || array_is_list( $submitted ) ) ) ) {
				continue;
			}

			foreach ( array_keys( $field['states'] ) as $list ) {
				$input[ $list ] = is_array( $submitted ) ? array_map( 'strval', array_keys( $submitted, $list, true ) ) : array();
			}
		}

		return $input;
	}

	public function initialize_option(): void {
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'add_option' ) ) {
			return;
		}

		if ( false === get_option( self::OPTION_NAME, false ) ) {
			add_option( self::OPTION_NAME, $this->defaults() );
		}
	}

	/**
	 * @return array<string, string>
	 */
	public function available_countries(): array {
		if ( function_exists( 'WC' ) ) {
			$woocommerce = WC();

			if (
				is_object( $woocommerce )
				&& isset( $woocommerce->countries )
				&& is_object( $woocommerce->countries )
				&& method_exists( $woocommerce->countries, 'get_countries' )
			) {
				$countries = $woocommerce->countries->get_countries();

				if ( is_array( $countries ) ) {
					return $countries;
				}
			}
		}

		if ( class_exists( 'WC_Countries' ) ) {
			$countries = ( new \WC_Countries() )->get_countries();

			if ( is_array( $countries ) ) {
				return $countries;
			}
		}

		return array();
	}

	/**
	 * Stored settings are read before `init`, when WooCommerce's translated country list must not be
	 * loaded yet, so country codes are compared with that list only when saving.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	private function normalize( array $input, bool $saving ): array {
		$defaults     = $this->defaults();
		$raw_modules  = isset( $input['modules'] ) && is_array( $input['modules'] ) ? $input['modules'] : array();
		$raw_settings = isset( $input['settings'] ) && is_array( $input['settings'] ) ? $input['settings'] : array();
		$normalized   = array(
			'version'  => self::SCHEMA_VERSION,
			'modules'  => array(),
			'settings' => array(),
		);

		foreach ( $this->modules as $module ) {
			$module_id                            = $module->id();
			$default_enabled                      = (bool) ( $defaults['modules'][ $module_id ] ?? false );
			$normalized['modules'][ $module_id ]  = array_key_exists( $module_id, $raw_modules )
				? $this->sanitize_boolean( $raw_modules[ $module_id ], $default_enabled )
				: $default_enabled;
			$normalized['settings'][ $module_id ] = array();
			$module_input                         = isset( $raw_settings[ $module_id ] ) && is_array( $raw_settings[ $module_id ] )
				? $raw_settings[ $module_id ]
				: array();

			foreach ( $module->settings_fields() as $key => $field ) {
				if ( ! is_array( $field ) || ! array_key_exists( 'default', $field ) ) {
					continue;
				}

				$default = $field['default'];
				$value   = array_key_exists( $key, $module_input ) ? $module_input[ $key ] : $default;

				$normalized['settings'][ $module_id ][ $key ] = $this->sanitize_field_value(
					$module_id,
					(string) $key,
					$field,
					$value,
					$default,
					$saving
				);

				// Codes already selected in the excluded field, which must be defined first, are dropped here.
				if ( isset( $field['exclude'] ) ) {
					$normalized['settings'][ $module_id ][ $key ] = array_values(
						array_diff(
							$normalized['settings'][ $module_id ][ $key ],
							$normalized['settings'][ $module_id ][ $field['exclude'] ]
						)
					);
				}
			}
		}

		return $normalized;
	}

	/**
	 * @param string               $module_id
	 * @param string               $key
	 * @param array<string, mixed> $field
	 * @param mixed                $value
	 * @param mixed                $default
	 * @return mixed
	 */
	private function sanitize_field_value( string $module_id, string $key, array $field, mixed $value, mixed $default, bool $saving ): mixed {
		$type = (string) ( $field['type'] ?? 'text' );

		switch ( $type ) {
			case 'checkbox':
				return $this->sanitize_boolean( $value, (bool) $default );

			case 'number':
				return $this->sanitize_number( $value, (int) $default, $field );

			case 'country_list':
				$countries = $this->normalize_country_codes( is_array( $value ) ? $value : array() );

				return $saving
					? $this->limit_to_known_countries( $countries, is_array( $default ) ? $default : array(), $module_id, $key )
					: $countries;

			case 'recipients':
				return ( new Recipients() )->normalize( $value, $saving );

			case 'textarea':
				return $this->sanitize_textarea( $value );

			case 'text':
			default:
				$sanitized = $this->sanitize_text( $value );

				return '' === $sanitized ? $this->sanitize_text( $default ) : $sanitized;
		}
	}

	private function sanitize_boolean( mixed $value, bool $default ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_int( $value ) || is_float( $value ) ) {
			return 1 === (int) $value;
		}

		if ( is_string( $value ) ) {
			$value = strtolower( trim( $value ) );

			if ( in_array( $value, array( '1', 'true', 'yes', 'on' ), true ) ) {
				return true;
			}

			if ( in_array( $value, array( '', '0', 'false', 'no', 'off' ), true ) ) {
				return false;
			}
		}

		return $default;
	}

	/**
	 * @param array<string, mixed> $field
	 */
	private function sanitize_number( mixed $value, int $default, array $field ): int {
		$minimum = isset( $field['min'] ) && is_numeric( $field['min'] ) ? (int) $field['min'] : 1;
		$maximum = isset( $field['max'] ) && is_numeric( $field['max'] ) ? (int) $field['max'] : 255;

		if ( $maximum < $minimum ) {
			$maximum = $minimum;
		}

		$default = min( $maximum, max( $minimum, $default ) );

		if ( ! is_int( $value ) && ! is_float( $value ) && ! is_string( $value ) ) {
			return $default;
		}

		$value = trim( (string) $value );

		if ( '' === $value || ! is_numeric( $value ) ) {
			return $default;
		}

		$value = (int) $value;

		if ( $value < $minimum ) {
			return $default;
		}

		return min( $maximum, $value );
	}

	private function sanitize_text( mixed $value ): string {
		return sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
	}

	private function sanitize_textarea( mixed $value ): string {
		return sanitize_textarea_field( is_scalar( $value ) ? (string) $value : '' );
	}

	/**
	 * Without WooCommerce's country list, only default and previously stored codes are accepted.
	 *
	 * @param array<int, string> $countries
	 * @param array<int, string> $fallback
	 * @return array<int, string>
	 */
	private function limit_to_known_countries( array $countries, array $fallback, string $module_id, string $key ): array {
		$known = $this->country_codes();

		if ( empty( $known ) ) {
			$previous           = $this->has_stored_value
				? $this->stored
				: ( function_exists( 'get_option' ) ? get_option( self::OPTION_NAME, array() ) : array() );
			$previous_countries = is_array( $previous ) && isset( $previous['settings'][ $module_id ][ $key ] )
				? $previous['settings'][ $module_id ][ $key ]
				: array();
			$known              = $this->normalize_country_codes(
				array_merge( $fallback, is_array( $previous_countries ) ? $previous_countries : array() )
			);
		}

		return array_values( array_intersect( $countries, $known ) );
	}

	/**
	 * @return array<int, string>
	 */
	private function country_codes(): array {
		if ( null !== $this->known_country_codes ) {
			return $this->normalize_country_codes( $this->known_country_codes );
		}

		return $this->normalize_country_codes( array_keys( $this->available_countries() ) );
	}

	/**
	 * @param array<int, mixed> $countries
	 * @return array<int, string>
	 */
	private function normalize_country_codes( array $countries ): array {
		$result = array();

		foreach ( $countries as $country ) {
			if ( ! is_scalar( $country ) ) {
				continue;
			}

			$country = strtoupper( trim( (string) $country ) );

			if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
				$result[] = $country;
			}
		}

		return array_values( array_unique( $result ) );
	}
}
