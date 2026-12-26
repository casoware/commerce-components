<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Modules\CheckoutBlocklist;

use Casoware\CommerceComponents\Contracts\ModuleInterface;
use Casoware\CommerceComponents\Settings\Settings;
use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;

final class Module implements ModuleInterface {
	public const ID = 'checkout_blocklist';

	private const LOG_SOURCE = 'casoware-commerce-components-blocklist';

	private const COOLDOWN_OPTION = 'cwcomp_blocklist_cooldown';

	public const DEFAULT_ERROR_MESSAGE = 'Sorry, we are unable to accept this order. Please contact us if you need assistance.';

	public const DEFAULT_EMAIL_ALIAS_DOMAINS = "gmail.com\ngooglemail.com";

	private ?Settings $settings = null;

	private Matcher $matcher;

	public function __construct( ?Matcher $matcher = null ) {
		$this->matcher = $matcher ?? new Matcher();
	}

	public function id(): string {
		return self::ID;
	}

	public function name(): string {
		return __( 'Normalized Checkout Blocklist', 'casoware-commerce-components' );
	}

	public function description(): string {
		return __( 'Blocks Store API checkouts that match normalized email, shipping address, phone, name, or IP rules.', 'casoware-commerce-components' );
	}

	public function default_enabled(): bool {
		return false;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public function settings_fields(): array {
		return array(
			'blocked_emails'          => array(
				'label'       => static fn (): string => __( 'Blocked emails', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'One exact email, @domain, or .domain suffix per line. Lines beginning with # are comments.', 'casoware-commerce-components' ),
				'type'        => 'textarea',
				'rows'        => 6,
				'default'     => '',
			),
			'email_alias_domains'     => array(
				'label'       => static fn (): string => __( 'Email alias domains', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'For these domains only, periods and +tags in the local part are ignored. One domain per line.', 'casoware-commerce-components' ),
				'type'        => 'textarea',
				'rows'        => 3,
				'default'     => self::DEFAULT_EMAIL_ALIAS_DOMAINS,
			),
			'blocked_addresses'       => array(
				'label'       => static fn (): string => __( 'Blocked shipping addresses', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'One address fragment per line. Punctuation, accents, directionals, and common street/unit suffixes are normalized.', 'casoware-commerce-components' ),
				'type'        => 'textarea',
				'rows'        => 6,
				'default'     => '',
			),
			'blocked_phones'          => array(
				'label'       => static fn (): string => __( 'Blocked phone numbers', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'One number per line, checked against the billing and shipping phone. Formatting and optional country-code prefixes are ignored when both values have at least eight digits.', 'casoware-commerce-components' ),
				'type'        => 'textarea',
				'rows'        => 4,
				'default'     => '',
			),
			'blocked_names'           => array(
				'label'       => static fn (): string => __( 'Blocked names', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'One name or name fragment per line. Matching ignores case, accents, punctuation, and repeated whitespace.', 'casoware-commerce-components' ),
				'type'        => 'textarea',
				'rows'        => 4,
				'default'     => '',
			),
			'blocked_ips'             => array(
				'label'       => static fn (): string => __( 'Blocked IP addresses', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'One exact IPv4/IPv6 address or CIDR range per line.', 'casoware-commerce-components' ),
				'type'        => 'textarea',
				'rows'        => 4,
				'default'     => '',
			),
			'error_message'           => array(
				'label'       => static fn (): string => __( 'Checkout message', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Shown when checkout is rejected. Keep this generic so it does not reveal which rule matched.', 'casoware-commerce-components' ),
				'type'        => 'text',
				'wide'        => true,
				'default'     => self::DEFAULT_ERROR_MESSAGE,
			),
			'send_notifications'      => array(
				'label'       => static fn (): string => __( 'Email notifications', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Email store owners when a checkout is blocked. Every attempt is logged even while notifications are throttled.', 'casoware-commerce-components' ),
				'type'        => 'checkbox',
				'default'     => true,
			),
			'notification_recipients' => array(
				'label'       => static fn (): string => __( 'Notification recipients', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'One email per line, or comma-separated. Leave blank to use the WordPress administration email.', 'casoware-commerce-components' ),
				'type'        => 'textarea',
				'rows'        => 3,
				'default'     => '',
			),
			'notification_cooldown'   => array(
				'label'       => static fn (): string => __( 'Notification cooldown', 'casoware-commerce-components' ),
				'description' => static fn (): string => __( 'Minimum minutes between notification emails. Logging and order notes are not throttled.', 'casoware-commerce-components' ),
				'type'        => 'number',
				'min'         => 1,
				'max'         => 1440,
				'default'     => 15,
			),
		);
	}

	public function boot( Settings $settings ): void {
		$this->settings = $settings;
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_checkout' ), 10, 2 );
	}

	/**
	 * @throws RouteException When a configured rule matches.
	 */
	public function validate_checkout( mixed $order, mixed $request ): void {
		if ( null === $this->settings || ! $order instanceof \WC_Order ) {
			return;
		}

		// PUT/PATCH only save form changes on an existing draft; an order is always placed by POST.
		if ( $request instanceof \WP_REST_Request && 'POST' !== $request->get_method() ) {
			return;
		}

		$module_settings = $this->settings->module_settings( self::ID );
		$checkout_data   = $this->checkout_data( $order, $request );
		$match           = $this->matcher->match( $checkout_data, $module_settings );

		if ( null === $match ) {
			return;
		}

		// Nothing that fails while recording or reporting the attempt may replace the rejection below.
		try {
			$this->record_block( $order, $match, $checkout_data );
		} catch ( \Throwable ) {
			// The rejection stands without a record.
		}

		try {
			$this->maybe_notify_store_owners( $order, $match, $checkout_data, $module_settings );
		} catch ( \Throwable ) {
			// The rejection stands without an email. The cooldown has not started, so the next attempt is reported.
		}

		// Plain text: the Store API sends it as JSON and the Checkout Block escapes it.
		throw new RouteException( 'woocommerce_rest_checkout_error', $this->error_message( $module_settings ), 400 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
	}

	/**
	 * The default is stored in English and translated when shown.
	 *
	 * @param array<string, mixed> $module_settings
	 */
	private function error_message( array $module_settings ): string {
		$message = isset( $module_settings['error_message'] ) && is_scalar( $module_settings['error_message'] )
			? trim( (string) $module_settings['error_message'] )
			: '';

		return in_array( $message, array( '', self::DEFAULT_ERROR_MESSAGE ), true )
			? __( 'Sorry, we are unable to accept this order. Please contact us if you need assistance.', 'casoware-commerce-components' )
			: $message;
	}

	/**
	 * @param array{type: string, rule: string, value: string} $match
	 * @param array<string, mixed> $checkout_data
	 */
	private function record_block( \WC_Order $order, array $match, array $checkout_data ): void {
		$details = $this->block_details( $order, $match, $checkout_data );

		try {
			$order->add_order_note(
				sprintf(
					/* translators: 1: rule type, 2: matched rule, 3: attempted value, 4: IP address. */
					__( 'Casoware Commerce Components blocked this checkout attempt. Type: %1$s. Rule: %2$s. Attempted value: %3$s. IP: %4$s.', 'casoware-commerce-components' ),
					$details['type'],
					$details['rule'],
					$details['value'],
					$details['ip']
				)
			);
		} catch ( \Throwable ) {
			// Logging must not change checkout validation behavior.
		}

		if ( ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		try {
			wc_get_logger()->warning(
				'Blocked checkout attempt.',
				array(
					'source'          => self::LOG_SOURCE,
					'order_id'        => $details['order_id'],
					'match_type'      => $details['type'],
					'matched_rule'    => $details['rule'],
					'attempted_value' => $details['value'],
					'ip'              => $details['ip'],
				)
			);
		} catch ( \Throwable ) {
			// Logging must not change checkout validation behavior.
		}
	}

	/**
	 * @param array{type: string, rule: string, value: string} $match
	 * @param array<string, mixed> $checkout_data
	 * @param array<string, mixed> $module_settings
	 */
	private function maybe_notify_store_owners(
		\WC_Order $order,
		array $match,
		array $checkout_data,
		array $module_settings
	): void {
		if ( empty( $module_settings['send_notifications'] ) || ! function_exists( 'wp_mail' ) ) {
			return;
		}

		$recipients = $this->notification_recipients( $module_settings['notification_recipients'] ?? '' );

		if ( empty( $recipients ) && function_exists( 'get_option' ) ) {
			$recipients = $this->notification_recipients( get_option( 'admin_email', '' ) );
		}

		if ( empty( $recipients ) ) {
			return;
		}

		$cooldown = isset( $module_settings['notification_cooldown'] )
			? min( 1440, max( 1, (int) $module_settings['notification_cooldown'] ) )
			: 15;

		$details = $this->block_details( $order, $match, $checkout_data );
		$site    = function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'name' ) : 'WooCommerce';
		/* translators: %s: site name. */
		$subject   = sprintf( __( '[%s] Checkout attempt blocked', 'casoware-commerce-components' ), $site );
		$log_url   = function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=wc-status&tab=logs' ) : '';
		$order_url = method_exists( $order, 'get_edit_order_url' ) ? (string) $order->get_edit_order_url() : '';
		$body      = implode(
			"\n",
			array(
				__( 'Casoware Commerce Components blocked a checkout attempt before payment.', 'casoware-commerce-components' ),
				'',
				__( 'Site:', 'casoware-commerce-components' ) . ' ' . $site,
				__( 'Order/draft ID:', 'casoware-commerce-components' ) . ' ' . $details['order_id'],
				__( 'Match type:', 'casoware-commerce-components' ) . ' ' . $details['type'],
				__( 'Matched rule:', 'casoware-commerce-components' ) . ' ' . $details['rule'],
				__( 'Attempted value:', 'casoware-commerce-components' ) . ' ' . $details['value'],
				__( 'IP address:', 'casoware-commerce-components' ) . ' ' . $details['ip'],
				'' !== $order_url ? __( 'Review order:', 'casoware-commerce-components' ) . ' ' . $order_url : '',
				'' !== $log_url ? __( 'WooCommerce logs:', 'casoware-commerce-components' ) . ' ' . $log_url : '',
				'',
				sprintf(
					/* translators: %d: number of minutes. */
					__( 'Further notification emails are suppressed for %d minutes. Every blocked attempt is still written to the WooCommerce log and order notes.', 'casoware-commerce-components' ),
					$cooldown
				),
			)
		);

		// Claimed only briefly while sending, so a request that dies here does not use up the cooldown.
		$claim = time() + MINUTE_IN_SECONDS;

		if ( ! $this->claim_cooldown( $claim ) ) {
			return;
		}

		$sent = false;

		try {
			$sent = wp_mail( $recipients, $subject, $body );
		} finally {
			// A failed email frees the cooldown at once.
			$this->replace_cooldown( $claim, $sent ? time() + $cooldown * MINUTE_IN_SECONDS : 0 );
		}
	}

	/**
	 * Reserve the notification until the given time. Only one of several simultaneous requests succeeds.
	 *
	 * The option holds the end of the cooldown. The options API and transients cannot do this: they read
	 * first and write later, and add_option() overwrites a row that another request has just added.
	 */
	private function claim_cooldown( int $until ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$added = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %d, 'off')",
				self::COOLDOWN_OPTION,
				$until
			)
		);

		return 1 === $added || $this->replace_cooldown( time(), $until );
	}

	/**
	 * Move the end of the cooldown, unless it is later than expected because another request has set it.
	 */
	private function replace_cooldown( int $expected, int $until ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return 1 === $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %d WHERE option_name = %s AND option_value + 0 <= %d",
				$until,
				self::COOLDOWN_OPTION,
				$expected
			)
		);
	}

	/**
	 * @param array{type: string, rule: string, value: string} $match
	 * @param array<string, mixed> $checkout_data
	 * @return array{order_id: int, type: string, rule: string, value: string, ip: string}
	 */
	private function block_details( \WC_Order $order, array $match, array $checkout_data ): array {
		return array(
			'order_id' => $order->get_id(),
			'type'     => $this->clean_detail( $match['type'], 50 ),
			'rule'     => $this->clean_detail( $match['rule'] ),
			'value'    => $this->clean_detail( $match['value'] ),
			'ip'       => $this->clean_detail( $checkout_data['ip'] ?? '', 64 ),
		);
	}

	/**
	 * @return array<int, string>
	 */
	private function notification_recipients( mixed $value ): array {
		$value      = is_scalar( $value ) ? (string) $value : '';
		$candidates = preg_split( '/[\s,;]+/', $value );
		$recipients = array();

		foreach ( is_array( $candidates ) ? $candidates : array() as $candidate ) {
			$email = sanitize_email( $candidate );

			if ( '' !== $email && is_email( $email ) ) {
				$recipients[] = $email;
			}
		}

		return array_values( array_unique( $recipients ) );
	}

	private function clean_detail( mixed $value, int $maximum_length = 500 ): string {
		$value = is_scalar( $value ) ? (string) $value : '';
		$value = sanitize_text_field( $value );

		return function_exists( 'mb_substr' )
			? mb_substr( $value, 0, $maximum_length, 'UTF-8' )
			: substr( $value, 0, $maximum_length );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function checkout_data( \WC_Order $order, mixed $request ): array {
		$billing_request  = $this->request_address( $request, 'billing_address' );
		$shipping_request = $this->request_address( $request, 'shipping_address' );
		$billing          = $this->merge_address( $billing_request, $this->order_address( $order, 'billing' ) );
		$shipping         = $this->merge_address( $shipping_request, $this->order_address( $order, 'shipping' ) );

		// Read before the billing fallback below, which would drop a shipping phone or name sent without a street.
		$phones = array( $billing['phone'], $shipping['phone'] );
		$names  = array(
			trim( $billing['first_name'] . ' ' . $billing['last_name'] ),
			trim( $shipping['first_name'] . ' ' . $shipping['last_name'] ),
		);

		if ( ! $this->has_address( $shipping ) ) {
			$shipping = $billing;
		}

		$natural = implode(
			' ',
			array_filter(
				array(
					$shipping['address_1'],
					$shipping['address_2'],
					$shipping['city'],
					$shipping['state'],
					$shipping['postcode'],
					$shipping['country'],
				),
				'strlen'
			)
		);
		$swapped = implode(
			' ',
			array_filter(
				array(
					$shipping['address_2'],
					$shipping['address_1'],
					$shipping['city'],
					$shipping['state'],
					$shipping['postcode'],
					$shipping['country'],
				),
				'strlen'
			)
		);

		return array(
			'email'     => $billing['email'],
			'phones'    => $phones,
			'names'     => $names,
			'addresses' => array_values( array_unique( array_filter( array( $natural, $swapped ), 'strlen' ) ) ),
			'ip'        => class_exists( '\WC_Geolocation' ) ? (string) \WC_Geolocation::get_ip_address() : '',
		);
	}

	/**
	 * @return array<string, string>
	 */
	private function request_address( mixed $request, string $key ): array {
		if ( ! $request instanceof \WP_REST_Request ) {
			return array();
		}

		$value = $request->get_param( $key );

		return is_array( $value ) ? $this->scalar_address( $value ) : array();
	}

	/**
	 * @return array<string, string>
	 */
	private function order_address( \WC_Order $order, string $type ): array {
		return array(
			'first_name' => (string) $order->{ 'get_' . $type . '_first_name' }(),
			'last_name'  => (string) $order->{ 'get_' . $type . '_last_name' }(),
			'address_1'  => (string) $order->{ 'get_' . $type . '_address_1' }(),
			'address_2'  => (string) $order->{ 'get_' . $type . '_address_2' }(),
			'city'       => (string) $order->{ 'get_' . $type . '_city' }(),
			'state'      => (string) $order->{ 'get_' . $type . '_state' }(),
			'postcode'   => (string) $order->{ 'get_' . $type . '_postcode' }(),
			'country'    => (string) $order->{ 'get_' . $type . '_country' }(),
			'email'      => 'billing' === $type ? (string) $order->get_billing_email() : '',
			'phone'      => (string) $order->{ 'get_' . $type . '_phone' }(),
		);
	}

	/**
	 * @param array<string, mixed> $address
	 * @return array<string, string>
	 */
	private function scalar_address( array $address ): array {
		$result = array();

		foreach ( array( 'first_name', 'last_name', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'email', 'phone' ) as $key ) {
			$result[ $key ] = isset( $address[ $key ] ) && is_scalar( $address[ $key ] ) ? trim( (string) $address[ $key ] ) : '';
		}

		return $result;
	}

	/**
	 * @param array<string, string> $preferred
	 * @param array<string, string> $fallback
	 * @return array<string, string>
	 */
	private function merge_address( array $preferred, array $fallback ): array {
		$result = array();

		foreach ( array_keys( $fallback ) as $key ) {
			$result[ $key ] = '' !== ( $preferred[ $key ] ?? '' ) ? $preferred[ $key ] : $fallback[ $key ];
		}

		return $result;
	}

	/**
	 * @param array<string, string> $address
	 */
	private function has_address( array $address ): bool {
		foreach ( array( 'address_1', 'address_2' ) as $key ) {
			if ( '' !== ( $address[ $key ] ?? '' ) ) {
				return true;
			}
		}

		return false;
	}
}
