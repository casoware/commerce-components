<?php

declare( strict_types=1 );

namespace Automattic\WooCommerce\Blocks;

final class Package {
	public static function container(): object {
		return new class() {
			public function get( string $id ): object {
				return new $id();
			}
		};
	}
}
