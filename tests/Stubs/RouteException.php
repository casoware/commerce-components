<?php

declare( strict_types=1 );

namespace Automattic\WooCommerce\StoreApi\Exceptions;

final class RouteException extends \Exception {
	public string $error_code;

	/**
	 * @var array<string, mixed>
	 */
	public array $additional_data;

	/**
	 * @param array<string, mixed> $additional_data
	 */
	public function __construct( string $error_code, string $message, int $status = 500, array $additional_data = array() ) {
		parent::__construct( $message, $status );

		$this->error_code      = $error_code;
		$this->additional_data = $additional_data;
	}
}
