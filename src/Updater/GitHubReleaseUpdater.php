<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Updater;

/**
 * Self-contained: nothing else in the plugin refers to this class except its line in the main file.
 */
final class GitHubReleaseUpdater {
	private const UPDATE_URI = 'https://github.com/casoware/commerce-components';

	private const API_URL = 'https://api.github.com/repos/casoware/commerce-components/releases/latest';

	private const README_URL = 'https://raw.githubusercontent.com/casoware/commerce-components/%s/readme.txt';

	private const ASSET_NAME = 'casoware-commerce-components.zip';

	private const PLUGIN_SLUG = 'casoware-commerce-components';

	private const CACHE_KEY = 'cwcomp_github_release';

	public static function register(): void {
		add_filter( 'update_plugins_github.com', array( self::class, 'filter_update' ), 20, 4 );
		add_filter( 'plugins_api', array( self::class, 'filter_plugin_information' ), 20, 3 );
	}

	/**
	 * Supply update data for WordPress's Update URI system.
	 *
	 * @param array|false $update Existing update data.
	 * @param array       $plugin_data Plugin headers.
	 * @param string      $plugin_file Plugin basename.
	 * @param string[]    $locales Installed locales.
	 * @return array|false
	 */
	public static function filter_update( $update, array $plugin_data, string $plugin_file, array $locales ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		if ( ! self::is_this_plugin( $plugin_data, $plugin_file ) ) {
			return $update;
		}

		$release = self::latest_release();

		if ( null === $release ) {
			return false;
		}

		return array_merge(
			array(
				'slug'    => self::PLUGIN_SLUG,
				'version' => $release['version'],
				'url'     => $release['html_url'],
				'package' => $release['package'],
			),
			self::offered_requirements( $release )
		);
	}

	/**
	 * Provide the plugin-information modal for this externally hosted plugin.
	 *
	 * @param false|object|array $result Existing API result.
	 * @param string             $action Plugin API action.
	 * @param object             $args API arguments.
	 * @return false|object|array
	 */
	public static function filter_plugin_information( $result, string $action, object $args ) {
		if ( 'plugin_information' !== $action || self::PLUGIN_SLUG !== (string) ( $args->slug ?? '' ) ) {
			return $result;
		}

		$release = self::latest_release();
		$version = null !== $release ? $release['version'] : CWCOMP_VERSION;
		$package = null !== $release ? $release['package'] : '';
		$url     = null !== $release ? $release['html_url'] : self::UPDATE_URI;

		$info = (object) array(
			'name'          => 'Casoware Commerce Components',
			'slug'          => self::PLUGIN_SLUG,
			'version'       => $version,
			'author'        => '<a href="https://github.com/casoware">casoware</a>',
			'homepage'      => self::UPDATE_URI,
			'url'           => $url,
			'download_link' => $package,
			'external'      => true,
			'sections'      => array(
				'description' => '<p>' . esc_html__( 'Checkout and order components for WooCommerce: recipient tax ID, placeholder postcode, blocklist, address character check.', 'casoware-commerce-components' ) . '</p>',
				'changelog'   => '<p>' . esc_html__( 'See the GitHub Releases page for release notes and downloadable packages.', 'casoware-commerce-components' ) . '</p>',
			),
		);

		foreach ( null !== $release ? self::offered_requirements( $release ) : array() as $key => $value ) {
			$info->$key = $value;
		}

		if ( null !== $release && '' !== $release['published_at'] ) {
			$info->last_updated = $release['published_at'];
		}

		return $info;
	}

	/**
	 * @param array  $plugin_data Plugin headers.
	 * @param string $plugin_file Plugin basename.
	 */
	private static function is_this_plugin( array $plugin_data, string $plugin_file ): bool {
		return defined( 'CWCOMP_FILE' )
			&& plugin_basename( CWCOMP_FILE ) === $plugin_file
			&& self::UPDATE_URI === (string) ( $plugin_data['UpdateURI'] ?? '' );
	}

	/**
	 * Fetch and normalize the latest stable GitHub Release.
	 *
	 * GitHub's /releases/latest endpoint ignores drafts and prereleases. Results
	 * are cached so normal WordPress update checks do not consume unnecessary
	 * GitHub API requests.
	 *
	 * @return array<string, string>|null
	 */
	private static function latest_release(): ?array {
		$cached = get_site_transient( self::CACHE_KEY );

		if ( is_array( $cached ) && isset( $cached['version'], $cached['package'], $cached['html_url'], $cached['requires'], $cached['requires_php'] ) ) {
			return $cached;
		}

		if ( 'unavailable' === $cached ) {
			return null;
		}

		$data = json_decode( self::fetch( self::API_URL, 'application/vnd.github+json' ), true );

		if ( ! is_array( $data ) || empty( $data['tag_name'] ) || empty( $data['html_url'] ) || empty( $data['assets'] ) || ! is_array( $data['assets'] ) ) {
			set_site_transient( self::CACHE_KEY, 'unavailable', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$version = ltrim( sanitize_text_field( (string) $data['tag_name'] ), 'vV' );

		if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $version ) ) {
			set_site_transient( self::CACHE_KEY, 'unavailable', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$package = '';

		foreach ( $data['assets'] as $asset ) {
			if (
				is_array( $asset )
				&& self::ASSET_NAME === (string) ( $asset['name'] ?? '' )
				&& ! empty( $asset['browser_download_url'] )
			) {
				$package = esc_url_raw( (string) $asset['browser_download_url'] );
				break;
			}
		}

		if ( '' === $package ) {
			set_site_transient( self::CACHE_KEY, 'unavailable', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$requirements = self::release_requirements( (string) $data['tag_name'], $version );

		// WordPress's automatic updater skips its PHP check when an update does not state a requirement.
		if ( ! isset( $requirements['requires'], $requirements['requires_php'] ) ) {
			set_site_transient( self::CACHE_KEY, 'unavailable', 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$release = array_merge(
			array(
				'version'      => $version,
				'package'      => $package,
				'html_url'     => esc_url_raw( (string) $data['html_url'] ),
				'published_at' => sanitize_text_field( (string) ( $data['published_at'] ?? '' ) ),
			),
			$requirements
		);

		set_site_transient( self::CACHE_KEY, $release, HOUR_IN_SECONDS );

		return $release;
	}

	/**
	 * Read what the release itself requires, from the readme.txt at its tag.
	 *
	 * The installed copy knows only its own requirements. A file that cannot be read or belongs to
	 * another version gives none, and the release is then not offered.
	 *
	 * @return array<string, string> Any of requires, requires_php and tested.
	 */
	private static function release_requirements( string $tag, string $version ): array {
		$readme  = self::fetch( sprintf( self::README_URL, rawurlencode( $tag ) ), 'text/plain' );
		$headers = array();

		foreach (
			array(
				'stable'       => 'Stable tag',
				'requires'     => 'Requires at least',
				'requires_php' => 'Requires PHP',
				'tested'       => 'Tested up to',
			) as $key => $name
		) {
			if ( preg_match( '/^' . $name . ':[ \t]*(\d+(?:\.\d+){1,2})\s*$/m', $readme, $match ) ) {
				$headers[ $key ] = $match[1];
			}
		}

		if ( ( $headers['stable'] ?? '' ) !== $version ) {
			return array();
		}

		unset( $headers['stable'] );

		return $headers;
	}

	/**
	 * @param array<string, string> $release
	 * @return array<string, string>
	 */
	private static function offered_requirements( array $release ): array {
		$requirements = array_intersect_key(
			$release,
			array(
				'requires'     => '',
				'requires_php' => '',
				'tested'       => '',
			)
		);

		// "Tested up to: 7.2" covers 7.2.1, but WordPress compares the full version numbers.
		$wordpress = (string) get_bloginfo( 'version' );

		if ( isset( $requirements['tested'] ) && str_starts_with( $wordpress, $requirements['tested'] . '.' ) ) {
			$requirements['tested'] = $wordpress;
		}

		return $requirements;
	}

	/**
	 * @return string The response body, or an empty string if the request failed.
	 */
	private static function fetch( string $url, string $accept ): string {
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 8,
				'headers' => array(
					'Accept'     => $accept,
					'User-Agent' => 'Casoware-Commerce-Components/' . CWCOMP_VERSION,
				),
			)
		);

		return is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response )
			? ''
			: wp_remote_retrieve_body( $response );
	}
}
