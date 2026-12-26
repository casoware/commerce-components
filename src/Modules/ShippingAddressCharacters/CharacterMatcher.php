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
		// Invalid UTF-8 makes preg_match() return false, which counts as not printable.
		return 1 === preg_match( '/\A[' . $this->allowed( $allow_accented, $allow_curly_quotes ) . ']*\z/u', $value );
	}

	/**
	 * The characters of a text that are not printable, each once.
	 *
	 * @return array<int, string>
	 */
	public function rejected( string $value, bool $allow_accented, bool $allow_curly_quotes ): array {
		preg_match_all( '/[^' . $this->allowed( $allow_accented, $allow_curly_quotes ) . ']/u', mb_scrub( $value, 'UTF-8' ), $matches );

		return array_values( array_unique( $matches[0] ) );
	}

	/**
	 * Matches one character that is not printable, as a JavaScript pattern for the `u` flag.
	 */
	public function javascript_pattern( bool $allow_accented, bool $allow_curly_quotes ): string {
		return '[^' . str_replace( '\x{', '\u{', $this->allowed( $allow_accented, $allow_curly_quotes ) ) . ']';
	}

	private function allowed( bool $allow_accented, bool $allow_curly_quotes ): string {
		return self::BASIC . ( $allow_accented ? self::ACCENTED : '' ) . ( $allow_curly_quotes ? self::CURLY_QUOTES : '' );
	}
}
