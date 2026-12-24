<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Modules\CheckoutBlocklist;

final class Normalizer {
	/**
	 * @var array<string, string>
	 */
	private const ADDRESS_TOKENS = array(
		'apartment'  => 'apt',
		'avenue'     => 'ave',
		'boulevard'  => 'blvd',
		'circle'     => 'cir',
		'court'      => 'ct',
		'drive'      => 'dr',
		'east'       => 'e',
		'expressway' => 'expy',
		'highway'    => 'hwy',
		'lane'       => 'ln',
		'north'      => 'n',
		'northeast'  => 'ne',
		'northwest'  => 'nw',
		'parkway'    => 'pkwy',
		'place'      => 'pl',
		'road'       => 'rd',
		'route'      => 'rte',
		'south'      => 's',
		'southeast'  => 'se',
		'southwest'  => 'sw',
		'square'     => 'sq',
		'street'     => 'st',
		'suite'      => 'ste',
		'terrace'    => 'ter',
		'trail'      => 'trl',
		'turnpike'   => 'tpke',
		'west'       => 'w',
	);

	/**
	 * @param array<int, string> $alias_domains
	 */
	public function email( mixed $value, array $alias_domains ): string {
		$email = is_scalar( $value ) ? trim( (string) $value ) : '';

		if ( function_exists( 'sanitize_email' ) ) {
			$email = (string) sanitize_email( $email );
		}

		$email = strtolower( $email );
		$at    = strrpos( $email, '@' );

		if ( false === $at || 0 === $at || strlen( $email ) - 1 === $at ) {
			return '';
		}

		$local  = substr( $email, 0, $at );
		$domain = $this->domain( substr( $email, $at + 1 ) );

		if ( '' === $domain ) {
			return '';
		}

		$aliases = array_fill_keys( array_map( array( $this, 'domain' ), $alias_domains ), true );

		if ( isset( $aliases[ $domain ] ) ) {
			$plus = strpos( $local, '+' );

			if ( false !== $plus ) {
				$local = substr( $local, 0, $plus );
			}

			$local = str_replace( '.', '', $local );

			if ( in_array( $domain, array( 'gmail.com', 'googlemail.com' ), true ) ) {
				$domain = 'gmail.com';
			}
		}

		return '' === $local ? '' : $local . '@' . $domain;
	}

	public function domain( mixed $value ): string {
		$domain = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
		$domain = ltrim( $domain, '@' );
		$domain = rtrim( $domain, '.' );

		if ( function_exists( 'idn_to_ascii' ) && '' !== $domain ) {
			$ascii = idn_to_ascii( $domain );

			if ( is_string( $ascii ) ) {
				$domain = strtolower( $ascii );
			}
		}

		return preg_match( '/^[a-z0-9.-]+$/', $domain ) ? $domain : '';
	}

	public function address( mixed $value ): string {
		$normalized = $this->text( $value );

		if ( '' === $normalized ) {
			return '';
		}

		$tokens = explode( ' ', $normalized );

		foreach ( $tokens as $index => $token ) {
			$tokens[ $index ] = self::ADDRESS_TOKENS[ $token ] ?? $token;
		}

		return implode( ' ', $tokens );
	}

	public function text( mixed $value ): string {
		$value = wp_strip_all_tags( is_scalar( $value ) ? (string) $value : '' );
		$value = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		if ( function_exists( 'remove_accents' ) ) {
			$value = remove_accents( $value );
		}

		$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value, 'UTF-8' ) : strtolower( $value );
		$value = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $value );

		return trim( preg_replace( '/\s+/', ' ', is_string( $value ) ? $value : '' ) ?? '' );
	}

	public function phone( mixed $value ): string {
		$value = is_scalar( $value ) ? (string) $value : '';

		return (string) preg_replace( '/\D+/', '', $value );
	}
}
