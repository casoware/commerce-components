<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Modules\ShippingAddressCharacters;

/**
 * Decides whether a text contains only characters that shipping labels can print.
 */
final class CharacterMatcher {
	/**
	 * ASCII letters, digits, the plain space, and punctuation used in real addresses.
	 */
	private const BASIC = 'A-Za-z0-9 .,\'"\-\/#&():;+@!%';

	/**
	 * Every letter in Latin-1 Supplement, Latin Extended-A and Latin Extended-B.
	 */
	private const ACCENTED = '\x{00AA}\x{00BA}\x{00C0}-\x{00D6}\x{00D8}-\x{00F6}\x{00F8}-\x{024F}';

	/**
	 * The single and double quotation marks ‘ ’ “ ” that phones type instead of straight ones.
	 */
	private const CURLY_QUOTES = '\x{2018}\x{2019}\x{201C}\x{201D}';

	public function is_printable( string $value, bool $allow_accented, bool $allow_curly_quotes ): bool {
		$allowed = self::BASIC . ( $allow_accented ? self::ACCENTED : '' ) . ( $allow_curly_quotes ? self::CURLY_QUOTES : '' );

		// Invalid UTF-8 makes preg_match() return false, which counts as not printable.
		return 1 === preg_match( '/\A[' . $allowed . ']*\z/u', $value );
	}
}
