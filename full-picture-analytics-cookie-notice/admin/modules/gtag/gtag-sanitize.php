<?php

$clean_data = array();

if ( ! empty ( $input ) ) foreach( $input as $key => $value ) {

	$clean_key = sanitize_key( $key );

	if( ! empty( $value ) ) {

		switch ($clean_key) {
			case 'consent_mode':
				$clean_val = $value === 'basic' ? 'basic' : 'advanced';
				break;

			case 'custom_gateway':
			case 'woo_prod_id_prefix':
			case 'woo_prod_id_suffix':
				$clean_val = trim( sanitize_text_field( $value ) );
				break;

			case 'woo_prod_id_affix_mode':
				include_once FUPI_PATH . '/includes/fupi-woo-prod-id-helpers.php';
				$clean_val = fupi_sanitize_woo_prod_id_affix_mode( $value );
				break;
				
			default:
				$clean_val = is_bool ( $value ) || is_string ( $value ) ? strip_tags( stripslashes( $value ) ) : false;
				break;
		}

		// error_log('sanitized ' . $clean_key . ' value: ' . json_encode($clean_val) );

		if ( ! empty( $clean_val ) && ! empty ( $clean_key ) ) $clean_data[$clean_key] = $clean_val;
	}
}
