<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Admin;

use Casoware\CommerceComponents\ModuleRegistry;
use Casoware\CommerceComponents\Settings\Settings;

final class SettingsPage {
	private const PAGE_SLUG = 'casoware-commerce-components';

	private const MENU_SLUG = 'casoware';

	/**
	 * The Casoware symbol in one color.
	 */
	private const MENU_ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><path fill="black" fill-rule="evenodd" d="M18.5 0H81.5A18.5 18.5 0 0 1 100 18.5V81.5A18.5 18.5 0 0 1 81.5 100H18.5A18.5 18.5 0 0 1 0 81.5V18.5A18.5 18.5 0 0 1 18.5 0ZM18.5 9H81.5A9.5 9.5 0 0 1 91 18.5V81.5A9.5 9.5 0 0 1 81.5 91H18.5A9.5 9.5 0 0 1 9 81.5V18.5A9.5 9.5 0 0 1 18.5 9Z"/><path fill="black" d="M8 45H23V55H8ZM45 77H55V92H45ZM69.80 30.20A28 28 0 1 0 69.80 69.80L58.49 58.49A12 12 0 1 1 58.49 41.51Z"/></svg>';

	private const DOCS_URL = 'https://casoware.github.io/commerce-components/';

	private ModuleRegistry $registry;

	private Settings $settings;

	public function __construct( ModuleRegistry $registry, Settings $settings ) {
		$this->registry = $registry;
		$this->settings = $settings;
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_shared_menu' ), 9 );
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CWCOMP_FILE ), array( $this, 'add_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_row_meta' ), 10, 2 );
	}

	/**
	 * @param array<int|string, string> $links
	 * @return array<int|string, string>
	 */
	public function add_action_links( array $links ): array {
		$link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Settings', 'casoware-commerce-components' )
		);

		return array_merge( array( 'settings' => $link ), $links );
	}

	/**
	 * @param array<int|string, string> $links
	 * @return array<int|string, string>
	 */
	public function add_row_meta( array $links, string $plugin_file ): array {
		if ( plugin_basename( CWCOMP_FILE ) !== $plugin_file ) {
			return $links;
		}

		$links[] = sprintf(
			'<a href="%s" aria-label="%s">%s</a>',
			esc_url( self::DOCS_URL ),
			esc_attr__( 'View documentation for Casoware Commerce Components', 'casoware-commerce-components' ),
			esc_html__( 'Docs', 'casoware-commerce-components' )
		);

		return $links;
	}

	/**
	 * The Casoware plugins share one top-level menu. Whichever loads first adds it.
	 */
	public function add_shared_menu(): void {
		if ( isset( $GLOBALS['admin_page_hooks'][ self::MENU_SLUG ] ) ) {
			return;
		}

		add_menu_page(
			'Casoware',
			'Casoware',
			'manage_woocommerce', // phpcs:ignore WordPress.WP.Capabilities.Unknown -- Added by WooCommerce.
			self::MENU_SLUG,
			'',
			'data:image/svg+xml;base64,' . base64_encode( self::MENU_ICON ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress colors only base64 icons.
			'55.4' // Directly above WooCommerce.
		);
	}

	public function add_menu(): void {
		add_submenu_page(
			self::MENU_SLUG,
			__( 'Casoware Commerce Components', 'casoware-commerce-components' ),
			__( 'Commerce Components', 'casoware-commerce-components' ),
			$this->capability(),
			self::PAGE_SLUG,
			array( $this, 'render' ),
			1
		);

		// WordPress repeats the top-level item as its own first child.
		remove_submenu_page( self::MENU_SLUG, self::MENU_SLUG );
	}

	public function render(): void {
		if ( ! current_user_can( $this->capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Casoware Commerce Components.', 'casoware-commerce-components' ) );
		}

		$countries = $this->settings->available_countries();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Casoware Commerce Components', 'casoware-commerce-components' ); ?></h1>
			<p><?php esc_html_e( 'Checkout and order components for WooCommerce. Each one is switched on and configured separately.', 'casoware-commerce-components' ); ?></p>
			<?php settings_errors(); // WordPress prints the save notice by itself only on pages under Settings. ?>

			<form action="options.php" method="post">
				<?php settings_fields( Settings::OPTION_GROUP ); ?>

				<?php foreach ( $this->registry->all() as $module ) : ?>
					<?php
					$module_id       = $module->id();
					$module_settings = $this->settings->module_settings( $module_id );
					$module_enabled  = $this->settings->module_enabled( $module_id );
					?>
					<div class="cwcomp-module">
						<h2><?php echo esc_html( $module->name() ); ?></h2>
						<p><?php echo esc_html( $module->description() ); ?></p>

						<p>
							<input
								type="hidden"
								name="<?php echo esc_attr( Settings::OPTION_NAME . '[modules][' . $module_id . ']' ); ?>"
								value="0"
							/>
							<label>
								<input
									type="checkbox"
									name="<?php echo esc_attr( Settings::OPTION_NAME . '[modules][' . $module_id . ']' ); ?>"
									value="1"
									<?php checked( $module_enabled ); ?>
								/>
								<?php esc_html_e( 'Enabled', 'casoware-commerce-components' ); ?>
							</label>
						</p>

						<?php if ( ! empty( $module->settings_fields() ) ) : ?>
							<table class="form-table" role="presentation">
								<tbody>
									<?php foreach ( $module->settings_fields() as $key => $field ) : ?>
										<?php $this->render_field( $module_id, (string) $key, $field, $module_settings, $countries ); ?>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * @param array<string, mixed> $field
	 * @param array<string, mixed> $module_settings
	 * @param array<string, string> $countries
	 */
	private function render_field(
		string $module_id,
		string $key,
		array $field,
		array $module_settings,
		array $countries
	): void {
		$type        = (string) ( $field['type'] ?? 'text' );
		$label       = isset( $field['label'] ) ? $field['label']() : $key;
		$description = isset( $field['description'] ) ? $field['description']() : '';
		$value       = $module_settings[ $key ] ?? ( $field['default'] ?? '' );
		$name        = Settings::OPTION_NAME . '[settings][' . $module_id . '][' . $key . ']';
		$id          = 'cwcomp-' . sanitize_key( $module_id . '-' . $key );
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<?php if ( 'country_multi_select' === $type ) : ?>
					<?php $this->render_country_field( $id, $name, $value, $countries ); ?>
				<?php elseif ( 'textarea' === $type ) : ?>
					<textarea
						class="large-text code"
						rows="<?php echo esc_attr( (string) ( $field['rows'] ?? 6 ) ); ?>"
						id="<?php echo esc_attr( $id ); ?>"
						name="<?php echo esc_attr( $name ); ?>"
					><?php echo esc_textarea( is_scalar( $value ) ? (string) $value : '' ); ?></textarea>
				<?php elseif ( 'checkbox' === $type ) : ?>
					<input
						type="hidden"
						name="<?php echo esc_attr( $name ); ?>"
						value="0"
					/>
					<input
						type="checkbox"
						id="<?php echo esc_attr( $id ); ?>"
						name="<?php echo esc_attr( $name ); ?>"
						value="1"
						<?php checked( (bool) $value ); ?>
					/>
				<?php elseif ( 'number' === $type ) : ?>
					<input
						class="small-text"
						type="number"
						id="<?php echo esc_attr( $id ); ?>"
						name="<?php echo esc_attr( $name ); ?>"
						value="<?php echo esc_attr( (string) $value ); ?>"
						<?php
						if ( isset( $field['min'] ) ) :
							?>
							min="<?php echo esc_attr( (string) $field['min'] ); ?>"<?php endif; ?>
						<?php
						if ( isset( $field['max'] ) ) :
							?>
							max="<?php echo esc_attr( (string) $field['max'] ); ?>"<?php endif; ?>
					/>
				<?php else : ?>
					<input
						class="<?php echo esc_attr( ! empty( $field['wide'] ) ? 'large-text' : 'regular-text' ); ?>"
						type="text"
						id="<?php echo esc_attr( $id ); ?>"
						name="<?php echo esc_attr( $name ); ?>"
						value="<?php echo esc_attr( (string) $value ); ?>"
					/>
				<?php endif; ?>

				<?php if ( '' !== $description ) : ?>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * @param mixed $value
	 * @param array<string, string> $countries
	 */
	private function render_country_field( string $id, string $name, mixed $value, array $countries ): void {
		$selected = is_array( $value ) ? array_map( 'strval', $value ) : array();

		printf(
			'<input type="hidden" name="%s[]" value="" />',
			esc_attr( $name )
		);

		if ( empty( $countries ) ) {
			foreach ( $selected as $country ) {
				printf(
					'<input type="hidden" name="%s[]" value="%s" />',
					esc_attr( $name ),
					esc_attr( $country )
				);
			}

			printf( '<p class="description">%s</p>', esc_html__( 'WooCommerce country data is unavailable until WooCommerce is active.', 'casoware-commerce-components' ) );
			return;
		}

		printf(
			'<select multiple size="8" id="%s" name="%s[]">',
			esc_attr( $id ),
			esc_attr( $name )
		);

		foreach ( $countries as $code => $country ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $code ),
				selected( in_array( $code, $selected, true ), true, false ),
				esc_html( $country )
			);
		}

		echo '</select>';

		// A multiple select shows only a few rows at a time.
		printf(
			'<p>%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: comma-separated country names. */
					__( 'Selected: %s', 'casoware-commerce-components' ),
					implode( ', ', array_intersect_key( $countries, array_flip( $selected ) ) )
				)
			)
		);
	}

	private function capability(): string {
		return $this->settings->required_capability();
	}
}
