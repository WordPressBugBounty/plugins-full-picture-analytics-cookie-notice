<?php

// Shared Google enhanced-conversions email hash.
//
// Google ignores dots and everything after "+" in a Gmail/Googlemail local
// part. The browser (via fpdata user data) and server-side GA4 payloads must
// hash the same normalized value so both report the same customer.
final class Fupi_GA_Email {

	public static function normalize( $email ) {

		$email  = strtolower( trim( (string) $email ) );
		$at_pos = strrpos( $email, '@' );

		if ( $at_pos === false ) return $email;

		$local_part = substr( $email, 0, $at_pos );
		$domain     = substr( $email, $at_pos + 1 );

		if ( $domain !== 'gmail.com' && $domain !== 'googlemail.com' ) return $email;

		$plus_pos = strpos( $local_part, '+' );
		if ( $plus_pos !== false ) $local_part = substr( $local_part, 0, $plus_pos );

		return str_replace( '.', '', $local_part ) . '@' . $domain;
	}

	public static function hash( $email ) {
		return hash( 'sha256', self::normalize( $email ) );
	}
}
