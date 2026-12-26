<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Settings;

/**
 * Who receives an email: a stored list of `administrators`, user IDs, and email addresses.
 *
 * Addresses come from version 0.4.0 and earlier, where the setting was a text box. One that belongs to a
 * user who can be chosen counts as that user.
 */
final class Recipients {
	public const ADMINISTRATORS = 'administrators';

	private const ROLES = array( 'administrator', 'shop_manager' );

	/**
	 * Runs before `init`, so users are not looked up here.
	 *
	 * @param mixed $value  A string is the content of the former text box or, when saving, an empty list.
	 * @return array<int, string>
	 */
	public function normalize( mixed $value, bool $saving ): array {
		$candidates = is_array( $value ) ? $value : preg_split( '/[\s,;]+/', is_string( $value ) ? $value : '' );
		$recipients = array();

		foreach ( $candidates as $candidate ) {
			$candidate = is_scalar( $candidate ) ? (string) $candidate : '';

			if ( self::ADMINISTRATORS === $candidate || ctype_digit( $candidate ) ) {
				$recipients[] = $candidate;
			} elseif ( is_email( sanitize_email( $candidate ) ) ) {
				$recipients[] = sanitize_email( $candidate );
			}
		}

		if ( array() === $recipients ) {
			// An empty text box meant the administration address, which need not belong to a user.
			return is_string( $value ) && ! $saving
				? array_filter( array( self::ADMINISTRATORS, sanitize_email( (string) get_option( 'admin_email', '' ) ) ) )
				: array( self::ADMINISTRATORS );
		}

		return array_values( array_unique( $recipients ) );
	}

	/**
	 * The users who can be chosen, by ID.
	 *
	 * @return array<int, \WP_User>
	 */
	public function users(): array {
		$users = get_users(
			array(
				'role__in' => self::ROLES,
				'orderby'  => 'display_name',
			)
		);

		return array_combine( array_map( static fn ( \WP_User $user ): int => $user->ID, $users ), $users );
	}

	/**
	 * Replaces every address that belongs to one of the given users by the ID of that user.
	 *
	 * @param array<int, string>   $recipients
	 * @param array<int, \WP_User> $users
	 * @return array<int, string>
	 */
	public function match_users( array $recipients, array $users ): array {
		$ids = array();

		foreach ( $users as $id => $user ) {
			$ids[ strtolower( $user->user_email ) ] = (string) $id;
		}

		return array_values( array_unique( array_map( static fn ( string $recipient ): string => $ids[ strtolower( $recipient ) ] ?? $recipient, $recipients ) ) );
	}

	/**
	 * A user who was deleted or lost the role receives nothing. If nobody is left, all administrators do.
	 *
	 * @param array<int, string> $recipients
	 * @return array<int, string>
	 */
	public function addresses( array $recipients ): array {
		$users          = $this->users();
		$administrators = array();
		$addresses      = array();

		foreach ( $users as $user ) {
			if ( in_array( 'administrator', $user->roles, true ) ) {
				$administrators[] = $user->user_email;
			}
		}

		foreach ( $recipients as $recipient ) {
			if ( self::ADMINISTRATORS === $recipient ) {
				$addresses = array_merge( $addresses, $administrators );
			} elseif ( ! ctype_digit( $recipient ) ) {
				$addresses[] = $recipient;
			} elseif ( isset( $users[ (int) $recipient ] ) ) {
				$addresses[] = $users[ (int) $recipient ]->user_email;
			}
		}

		$addresses = array_filter( array() === $addresses ? $administrators : $addresses );

		if ( array() === $addresses ) {
			$addresses = array_filter( array( (string) get_option( 'admin_email', '' ) ) );
		}

		// Keyed by the lower-case address, so the same mailbox is used once.
		return array_values( array_combine( array_map( 'strtolower', $addresses ), $addresses ) );
	}
}
