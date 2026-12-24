<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Contracts;

use Casoware\CommerceComponents\Settings\Settings;

interface ModuleInterface {
	public function id(): string;

	public function name(): string;

	public function description(): string;

	public function default_enabled(): bool;

	/**
	 * Field definitions. `label` and `description` are closures, because definitions are read before
	 * `init`, when translations must not be loaded yet.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function settings_fields(): array;

	public function boot( Settings $settings ): void;
}
