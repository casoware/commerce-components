<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Admin;

/**
 * A table of all entries of a list setting, with one form control per entry.
 *
 * The controls alone are enough to use and save it. assets/settings.js adds the filter, range selection
 * and bulk changes, and shows the parts marked `hidden` here.
 */
final class SelectionTable {
	private const TOOLBAR_MINIMUM = 10;

	/**
	 * @param string                                                 $id      Element ID, used by the field label.
	 * @param string                                                 $name    Form field name of the setting.
	 * @param string                                                 $heading Column heading of the entries.
	 * @param array<int|string, array{label: string, note?: string}> $entries Entries by key.
	 * @param array<string, string>                                  $states  State labels by state, without "Off".
	 *                                                                        Empty for a list that is only on or off.
	 * @param array<int|string, string>                              $current State by entry key; a missing entry is off.
	 */
	public function render( string $id, string $name, string $heading, array $entries, array $states, array $current ): void {
		$off     = __( 'Off', 'casoware-commerce-components' );
		$options = array() === $states ? array( 'on' => __( 'Selected', 'casoware-commerce-components' ) ) : $states;
		$count   = array_count_values( $current );
		$is_long = count( $entries ) > self::TOOLBAR_MINIMUM;
		?>
		<div class="cwcomp-list" id="<?php echo esc_attr( $id ); ?>" role="group" aria-labelledby="<?php echo esc_attr( $id . '-label' ); ?>">
			<?php if ( $is_long ) : ?>
				<div class="cwcomp-list-tools" hidden>
					<input
						type="search"
						class="cwcomp-list-filter"
						placeholder="<?php esc_attr_e( 'Filter by name or code', 'casoware-commerce-components' ); ?>"
						aria-label="<?php esc_attr_e( 'Filter by name or code', 'casoware-commerce-components' ); ?>"
					/>
					<label><input type="checkbox" class="cwcomp-list-only" /> <?php esc_html_e( 'Show only selected', 'casoware-commerce-components' ); ?></label>
					<?php if ( array() !== $states ) : ?>
						<span class="cwcomp-list-bulk">
							<label>
								<?php /* translators: a menu with the states follows. The entries are those ticked in the table. */ ?>
								<?php esc_html_e( 'Set ticked to', 'casoware-commerce-components' ); ?>
								<select class="cwcomp-list-bulk-state">
									<?php foreach ( array( '' => $off ) + $states as $state => $label ) : ?>
										<option value="<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<button type="button" class="button cwcomp-list-apply" disabled><?php esc_html_e( 'Apply', 'casoware-commerce-components' ); ?> (<span class="cwcomp-list-ticked">0</span>)</button>
						</span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="cwcomp-list-scroll">
				<table class="widefat">
					<thead>
						<tr>
							<td class="cwcomp-list-tick"<?php echo array() === $states ? '' : ' hidden'; ?>>
								<?php if ( $is_long ) : ?>
									<input type="checkbox" class="cwcomp-list-all" hidden aria-label="<?php esc_attr_e( 'Tick all shown', 'casoware-commerce-components' ); ?>" />
								<?php endif; ?>
							</td>
							<th scope="col"><?php echo esc_html( $heading ); ?></th>
							<?php if ( array() !== $states ) : ?>
								<th scope="col"><?php esc_html_e( 'State', 'casoware-commerce-components' ); ?></th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $entries as $key => $entry ) : ?>
							<?php
							$key      = (string) $key;
							$entry_id = $id . '-' . sanitize_key( $key );
							$state    = $current[ $key ] ?? '';
							?>
							<tr data-search="<?php echo esc_attr( $entry['label'] . ' ' . $key ); ?>">
								<?php if ( array() === $states ) : ?>
									<td class="cwcomp-list-tick">
										<input
											type="checkbox"
											class="cwcomp-list-row cwcomp-list-state"
											id="<?php echo esc_attr( $entry_id ); ?>"
											name="<?php echo esc_attr( $name . '[]' ); ?>"
											value="<?php echo esc_attr( $key ); ?>"
											<?php checked( '' !== $state ); ?>
										/>
									</td>
								<?php else : ?>
									<td class="cwcomp-list-tick" hidden>
										<input type="checkbox" class="cwcomp-list-row" aria-label="<?php echo esc_attr( $entry['label'] ); ?>" />
									</td>
								<?php endif; ?>
								<th scope="row">
									<label for="<?php echo esc_attr( $entry_id ); ?>"><?php echo esc_html( $entry['label'] ); ?></label>
									<?php if ( isset( $entry['note'] ) ) : ?>
										<span class="cwcomp-list-note"><?php echo esc_html( $entry['note'] ); ?></span>
									<?php endif; ?>
								</th>
								<?php if ( array() !== $states ) : ?>
									<td>
										<select class="cwcomp-list-state" id="<?php echo esc_attr( $entry_id ); ?>" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>">
											<?php foreach ( array( '' => $off ) + $states as $option => $label ) : ?>
												<option value="<?php echo esc_attr( $option ); ?>"<?php selected( $option, $state ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<p class="cwcomp-list-counts" aria-live="polite"<?php echo $is_long ? '' : ' hidden'; ?>>
				<?php foreach ( $options as $state => $label ) : ?>
					<span><?php echo esc_html( $label ); ?>: <strong data-state="<?php echo esc_attr( $state ); ?>"><?php echo esc_html( (string) ( $count[ $state ] ?? 0 ) ); ?></strong></span>
				<?php endforeach; ?>
				<span><?php echo esc_html( $off ); ?>: <strong data-state=""><?php echo esc_html( (string) ( count( $entries ) - count( $current ) ) ); ?></strong></span>
			</p>
		</div>
		<?php
	}
}
