<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\Updater\GitHubReleaseUpdater;
use PHPUnit\Framework\TestCase;

final class GitHubReleaseUpdaterTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['cwcomp_test_filters']           = array();
		$GLOBALS['cwcomp_test_transients']        = array();
		$GLOBALS['cwcomp_test_http_response']     = array();
		$GLOBALS['cwcomp_test_last_http_request'] = array();
	}

	public function test_register_adds_native_wordpress_update_hooks(): void {
		GitHubReleaseUpdater::register();

		$this->assertArrayHasKey( 'update_plugins_github.com', $GLOBALS['cwcomp_test_filters'] );
		$this->assertArrayHasKey( 'plugins_api', $GLOBALS['cwcomp_test_filters'] );
	}

	public function test_update_filter_uses_the_latest_release_asset(): void {
		$this->mock_release_response();

		$update = GitHubReleaseUpdater::filter_update(
			false,
			array( 'UpdateURI' => 'https://github.com/casoware/commerce-components' ),
			'casoware-commerce-components/casoware-commerce-components.php',
			array()
		);

		$this->assertSame(
			array(
				'slug'         => 'casoware-commerce-components',
				'version'      => '0.0.2',
				'url'          => 'https://github.com/casoware/commerce-components/releases/tag/v0.0.2',
				'package'      => 'https://github.com/casoware/commerce-components/releases/download/v0.0.2/casoware-commerce-components.zip',
				'requires_php' => '8.3',
			),
			$update
		);
		$this->assertStringContainsString( '/releases/latest', $GLOBALS['cwcomp_test_last_http_request']['url'] );
	}

	public function test_plugin_information_filter_returns_release_details(): void {
		$this->mock_release_response();

		$info = GitHubReleaseUpdater::filter_plugin_information(
			false,
			'plugin_information',
			(object) array( 'slug' => 'casoware-commerce-components' )
		);

		$this->assertIsObject( $info );
		$this->assertSame( 'Casoware Commerce Components', $info->name );
		$this->assertSame( '0.0.2', $info->version );
		$this->assertSame( '6.7', $info->requires );
		$this->assertSame( 'https://github.com/casoware/commerce-components/releases/download/v0.0.2/casoware-commerce-components.zip', $info->download_link );
	}

	public function test_unavailable_release_does_not_break_plugin(): void {
		$GLOBALS['cwcomp_test_http_response'] = array(
			'response' => array( 'code' => 500 ),
			'body'     => '',
		);

		$update = GitHubReleaseUpdater::filter_update(
			false,
			array( 'UpdateURI' => 'https://github.com/casoware/commerce-components' ),
			'casoware-commerce-components/casoware-commerce-components.php',
			array()
		);

		$this->assertFalse( $update );
	}

	public function test_other_plugins_are_left_untouched(): void {
		$existing = array( 'version' => '9.9.9' );

		$update = GitHubReleaseUpdater::filter_update(
			$existing,
			array( 'UpdateURI' => 'https://example.com/plugin' ),
			'example/example.php',
			array()
		);

		$this->assertSame( $existing, $update );
		$this->assertSame( array(), $GLOBALS['cwcomp_test_last_http_request'] );
	}

	private function mock_release_response(): void {
		$GLOBALS['cwcomp_test_http_response'] = array(
			'response' => array( 'code' => 200 ),
			'body'     => (string) json_encode(
				array(
					'tag_name'     => 'v0.0.2',
					'html_url'     => 'https://github.com/casoware/commerce-components/releases/tag/v0.0.2',
					'published_at' => '2026-09-22T00:00:00Z',
					'assets'       => array(
						array(
							'name'                 => 'casoware-commerce-components.zip',
							'browser_download_url' => 'https://github.com/casoware/commerce-components/releases/download/v0.0.2/casoware-commerce-components.zip',
						),
					),
				)
			),
		);
	}
}
