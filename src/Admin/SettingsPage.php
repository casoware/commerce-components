<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Admin;

use Casoware\CommerceComponents\Contracts\ModuleInterface;
use Casoware\CommerceComponents\ModuleRegistry;
use Casoware\CommerceComponents\Settings\Recipients;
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

	private string $hook_suffix = '';

	public function __construct( ModuleRegistry $registry, Settings $settings ) {
		$this->registry = $registry;
		$this->settings = $settings;
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_shared_menu' ), 9 );
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_menu', array( $this, 'remove_empty_shared_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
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
		$this->hook_suffix = (string) add_submenu_page(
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

	/**
	 * A user who can open none of the entries sees no shared menu.
	 */
	public function remove_empty_shared_menu(): void {
		if ( empty( $GLOBALS['submenu'][ self::MENU_SLUG ] ) ) {
			remove_menu_page( self::MENU_SLUG );
		}
	}

	public function enqueue_assets( string $hook_suffix ): void {
		if ( $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'cwcomp-settings', plugins_url( 'assets/settings.css', CWCOMP_FILE ), array(), CWCOMP_VERSION );
		wp_enqueue_script( 'cwcomp-settings', plugins_url( 'assets/settings.js', CWCOMP_FILE ), array(), CWCOMP_VERSION, array( 'in_footer' => true ) );
	}

	public function render(): void {
		if ( ! current_user_can( $this->capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Casoware Commerce Components.', 'casoware-commerce-components' ) );
		}

		$current = $this->current_module();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Casoware Commerce Components', 'casoware-commerce-components' ); ?></h1>
			<?php settings_errors(); // WordPress prints the save notice by itself only on pages under Settings. ?>

			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Components', 'casoware-commerce-components' ); ?>">
				<?php foreach ( $this->registry->all() as $module ) : ?>
					<?php $enabled = $this->settings->module_enabled( $module->id() ); ?>
					<a
						class="nav-tab<?php echo $module === $current ? ' nav-tab-active' : ''; ?>"
						href="<?php echo esc_url( $this->tab_url( $module->id() ) ); ?>"
						<?php echo $module === $current ? 'aria-current="page"' : ''; ?>
					>
						<?php echo esc_html( $module->name() ); ?>
						<span class="cwcomp-state<?php echo $enabled ? ' cwcomp-state-on' : ''; ?>"><?php echo $enabled ? esc_html__( 'On', 'casoware-commerce-components' ) : esc_html__( 'Off', 'casoware-commerce-components' ); ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php $this->render_module( $current ); ?>
		</div>
		<?php
	}

	/**
	 * The form holds one module. Settings::sanitize() keeps the stored values of the others.
	 */
	private function render_module( ModuleInterface $module ): void {
		$module_id       = $module->id();
		$module_settings = $this->settings->module_settings( $module_id );
		$countries       = $this->settings->available_countries();
		$enabled_name    = Settings::OPTION_NAME . '[modules][' . $module_id . ']';
		?>
		<form class="cwcomp-module" action="options.php" method="post">
			<?php settings_fields( Settings::OPTION_GROUP ); ?>

			<div class="cwcomp-heading">
				<h2><?php echo esc_html( $module->name() ); ?></h2>
				<input type="hidden" name="<?php echo esc_attr( $enabled_name ); ?>" value="0" />
				<label class="cwcomp-toggle">
					<input
						type="checkbox"
						role="switch"
						name="<?php echo esc_attr( $enabled_name ); ?>"
						value="1"
						<?php checked( $this->settings->module_enabled( $module_id ) ); ?>
					/>
					<?php esc_html_e( 'Enabled', 'casoware-commerce-components' ); ?>
				</label>
			</div>
			<p><?php echo esc_html( $module->description() ); ?></p>

			<table class="form-table cwcomp-settings" role="presentation">
				<tbody>
					<?php foreach ( $module->settings_fields() as $key => $field ) : ?>
						<?php if ( empty( $field['shown_in'] ) ) : ?>
							<?php $this->render_field( $module_id, (string) $key, $field, $module_settings, $countries ); ?>
						<?php endif; ?>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php submit_button(); ?>
		</form>
		<?php
	}

	private function current_module(): ModuleInterface {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only chooses which tab to show.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		return $this->registry->get( $tab ) ?? $this->registry->all()[0];
	}

	private function tab_url( string $module_id ): string {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=' . $module_id );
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
			<th scope="row">
				<?php if ( in_array( $type, array( 'country_list', 'recipients' ), true ) ) : ?>
					<span id="<?php echo esc_attr( $id . '-label' ); ?>"><?php echo esc_html( $label ); ?></span>
				<?php else : ?>
					<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
				<?php endif; ?>
			</th>
			<td>
				<?php if ( 'country_list' === $type ) : ?>
					<?php $this->render_country_list( $id, $name, $key, $field, $module_settings, $countries ); ?>
				<?php elseif ( 'recipients' === $type ) : ?>
					<?php $this->render_recipients( $id, $name, $value ); ?>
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
	 * A field with `states` also shows the lists named there: a country is on one of them or on none.
	 *
	 * @param array<string, mixed> $field
	 * @param array<string, mixed> $module_settings
	 * @param array<string, string> $countries
	 */
	private function render_country_list( string $id, string $name, string $key, array $field, array $module_settings, array $countries ): void {
		$states  = array_map( static fn ( \Closure $label ): string => $label(), $field['states'] ?? array() );
		$current = array();

		foreach ( array() === $states ? array( 'on' => $key ) : array_combine( array_keys( $states ), array_keys( $states ) ) as $state => $list ) {
			$current += array_fill_keys( $module_settings[ $list ], $state );
		}

		// Without this, a form in which nothing is selected would not contain the setting at all.
		printf( '<input type="hidden" name="%s" value="" />', esc_attr( $name ) );

		if ( empty( $countries ) ) {
			foreach ( $current as $country => $state ) {
				printf(
					'<input type="hidden" name="%s" value="%s" />',
					esc_attr( $name . ( array() === $states ? '[]' : '[' . $country . ']' ) ),
					esc_attr( array() === $states ? $country : $state )
				);
			}

			printf( '<p class="description">%s</p>', esc_html__( 'WooCommerce country data is unavailable until WooCommerce is active.', 'casoware-commerce-components' ) );
			return;
		}

		( new SelectionTable() )->render(
			$id,
			$name,
			__( 'Country', 'casoware-commerce-components' ),
			array_map( static fn ( string $country ): array => array( 'label' => html_entity_decode( $country ) ), $countries ),
			$states,
			array_intersect_key( $current, $countries )
		);
	}

	/**
	 * @param array<int, string> $value
	 */
	private function render_recipients( string $id, string $name, array $value ): void {
		$recipients = new Recipients();
		$users      = $recipients->users();
		$selected   = $recipients->match_users( $value, $users );
		$entries    = array(
			Recipients::ADMINISTRATORS => array(
				'label' => __( 'All administrators', 'casoware-commerce-components' ),
				'note'  => __( 'Including those added later', 'casoware-commerce-components' ),
			),
		);

		foreach ( $users as $user_id => $user ) {
			$role                         = in_array( 'administrator', $user->roles, true )
				? __( 'Administrator', 'casoware-commerce-components' )
				: __( 'Shop manager', 'casoware-commerce-components' );
			$entries[ (string) $user_id ] = array(
				'label' => $user->display_name,
				'note'  => $role . ', ' . $user->user_email,
			);
		}

		foreach ( $selected as $recipient ) {
			if ( is_email( $recipient ) ) {
				$entries[ $recipient ] = array(
					'label' => $recipient,
					'note'  => __( 'Other address', 'casoware-commerce-components' ),
				);
			}
		}

		// Without this, a form in which nobody is selected would not contain the setting at all.
		printf( '<input type="hidden" name="%s" value="" />', esc_attr( $name ) );

		( new SelectionTable() )->render(
			$id,
			$name,
			__( 'Recipient', 'casoware-commerce-components' ),
			$entries,
			array(),
			array_intersect_key( array_fill_keys( $selected, 'on' ), $entries )
		);
	}

	private function capability(): string {
		return $this->settings->required_capability();
	}
}
