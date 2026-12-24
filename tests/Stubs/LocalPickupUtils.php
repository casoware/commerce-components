<?php

declare( strict_types=1 );

namespace Automattic\WooCommerce\StoreApi\Utilities;

final class LocalPickupUtils {
	/**
	 * @return array<int, string>
	 */
	public static function get_local_pickup_method_ids(): array {
		return array( 'local_pickup', 'pickup_location' );
	}
}
