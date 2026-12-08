<?php

require_once __DIR__ . '/phone_country_codes.php';

/**
 * Immutable Canonical record of customer identity data with provider-owned adapters.
 *
 * All provider adapters execute strictly in the order: normalize -> validate -> hash,
 * omitting any field that is empty or fails validation.
 */
final class Fupi_User_Identity {

	/**
	 * Countries whose closed numbering plans keep a leading zero in E.164 format.
	 *
	 * @var array<string, bool>
	 */
	private const LEADING_ZERO_DIAL_CODES = array(
		'39'  => true, // Italy
		'225' => true, // Cote d'Ivoire
		'241' => true, // Gabon
		'242' => true, // Congo
		'378' => true, // San Marino
		'379' => true, // Vatican City
	);

	private string $email;
	private string $phone;
	private string $country;
	private string $first_name;
	private string $last_name;
	private string $address;
	private string $city;
	private string $region;
	private string $postcode;
	private $user_id;
	private string $username;
	private string $uuid;

	public function __construct( array $data = array() ) {
		$this->email      = self::raw_string( $data['email'] ?? '' );
		$this->phone      = self::raw_string( $data['phone'] ?? '' );
		$this->country    = self::raw_string( $data['country'] ?? '' );
		$this->first_name = self::raw_string( $data['first_name'] ?? '' );
		$this->last_name  = self::raw_string( $data['last_name'] ?? '' );
		$this->address    = self::build_address(
			self::raw_string( $data['address'] ?? '' ),
			self::raw_string( $data['address_1'] ?? '' ),
			self::raw_string( $data['address_2'] ?? '' )
		);
		$this->city       = self::raw_string( $data['city'] ?? '' );
		$this->region     = self::raw_string( $data['region'] ?? ( $data['state'] ?? '' ) );
		$this->postcode   = self::raw_string( $data['postcode'] ?? '' );
		$this->user_id    = $data['user_id'] ?? ( $data['id'] ?? null );
		$this->username   = self::raw_string( $data['username'] ?? '' );
		$this->uuid       = self::raw_string( $data['uuid'] ?? ( $data['UUID'] ?? '' ) );
	}

	public static function from_array( array $data = array() ): self {
		return new self( $data );
	}

	/**
	 * Google Ads / GA4 Enhanced Conversions and GA4 Measurement Protocol payload.
	 *
	 * Pipeline: normalize -> validate -> hash. Empty or invalid fields are omitted.
	 *
	 * @return array<string, mixed>
	 */
	public function for_google(): array {
		$out     = array();
		$address = array();

		$email = self::normalize_google_email( $this->email );
		if ( $email !== null ) {
			$out['sha256_email_address'] = hash( 'sha256', $email );
		}

		$phone = self::normalize_phone_e164( $this->phone, $this->country );
		if ( $phone !== null ) {
			$out['sha256_phone_number'] = hash( 'sha256', $phone );
		}

		$first_name = self::normalize_google_text( $this->first_name );
		if ( $first_name !== null ) {
			$address['sha256_first_name'] = hash( 'sha256', $first_name );
		}

		$last_name = self::normalize_google_text( $this->last_name );
		if ( $last_name !== null ) {
			$address['sha256_last_name'] = hash( 'sha256', $last_name );
		}

		$street = self::normalize_google_street( $this->address );
		if ( $street !== null ) {
			$address['sha256_street'] = hash( 'sha256', $street );
			$address['street']        = $this->address;
		}

		$city = self::normalize_google_text( $this->city );
		if ( $city !== null ) {
			$address['city'] = $city;
		}

		$region = self::normalize_google_text( $this->region );
		if ( $region !== null ) {
			$address['region'] = $region;
		}

		$postal_code = self::normalize_google_postcode( $this->postcode );
		if ( $postal_code !== null ) {
			$address['postal_code'] = $postal_code;
		}

		$country = self::normalize_country( $this->country );
		if ( $country !== null ) {
			$address['country'] = $country;
		}

		if ( ! empty( $address ) ) {
			$out['address'] = $address;
		}

		return $out;
	}

	/**
	 * Meta Pixel Advanced Matching and Meta Conversions API payload.
	 *
	 * Pipeline: normalize -> validate -> hash. Empty or invalid fields are omitted.
	 *
	 * @return array<string, string>
	 */
	public function for_meta(): array {
		$out = array();

		$email = self::normalize_meta_email( $this->email );
		if ( $email !== null ) {
			$out['em'] = hash( 'sha256', $email );
		}

		$phone = self::normalize_meta_phone( $this->phone, $this->country );
		if ( $phone !== null ) {
			$out['ph'] = hash( 'sha256', $phone );
		}

		$first_name = self::normalize_meta_text( $this->first_name );
		if ( $first_name !== null ) {
			$out['fn'] = hash( 'sha256', $first_name );
		}

		$last_name = self::normalize_meta_text( $this->last_name );
		if ( $last_name !== null ) {
			$out['ln'] = hash( 'sha256', $last_name );
		}

		$city = self::normalize_meta_text( $this->city );
		if ( $city !== null ) {
			$out['ct'] = hash( 'sha256', $city );
		}

		$region = self::normalize_meta_text( $this->region );
		if ( $region !== null ) {
			$out['st'] = hash( 'sha256', $region );
		}

		$postcode = self::normalize_meta_postcode( $this->postcode, $this->country );
		if ( $postcode !== null ) {
			$out['zp'] = hash( 'sha256', $postcode );
		}

		$country = self::normalize_country( $this->country );
		if ( $country !== null ) {
			$out['country'] = hash( 'sha256', strtolower( $country ) );
		}

		if ( $this->uuid !== '' ) {
			$out['external_id'] = hash( 'sha256', $this->uuid );
		}

		return $out;
	}

	/**
	 * Clean, unescaped canonical values for GTM/dataLayer and client-side tags
	 * that normalize/hash themselves (e.g. Pinterest, X, Microsoft UET).
	 *
	 * @return array<string, mixed>
	 */
	public function raw(): array {
		$out = array();

		if ( $this->email !== '' ) {
			$out['email'] = $this->email;
		}
		if ( $this->phone !== '' ) {
			$out['phone'] = $this->phone;
		}
		$phone_e164 = self::normalize_phone_e164( $this->phone, $this->country );
		if ( $phone_e164 !== null ) {
			$out['phone_e164'] = $phone_e164;
		}
		if ( $this->first_name !== '' ) {
			$out['first_name'] = $this->first_name;
		}
		if ( $this->last_name !== '' ) {
			$out['last_name'] = $this->last_name;
		}
		if ( $this->address !== '' ) {
			$out['address'] = $this->address;
		}
		if ( $this->city !== '' ) {
			$out['city'] = $this->city;
		}
		if ( $this->region !== '' ) {
			$out['region'] = $this->region;
		}
		if ( $this->postcode !== '' ) {
			$out['postcode'] = $this->postcode;
		}
		$country = self::normalize_country( $this->country );
		if ( $country !== null ) {
			$out['country'] = $country;
		} elseif ( $this->country !== '' ) {
			$out['country'] = $this->country;
		}
		if ( $this->user_id !== null && $this->user_id !== '' ) {
			$out['id'] = $this->user_id;
		}
		if ( $this->username !== '' ) {
			$out['username'] = $this->username;
		}
		if ( $this->uuid !== '' ) {
			$out['uuid'] = $this->uuid;
		}

		return $out;
	}

	private static function raw_string( $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return trim( (string) $value );
	}

	private static function build_address( string $address, string $address_1, string $address_2 ): string {
		if ( $address !== '' ) {
			return $address;
		}

		if ( $address_1 !== '' && $address_2 !== '' ) {
			return $address_1 . ', ' . $address_2;
		}

		return $address_1 !== '' ? $address_1 : $address_2;
	}

	private static function normalize_country( string $country ): ?string {
		$normalized = strtoupper( trim( $country ) );

		if ( preg_match( '/^[A-Z]{2}$/', $normalized ) !== 1 ) {
			return null;
		}

		return $normalized;
	}

	public static function normalize_phone_e164( string $phone, string $country = '' ): ?string {
		$trimmed = trim( $phone );
		if ( $trimmed === '' ) {
			return null;
		}

		if ( strpos( $trimmed, '+' ) === 0 ) {
			$digits = preg_replace( '/[^0-9]/', '', $trimmed );
			return self::validate_e164_digits( $digits );
		}

		if ( strpos( $trimmed, '00' ) === 0 ) {
			$digits = preg_replace( '/[^0-9]/', '', substr( $trimmed, 2 ) );
			return self::validate_e164_digits( $digits );
		}

		$dial_code = fupi_get_phone_dial_code( $country );
		if ( $dial_code === null ) {
			return null;
		}

		$digits = preg_replace( '/[^0-9]/', '', $trimmed );
		if ( $digits === '' ) {
			return null;
		}

		$dial_digits = ltrim( $dial_code, '+' );
		if ( ! isset( self::LEADING_ZERO_DIAL_CODES[ $dial_digits ] ) ) {
			$digits = ltrim( $digits, '0' );
		}

		if ( $digits === '' ) {
			return null;
		}

		return self::validate_e164_digits( $dial_digits . $digits );
	}

	private static function validate_e164_digits( string $digits ): ?string {
		$len = strlen( $digits );
		if ( $len < 7 || $len > 15 || $digits[0] === '0' ) {
			return null;
		}

		return '+' . $digits;
	}

	private static function lower( string $value ): string {
		$trimmed = trim( $value );
		if ( $trimmed === '' ) {
			return '';
		}

		return function_exists( 'mb_strtolower' )
			? mb_strtolower( $trimmed, 'UTF-8' )
			: strtolower( $trimmed );
	}

	private static function is_valid_email( string $email ): bool {
		if ( $email === '' || strpos( $email, '@' ) === false ) {
			return false;
		}

		return filter_var( $email, FILTER_VALIDATE_EMAIL ) !== false;
	}

	public static function normalize_google_email( string $email ): ?string {
		$normalized = str_replace( ' ', '', self::lower( $email ) );
		if ( ! self::is_valid_email( $normalized ) ) {
			return null;
		}

		$at_pos     = strrpos( $normalized, '@' );
		$local_part = substr( $normalized, 0, $at_pos );
		$domain     = substr( $normalized, $at_pos + 1 );

		if ( $domain === 'gmail.com' || $domain === 'googlemail.com' ) {
			$plus_pos = strpos( $local_part, '+' );
			if ( $plus_pos !== false ) {
				$local_part = substr( $local_part, 0, $plus_pos );
			}
			$local_part = str_replace( '.', '', $local_part );
			if ( $local_part === '' ) {
				return null;
			}
		}

		return $local_part . '@' . $domain;
	}

	public static function normalize_google_text( string $value ): ?string {
		$lower = self::lower( $value );
		if ( $lower === '' ) {
			return null;
		}

		$stripped  = preg_replace( '/[\p{P}\p{S}\d]/u', '', $lower );
		$collapsed = trim( preg_replace( '/\s+/u', ' ', (string) $stripped ) );

		return $collapsed !== '' ? $collapsed : null;
	}

	public static function normalize_google_street( string $value ): ?string {
		$lower = self::lower( $value );

		return $lower !== '' ? $lower : null;
	}

	public static function normalize_google_postcode( string $value ): ?string {
		$cleaned = trim( (string) preg_replace( '/[.~]/', '', $value ) );

		return $cleaned !== '' ? $cleaned : null;
	}

	public static function normalize_meta_email( string $email ): ?string {
		$normalized = self::lower( $email );

		return self::is_valid_email( $normalized ) ? $normalized : null;
	}

	public static function normalize_meta_phone( string $phone, string $country = '' ): ?string {
		$e164 = self::normalize_phone_e164( $phone, $country );

		return $e164 !== null ? ltrim( $e164, '+' ) : null;
	}

	public static function normalize_meta_text( string $value ): ?string {
		$lower = self::lower( $value );
		if ( $lower === '' ) {
			return null;
		}

		$stripped = preg_replace( '/[\p{P}\p{S}\p{Z}\s\d]/u', '', $lower );

		return $stripped !== '' ? $stripped : null;
	}

	public static function normalize_meta_postcode( string $value, string $country = '' ): ?string {
		$lower = self::lower( $value );
		if ( $lower === '' ) {
			return null;
		}

		$alnum = preg_replace( '/[^0-9a-z]/', '', $lower );
		if ( $alnum === '' ) {
			return null;
		}

		if ( self::normalize_country( $country ) === 'US' ) {
			$alnum = substr( $alnum, 0, 5 );
		}

		return $alnum !== '' ? $alnum : null;
	}

	/**
	 * Resolve a stable UUID for a WordPress user or guest email, reusing stored `fp_userid` meta.
	 */
	public static function resolve_wp_user_uuid( int $user_id, string $email ): string {
		if ( $user_id > 0 && function_exists( 'get_user_meta' ) ) {
			$fp_userid = get_user_meta( $user_id, 'fp_userid', true );
			if ( ! empty( $fp_userid ) ) {
				return (string) $fp_userid;
			}
		}

		$normalized_email = self::lower( $email );
		if ( $normalized_email === '' ) {
			return '';
		}

		$uuid = hash( 'sha256', 'fp' . str_replace( '@', '', $normalized_email ) );
		if ( $user_id > 0 && function_exists( 'update_user_meta' ) ) {
			update_user_meta( $user_id, 'fp_userid', $uuid );
		}

		return $uuid;
	}
}
