<?php

$clean_data = array();

if ( ! empty( $input ) ) foreach( $input as $key => $value ) {

	$clean_key = sanitize_key( $key );

	if( ! empty( $value ) ) {

		switch ($clean_key) {
			case 'id':
			case 'woo_prod_id_prefix':
			case 'woo_prod_id_suffix':
				$clean_val = trim( sanitize_text_field( $value ) );
				break;
			case 'woo_prod_id_affix_mode':
				include_once FUPI_PATH . '/includes/fupi-woo-prod-id-helpers.php';
				$clean_val = fupi_sanitize_woo_prod_id_affix_mode( $value );
				break;
			case 'limit_country':

				$clean_val = [];

				if ( is_array( $value ) && ! empty( $value['method'] ) && ! empty( $value['countries'] ) ) {
					$clean_val['method'] = sanitize_key( $value['method'] );
					$clean_val['countries'] = trim( sanitize_text_field( $value['countries'] ) );
				};

				break;
			default:
				$clean_val = is_bool ( $value ) || is_string ( $value ) ? strip_tags( stripslashes( $value ) ) : false;
				break;
		}

		if ( ! empty( $clean_key ) && ! empty ( $clean_val ) ) $clean_data[$clean_key] = $clean_val;
	}
}
?>
