<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\Contracts\ModuleInterface;
use Casoware\CommerceComponents\ModuleRegistry;
use Casoware\CommerceComponents\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class ModuleRegistryTest extends TestCase {
	public function test_registered_modules_are_available(): void {
		$module   = new RegistryTestModule();
		$registry = new ModuleRegistry();
		$registry->register( $module );

		$this->assertSame( array( $module ), $registry->all() );
		$this->assertSame( $module, $registry->get( 'registry_test' ) );
	}

	public function test_default_enabled_state_is_used(): void {
		$module   = new RegistryTestModule( true );
		$settings = new Settings( array( $module ), array(), array( 'US' ) );
		$registry = new ModuleRegistry();
		$registry->register( $module );

		$this->assertTrue( $registry->is_enabled( 'registry_test', $settings ) );
	}

	public function test_disabled_modules_do_not_boot(): void {
		$module   = new RegistryTestModule( false );
		$settings = new Settings(
			array( $module ),
			array( 'modules' => array( 'registry_test' => false ) ),
			array( 'US' )
		);
		$registry = new ModuleRegistry();
		$registry->register( $module );

		$registry->boot_enabled( $settings );

		$this->assertSame( 0, $module->boot_count() );
	}

	public function test_enabled_modules_boot_once(): void {
		$module   = new RegistryTestModule();
		$settings = new Settings( array( $module ), array(), array( 'US' ) );
		$registry = new ModuleRegistry();
		$registry->register( $module );

		$registry->boot_enabled( $settings );
		$registry->boot_enabled( $settings );

		$this->assertSame( 1, $module->boot_count() );
	}

	public function test_duplicate_module_ids_are_rejected(): void {
		$registry = new ModuleRegistry();
		$registry->register( new RegistryTestModule() );

		$this->expectException( \InvalidArgumentException::class );
		$registry->register( new RegistryTestModule() );
	}
}

final class RegistryTestModule implements ModuleInterface {
	private bool $default_enabled;

	private int $boot_count = 0;

	public function __construct( bool $default_enabled = true ) {
		$this->default_enabled = $default_enabled;
	}

	public function id(): string {
		return 'registry_test';
	}

	public function name(): string {
		return 'Registry test';
	}

	public function description(): string {
		return 'Registry test module.';
	}

	public function default_enabled(): bool {
		return $this->default_enabled;
	}

	public function settings_fields(): array {
		return array();
	}

	public function boot( Settings $settings ): void {
		++$this->boot_count;
	}

	public function boot_count(): int {
		return $this->boot_count;
	}
}
