<?php

declare( strict_types=1 );

require_once dirname( __DIR__ ) . '/src/Autoloader.php';
require_once __DIR__ . '/Stubs/BlocksPackage.php';
require_once __DIR__ . '/Stubs/CheckoutFields.php';
require_once __DIR__ . '/Stubs/LocalPickupUtils.php';
require_once __DIR__ . '/Stubs/RouteException.php';

\Casoware\CommerceComponents\Autoloader::register();

if ( ! class_exists( 'WP_User' ) ) {
	class WP_User {
		public int $ID;

		public string $user_email;

		public function __construct( int $id, string $user_email = '' ) {
			$this->ID         = $id;
			$this->user_email = $user_email;
		}
	}
}

if ( ! class_exists( 'WP_User_Query' ) ) {
	class WP_User_Query {
		/**
		 * @param array<string, mixed> $args
		 */
		public function __construct( array $args ) {
			$GLOBALS['cwcomp_test_user_query_args'] = $args;
		}

		/**
		 * @return array<int, int>
		 */
		public function get_results(): array {
			return $GLOBALS['cwcomp_test_user_query_results'] ?? array();
		}
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		/**
		 * @var array<string, array<int, string>>
		 */
		public array $errors = array();

		public function add( string $code, string $message ): void {
			$this->errors[ $code ][] = $message;
		}

		public function get_error_message( string $code ): string {
			return $this->errors[ $code ][0] ?? '';
		}
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		/**
		 * @var array<string, mixed>
		 */
		private array $params;

		private string $method;

		/**
		 * @param array<string, mixed> $params
		 */
		public function __construct( array $params = array(), string $method = 'POST' ) {
			$this->params = $params;
			$this->method = $method;
		}

		public function get_method(): string {
			return $this->method;
		}

		public function get_param( string $key ): mixed {
			return $this->params[ $key ] ?? null;
		}
	}
}

if ( ! class_exists( 'WC_Order' ) ) {
	class WC_Order {
		public int $id = 1;

		public string $type = 'shop_order';

		public int $customer_id = 0;

		public string $billing_email = '';

		public int $save_count = 0;

		/**
		 * @var array<string, string>
		 */
		public array $billing_address = array();

		/**
		 * @var array<string, string>
		 */
		public array $shipping_address = array();

		/**
		 * @var array<int, string>
		 */
		public array $notes = array();

		public function get_id(): int {
			return $this->id;
		}

		public function get_type(): string {
			return $this->type;
		}

		public function get_customer_id(): int {
			return $this->customer_id;
		}

		public function get_billing_email(): string {
			return $this->billing_email;
		}

		public function get_billing_phone(): string {
			return $this->billing_address['phone'] ?? '';
		}

		public function get_billing_first_name(): string {
			return $this->billing_address['first_name'] ?? '';
		}

		public function get_billing_last_name(): string {
			return $this->billing_address['last_name'] ?? '';
		}

		public function get_billing_address_1(): string {
			return $this->billing_address['address_1'] ?? '';
		}

		public function get_billing_address_2(): string {
			return $this->billing_address['address_2'] ?? '';
		}

		public function get_billing_city(): string {
			return $this->billing_address['city'] ?? '';
		}

		public function get_billing_state(): string {
			return $this->billing_address['state'] ?? '';
		}

		public function get_billing_postcode(): string {
			return $this->billing_address['postcode'] ?? '';
		}

		public function get_billing_country(): string {
			return $this->billing_address['country'] ?? '';
		}

		public function get_shipping_first_name(): string {
			return $this->shipping_address['first_name'] ?? '';
		}

		public function get_shipping_last_name(): string {
			return $this->shipping_address['last_name'] ?? '';
		}

		public function get_shipping_address_1(): string {
			return $this->shipping_address['address_1'] ?? '';
		}

		public function get_shipping_address_2(): string {
			return $this->shipping_address['address_2'] ?? '';
		}

		public function get_shipping_city(): string {
			return $this->shipping_address['city'] ?? '';
		}

		public function get_shipping_state(): string {
			return $this->shipping_address['state'] ?? '';
		}

		public function get_shipping_postcode(): string {
			return $this->shipping_address['postcode'] ?? '';
		}

		public function get_shipping_country(): string {
			return $this->shipping_address['country'] ?? '';
		}

		public function get_shipping_phone(): string {
			return $this->shipping_address['phone'] ?? '';
		}

		public function set_customer_id( int $customer_id ): void {
			$this->customer_id = $customer_id;
		}

		public function save(): void {
			++$this->save_count;
		}

		public function add_order_note( string $note ): int {
			$this->notes[] = $note;

			return count( $this->notes );
		}

		public function get_edit_order_url(): string {
			return 'https://example.com/wp-admin/admin.php?page=wc-orders&action=edit&id=' . $this->id;
		}
	}
}

if ( ! class_exists( 'Cwcomp_Test_Logger' ) ) {
	class Cwcomp_Test_Logger {
		/**
		 * @param array<string, mixed> $context
		 */
		public function warning( string $message, array $context = array() ): void {
			$GLOBALS['cwcomp_test_log_records'][] = array(
				'message' => $message,
				'context' => $context,
			);
		}
	}
}

if ( ! class_exists( 'WC_Geolocation' ) ) {
	class WC_Geolocation {
		public static function get_ip_address(): string {
			return $GLOBALS['cwcomp_test_ip_address'] ?? '';
		}
	}
}

if ( ! defined( 'CWCOMP_VERSION' ) ) {
	define( 'CWCOMP_VERSION', '0.0.0' );
}

if ( ! defined( 'CWCOMP_FILE' ) ) {
	define( 'CWCOMP_FILE', '/var/www/wp-content/plugins/casoware-commerce-components/casoware-commerce-components.php' );
}

if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * @param callable|string|array<int, mixed> $callback
	 */
	function add_action( string $hook_name, callable|array|string $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		$GLOBALS['cwcomp_test_actions'][ $hook_name ][] = array(
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);

		return true;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	/**
	 * @param callable|array<int, mixed>|string $callback
	 */
	function add_filter( string $hook_name, callable|array|string $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		$GLOBALS['cwcomp_test_filters'][ $hook_name ][] = array(
			'callback'      => $callback,
			'priority'      => $priority,
			'accepted_args' => $accepted_args,
		);

		return true;
	}
}

if ( ! function_exists( 'plugin_basename' ) ) {
	function plugin_basename( string $file ): string {
		return basename( dirname( $file ) ) . '/' . basename( $file );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( mixed $value ): string {
		$value = is_scalar( $value ) ? (string) $value : '';
		$value = strip_tags( $value );
		$value = preg_replace( '/[\r\n\t ]+/', ' ', $value );

		return trim( (string) $value );
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( mixed $value ): string {
		$value = is_scalar( $value ) ? (string) $value : '';
		$lines = preg_split( '/\r\n|\r|\n/', $value );

		return is_array( $lines ) ? trim( implode( "\n", array_map( 'sanitize_text_field', $lines ) ) ) : '';
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( mixed $value ): string {
		return strip_tags( is_scalar( $value ) ? (string) $value : '' );
	}
}

if ( ! function_exists( 'remove_accents' ) ) {
	function remove_accents( string $value ): string {
		return strtr(
			$value,
			array(
				'é' => 'e',
				'É' => 'E',
			)
		);
	}
}

if ( ! function_exists( '__' ) ) {
	function __( string $text, string $domain = 'default' ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		++$GLOBALS['cwcomp_test_translation_count'];

		return $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( string $text, string $domain = 'default' ): string {
		return esc_html( __( $text, $domain ) ); // phpcs:ignore WordPress.WP.I18n
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( mixed $value ): string {
		return htmlspecialchars( is_scalar( $value ) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( string $text, string $domain = 'default' ): string {
		return esc_html( __( $text, $domain ) ); // phpcs:ignore WordPress.WP.I18n
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( string $url ): string {
		return esc_html( $url );
	}
}

if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( mixed $value ): string {
		return is_scalar( $value ) && filter_var( (string) $value, FILTER_VALIDATE_EMAIL )
			? (string) $value
			: '';
	}
}

if ( ! function_exists( 'is_email' ) ) {
	function is_email( mixed $value ): string|false {
		return is_scalar( $value ) && filter_var( (string) $value, FILTER_VALIDATE_EMAIL )
			? (string) $value
			: false;
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( mixed $value ): int {
		return abs( (int) $value );
	}
}

if ( ! function_exists( 'get_user_by' ) ) {
	function get_user_by( string $field, mixed $value ): WP_User|false {
		return $GLOBALS['cwcomp_test_users'][ $field ][ (string) $value ] ?? false;
	}
}

if ( ! function_exists( 'get_user_meta' ) ) {
	function get_user_meta( int $user_id, string $key, bool $single = false ): mixed { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		return $GLOBALS['cwcomp_test_user_meta'][ $user_id ][ $key ] ?? '';
	}
}

if ( ! function_exists( 'wc_get_orders' ) ) {
	/**
	 * @param array<string, mixed> $args
	 * @return array<int, int>
	 */
	function wc_get_orders( array $args ): array {
		$GLOBALS['cwcomp_test_order_query_args'][] = $args;
		return $GLOBALS['cwcomp_test_order_query_results'] ?? array();
	}
}

if ( ! function_exists( 'wc_get_order' ) ) {
	function wc_get_order( mixed $order_id ): WC_Order|false {
		return $GLOBALS['cwcomp_test_orders'][ (int) $order_id ] ?? false;
	}
}

if ( ! function_exists( 'WC' ) ) {
	function WC(): object {
		return new class() {
			public object $countries;

			public function __construct() {
				$this->countries = new class() {
					/**
					 * @return array<string, string>|false
					 */
					public function get_states( string $country ): array|false {
						return array(
							'US' => array( 'NY' => 'New York' ),
							'IS' => array(),
						)[ $country ] ?? false;
					}

					/**
					 * @return array<string, array<string, array<string, string>>>
					 */
					public function get_country_locale(): array {
						return array( 'US' => array( 'postcode' => array( 'label' => 'ZIP Code' ) ) );
					}
				};
			}
		};
	}
}

if ( ! function_exists( 'wc_get_chosen_shipping_method_ids' ) ) {
	/**
	 * @return array<int, string>
	 */
	function wc_get_chosen_shipping_method_ids(): array {
		return $GLOBALS['cwcomp_test_chosen_shipping_methods'];
	}
}

if ( ! function_exists( 'wc_get_logger' ) ) {
	function wc_get_logger(): Cwcomp_Test_Logger {
		return new Cwcomp_Test_Logger();
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( string $option, mixed $default = false ): mixed {
		return $GLOBALS['cwcomp_test_options'][ $option ] ?? $default;
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( string $transient ): mixed {
		return $GLOBALS['cwcomp_test_local_transients'][ $transient ] ?? false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( string $transient, mixed $value, int $expiration ): bool {
		$GLOBALS['cwcomp_test_local_transients'][ $transient ]            = $value;
		$GLOBALS['cwcomp_test_local_transient_expirations'][ $transient ] = $expiration;

		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( string $transient ): bool {
		unset( $GLOBALS['cwcomp_test_local_transients'][ $transient ] );

		return true;
	}
}

if ( ! function_exists( 'wp_mail' ) ) {
	/**
	 * @param string|array<int, string> $to
	 */
	function wp_mail( string|array $to, string $subject, string $message ): bool {
		$GLOBALS['cwcomp_test_mails'][] = array(
			'to'      => $to,
			'subject' => $subject,
			'message' => $message,
		);

		return $GLOBALS['cwcomp_test_mail_result'] ?? true;
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( string $show = '' ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		return 'Example Store';
	}
}

if ( ! function_exists( 'admin_url' ) ) {
	function admin_url( string $path = '' ): string {
		return 'https://example.com/wp-admin/' . ltrim( $path, '/' );
	}
}

if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
	/**
	 * @param array<string, mixed> $args
	 */
	function woocommerce_register_additional_checkout_field( array $args ): void {
		$GLOBALS['cwcomp_test_registered_fields'][] = $args;
	}
}

if ( ! function_exists( 'get_site_transient' ) ) {
	function get_site_transient( string $transient ): mixed {
		return $GLOBALS['cwcomp_test_transients'][ $transient ] ?? false;
	}
}

if ( ! function_exists( 'set_site_transient' ) ) {
	function set_site_transient( string $transient, mixed $value, int $expiration ): bool {
		$GLOBALS['cwcomp_test_transients'][ $transient ]            = $value;
		$GLOBALS['cwcomp_test_transient_expirations'][ $transient ] = $expiration;
		return true;
	}
}

if ( ! function_exists( 'wp_remote_get' ) ) {
	/**
	 * @param array<string, mixed> $args
	 * @return mixed
	 */
	function wp_remote_get( string $url, array $args = array() ): mixed {
		$GLOBALS['cwcomp_test_last_http_request'] = array(
			'url'  => $url,
			'args' => $args,
		);

		return $GLOBALS['cwcomp_test_http_responses'][ $url ] ?? $GLOBALS['cwcomp_test_http_response'];
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( mixed $thing ): bool {
		return is_object( $thing ) && 'WP_Error' === get_class( $thing );
	}
}

if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
	function wp_remote_retrieve_response_code( mixed $response ): int {
		return (int) ( $response['response']['code'] ?? 0 );
	}
}

if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
	function wp_remote_retrieve_body( mixed $response ): string {
		return (string) ( $response['body'] ?? '' );
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( string $url ): string {
		return $url;
	}
}

$GLOBALS['cwcomp_test_actions']                     = array();
$GLOBALS['cwcomp_test_filters']                     = array();
$GLOBALS['cwcomp_test_transients']                  = array();
$GLOBALS['cwcomp_test_transient_expirations']       = array();
$GLOBALS['cwcomp_test_http_response']               = array();
$GLOBALS['cwcomp_test_http_responses']              = array();
$GLOBALS['cwcomp_test_last_http_request']           = array();
$GLOBALS['cwcomp_test_registered_fields']           = array();
$GLOBALS['cwcomp_test_users']                       = array();
$GLOBALS['cwcomp_test_user_meta']                   = array();
$GLOBALS['cwcomp_test_user_query_args']             = array();
$GLOBALS['cwcomp_test_user_query_results']          = array();
$GLOBALS['cwcomp_test_orders']                      = array();
$GLOBALS['cwcomp_test_order_query_args']            = array();
$GLOBALS['cwcomp_test_order_query_results']         = array();
$GLOBALS['cwcomp_test_ip_address']                  = '';
$GLOBALS['cwcomp_test_options']                     = array( 'admin_email' => 'owner@example.com' );
$GLOBALS['cwcomp_test_local_transients']            = array();
$GLOBALS['cwcomp_test_local_transient_expirations'] = array();
$GLOBALS['cwcomp_test_log_records']                 = array();
$GLOBALS['cwcomp_test_mails']                       = array();
$GLOBALS['cwcomp_test_mail_result']                 = true;
$GLOBALS['cwcomp_test_chosen_shipping_methods']     = array();
$GLOBALS['cwcomp_test_translation_count']           = 0;
