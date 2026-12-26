<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\Admin\SettingsPage;
use Casoware\CommerceComponents\ModuleRegistry;
use Casoware\CommerceComponents\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class PluginRowLinksTest extends TestCase {
	private const PLUGIN = 'casoware-commerce-components/casoware-commerce-components.php';

	protected function setUp(): void {
		$GLOBALS['cwcomp_test_actions'] = array();
		$GLOBALS['cwcomp_test_filters'] = array();
	}

	public function test_docs_link_is_added_only_to_this_plugins_row(): void {
		$page  = $this->page();
		$links = array( 'Version 0.1.0' );

		$this->assertSame( $links, $page->add_row_meta( $links, 'woocommerce/woocommerce.php' ) );
		$this->assertSame(
			array(
				'Version 0.1.0',
				'<a href="https://casoware.github.io/commerce-components/" aria-label="View documentation for Casoware Commerce Components">Docs</a>',
			),
			$page->add_row_meta( $links, self::PLUGIN )
		);
	}

	public function test_settings_link_comes_first_among_this_plugins_actions(): void {
		$page = $this->page();
		$page->register();

		$this->assertArrayHasKey( 'plugin_row_meta', $GLOBALS['cwcomp_test_filters'] );
		$this->assertArrayHasKey( 'plugin_action_links_' . self::PLUGIN, $GLOBALS['cwcomp_test_filters'] );
		$this->assertSame(
			array(
				'settings'   => '<a href="https://example.com/wp-admin/options-general.php?page=casoware-commerce-components">Settings</a>',
				'deactivate' => 'Deactivate',
			),
			$page->add_action_links( array( 'deactivate' => 'Deactivate' ) )
		);
	}

	/**
	 * A separate process, because WC_VERSION cannot be undefined again.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_settings_link_points_under_woocommerce_when_it_is_active(): void {
		define( 'WC_VERSION', '11.3.0' );

		$this->assertSame(
			array( 'settings' => '<a href="https://example.com/wp-admin/admin.php?page=casoware-commerce-components">Settings</a>' ),
			$this->page()->add_action_links( array() )
		);
	}

	private function page(): SettingsPage {
		return new SettingsPage( new ModuleRegistry(), new Settings( array() ) );
	}
}
