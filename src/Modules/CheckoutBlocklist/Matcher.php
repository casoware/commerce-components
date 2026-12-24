<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Modules\CheckoutBlocklist;

final class Matcher {
	private Normalizer $normalizer;

	public function __construct( ?Normalizer $normalizer = null ) {
		$this->normalizer = $normalizer ?? new Normalizer();
	}

	/**
	 * @param array<string, mixed> $checkout
	 * @param array<string, mixed> $settings
	 * @return array{type: string, rule: string, value: string}|null
	 */
	public function match( array $checkout, array $settings ): ?array {
		$alias_domains = array_values(
			array_filter(
				array_map( array( $this->normalizer, 'domain' ), $this->rules( $settings['email_alias_domains'] ?? '' ) )
			)
		);
		$email_match   = $this->match_email(
			$checkout['email'] ?? '',
			$settings['blocked_emails'] ?? '',
			$alias_domains
		);

		if ( null !== $email_match ) {
			return array(
				'type'  => 'email',
				'rule'  => $email_match,
				'value' => $this->display_value( $checkout['email'] ?? '' ),
			);
		}

		foreach ( is_array( $checkout['phones'] ?? null ) ? $checkout['phones'] : array() as $phone ) {
			$phone_match = $this->match_phone( $phone, $settings['blocked_phones'] ?? '' );

			if ( null !== $phone_match ) {
				return array(
					'type'  => 'phone',
					'rule'  => $phone_match,
					'value' => $this->display_value( $phone ),
				);
			}
		}

		$name_match = $this->match_phrases(
			is_array( $checkout['names'] ?? null ) ? $checkout['names'] : array(),
			$settings['blocked_names'] ?? '',
			false
		);

		if ( null !== $name_match ) {
			return array(
				'type'  => 'name',
				'rule'  => $name_match,
				'value' => $this->display_value( $checkout['names'] ?? array() ),
			);
		}

		$address_match = $this->match_phrases(
			is_array( $checkout['addresses'] ?? null ) ? $checkout['addresses'] : array(),
			$settings['blocked_addresses'] ?? '',
			true
		);

		if ( null !== $address_match ) {
			return array(
				'type'  => 'address',
				'rule'  => $address_match,
				'value' => $this->display_value( $checkout['addresses'] ?? array() ),
			);
		}

		$ip_match = $this->match_ip( $checkout['ip'] ?? '', $settings['blocked_ips'] ?? '' );

		return null === $ip_match
			? null
			: array(
				'type'  => 'ip',
				'rule'  => $ip_match,
				'value' => $this->display_value( $checkout['ip'] ?? '' ),
			);
	}

	/**
	 * @param array<int, string> $alias_domains
	 */
	private function match_email( mixed $value, mixed $rules, array $alias_domains ): ?string {
		$email = $this->normalizer->email( $value, $alias_domains );

		if ( '' === $email ) {
			return null;
		}

		$domain = substr( (string) strrchr( $email, '@' ), 1 );

		foreach ( $this->rules( $rules ) as $rule ) {
			if ( str_starts_with( $rule, '@' ) ) {
				$rule_domain = $this->normalizer->domain( substr( $rule, 1 ) );

				if ( in_array( $rule_domain, $alias_domains, true ) && 'googlemail.com' === $rule_domain ) {
					$rule_domain = 'gmail.com';
				}

				if ( '' !== $rule_domain && $domain === $rule_domain ) {
					return $rule;
				}

				continue;
			}

			if ( str_starts_with( $rule, '.' ) ) {
				$suffix = $this->normalizer->domain( substr( $rule, 1 ) );

				if ( in_array( $suffix, $alias_domains, true ) && 'googlemail.com' === $suffix ) {
					$suffix = 'gmail.com';
				}

				if ( '' !== $suffix && ( $domain === $suffix || str_ends_with( $domain, '.' . $suffix ) ) ) {
					return $rule;
				}

				continue;
			}

			if ( $email === $this->normalizer->email( $rule, $alias_domains ) ) {
				return $rule;
			}
		}

		return null;
	}

	private function match_phone( mixed $value, mixed $rules ): ?string {
		$phone = $this->normalizer->phone( $value );

		if ( '' === $phone ) {
			return null;
		}

		foreach ( $this->rules( $rules ) as $rule ) {
			$normalized_rule = $this->normalizer->phone( $rule );

			if ( '' === $normalized_rule ) {
				continue;
			}

			if ( $phone === $normalized_rule ) {
				return $rule;
			}

			if (
				strlen( $phone ) >= 8
				&&
				strlen( $normalized_rule ) >= 8
				&& ( str_ends_with( $phone, $normalized_rule ) || str_ends_with( $normalized_rule, $phone ) )
			) {
				return $rule;
			}
		}

		return null;
	}

	/**
	 * @param array<int, mixed> $values
	 */
	private function match_phrases( array $values, mixed $rules, bool $address ): ?string {
		$haystacks = array();

		foreach ( $values as $value ) {
			$normalized = $address ? $this->normalizer->address( $value ) : $this->normalizer->text( $value );

			if ( '' !== $normalized ) {
				$haystacks[] = ' ' . $normalized . ' ';
			}
		}

		foreach ( $this->rules( $rules ) as $rule ) {
			$needle = $address ? $this->normalizer->address( $rule ) : $this->normalizer->text( $rule );

			if ( '' === $needle ) {
				continue;
			}

			foreach ( $haystacks as $haystack ) {
				if ( str_contains( $haystack, ' ' . $needle . ' ' ) ) {
					return $rule;
				}
			}
		}

		return null;
	}

	private function match_ip( mixed $value, mixed $rules ): ?string {
		$ip = is_scalar( $value ) ? trim( (string) $value ) : '';

		if ( false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return null;
		}

		foreach ( $this->rules( $rules ) as $rule ) {
			if ( str_contains( $rule, '/' ) ? $this->ip_in_cidr( $ip, $rule ) : $this->same_ip( $ip, $rule ) ) {
				return $rule;
			}
		}

		return null;
	}

	/**
	 * Compare in binary form, because one IPv6 address has several spellings.
	 */
	private function same_ip( string $ip, string $rule ): bool {
		return false !== filter_var( $rule, FILTER_VALIDATE_IP ) && inet_pton( $ip ) === inet_pton( $rule );
	}

	private function ip_in_cidr( string $ip, string $cidr ): bool {
		$parts = explode( '/', $cidr, 2 );

		if ( 2 !== count( $parts ) || false === filter_var( $parts[0], FILTER_VALIDATE_IP ) || ! preg_match( '/^\d+$/D', $parts[1] ) ) {
			return false;
		}

		$address = inet_pton( $ip );
		$network = inet_pton( $parts[0] );

		if ( false === $address || false === $network || strlen( $address ) !== strlen( $network ) ) {
			return false;
		}

		$prefix = (int) $parts[1];
		$bits   = 8 * strlen( $address );

		if ( $prefix < 0 || $prefix > $bits ) {
			return false;
		}

		$bytes = intdiv( $prefix, 8 );
		$rest  = $prefix % 8;

		if ( $bytes > 0 && substr( $address, 0, $bytes ) !== substr( $network, 0, $bytes ) ) {
			return false;
		}

		if ( 0 === $rest ) {
			return true;
		}

		$mask = ( 0xff << ( 8 - $rest ) ) & 0xff;

		return ( ord( $address[ $bytes ] ) & $mask ) === ( ord( $network[ $bytes ] ) & $mask );
	}

	/**
	 * @return array<int, string>
	 */
	private function rules( mixed $value ): array {
		$value = is_scalar( $value ) ? (string) $value : '';
		$lines = preg_split( '/\r\n|\r|\n/', $value );

		if ( ! is_array( $lines ) ) {
			return array();
		}

		return array_values(
			array_filter(
				array_map( 'trim', $lines ),
				static fn ( string $line ): bool => '' !== $line && ! str_starts_with( $line, '#' )
			)
		);
	}

	private function display_value( mixed $value ): string {
		if ( is_array( $value ) ) {
			$values = array();

			foreach ( $value as $item ) {
				if ( is_scalar( $item ) && '' !== trim( (string) $item ) ) {
					$values[] = trim( (string) $item );
				}
			}

			return implode( ' / ', array_values( array_unique( $values ) ) );
		}

		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
