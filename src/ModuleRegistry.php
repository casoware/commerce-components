<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents;

use Casoware\CommerceComponents\Contracts\ModuleInterface;
use Casoware\CommerceComponents\Settings\Settings;
use InvalidArgumentException;

final class ModuleRegistry {
	/**
	 * @var array<string, ModuleInterface>
	 */
	private array $modules = array();

	/**
	 * @var array<string, bool>
	 */
	private array $booted = array();

	public function register( ModuleInterface $module ): void {
		if ( isset( $this->modules[ $module->id() ] ) ) {
			throw new InvalidArgumentException(
				sprintf( 'A module with the ID "%s" is already registered.', esc_html( $module->id() ) )
			);
		}

		$this->modules[ $module->id() ] = $module;
	}

	/**
	 * @return array<int, ModuleInterface>
	 */
	public function all(): array {
		return array_values( $this->modules );
	}

	public function get( string $id ): ?ModuleInterface {
		return $this->modules[ $id ] ?? null;
	}

	public function is_enabled( string $id, Settings $settings ): bool {
		if ( ! isset( $this->modules[ $id ] ) ) {
			return false;
		}

		return $settings->module_enabled( $id );
	}

	public function boot_enabled( Settings $settings ): void {
		foreach ( $this->modules as $id => $module ) {
			if ( isset( $this->booted[ $id ] ) || ! $this->is_enabled( $id, $settings ) ) {
				continue;
			}

			$module->boot( $settings );
			$this->booted[ $id ] = true;
		}
	}
}
