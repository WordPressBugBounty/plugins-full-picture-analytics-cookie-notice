<?php

/**
 * Tool IDs that support per-tool WooCommerce product ID prefix/suffix overrides.
 *
 * @return string[]
 */
function fupi_get_woo_prod_id_affix_tools() {
	return array(
		'gtag',
		'gtm',
		'fbp1',
		'mads',
		'pin',
		'tik',
		'twit',
		'mato',
		'pla',
		'clar',
		'hotj',
	);
}

/**
 * Returns the 3 per-tool WooCommerce product ID prefix/suffix admin fields.
 *
 * @param string $option_arr_id Option array name, e.g. 'fupi_fbp1'.
 * @return array[]
 */
function fupi_get_woo_prod_id_affix_fields( $option_arr_id ) {
	return array(
		array(
			'type'           => 'radio',
			'label'          => esc_html__( 'Product ID prefix and suffix', 'full-picture-analytics-cookie-notice' ),
			'field_id'       => 'woo_prod_id_affix_mode',
			'must_have'      => 'woo',
			'el_class'       => 'fupi_condition',
			'el_data_target' => 'fupi_woo_prod_id_affix_cond',
			'option_arr_id'  => $option_arr_id,
			'options'        => array(
				'global' => esc_html__( 'Use global settings', 'full-picture-analytics-cookie-notice' ),
				'custom' => esc_html__( 'Custom', 'full-picture-analytics-cookie-notice' ),
				'none'   => esc_html__( 'None (use bare product ID)', 'full-picture-analytics-cookie-notice' ),
			),
			'default'        => 'global',
			'under_field'    => esc_html__( 'Applies only to standard WooCommerce product IDs, never to SKUs.', 'full-picture-analytics-cookie-notice' ),
		),
		array(
			'type'          => 'text',
			'label'         => esc_html__( 'Product ID prefix', 'full-picture-analytics-cookie-notice' ),
			'field_id'      => 'woo_prod_id_prefix',
			'must_have'     => 'woo',
			'class'         => 'fupi_sub fupi_woo_prod_id_affix_cond fupi_cond_val_custom fupi_hidden fupi_disabled',
			'option_arr_id' => $option_arr_id,
			'label_for'     => $option_arr_id . '[woo_prod_id_prefix]',
			'placeholder'   => esc_html__( 'e.g. gla_', 'full-picture-analytics-cookie-notice' ),
		),
		array(
			'type'          => 'text',
			'label'         => esc_html__( 'Product ID suffix', 'full-picture-analytics-cookie-notice' ),
			'field_id'      => 'woo_prod_id_suffix',
			'must_have'     => 'woo',
			'class'         => 'fupi_sub fupi_woo_prod_id_affix_cond fupi_cond_val_custom fupi_hidden fupi_disabled',
			'option_arr_id' => $option_arr_id,
			'label_for'     => $option_arr_id . '[woo_prod_id_suffix]',
			'placeholder'   => esc_html__( 'e.g. _US', 'full-picture-analytics-cookie-notice' ),
		),
	);
}

/**
 * Appends the 3 per-tool WooCommerce product ID affix fields to a target section.
 *
 * @param array  $sections      Module sections array (modified by reference).
 * @param string $section_id    Target section ID, e.g. 'fupi_fbp1_ecomm'.
 * @param string $option_arr_id Option array name, e.g. 'fupi_fbp1'.
 * @return void
 */
function fupi_append_woo_prod_id_affix_fields( &$sections, $section_id, $option_arr_id ) {
	foreach ( $sections as &$section ) {
		if ( isset( $section['section_id'] ) && $section['section_id'] === $section_id ) {
			if ( ! isset( $section['fields'] ) || ! is_array( $section['fields'] ) ) {
				$section['fields'] = array();
			}
			$section['fields'] = array_merge( $section['fields'], fupi_get_woo_prod_id_affix_fields( $option_arr_id ) );
			break;
		}
	}
	unset( $section );
}

/**
 * Sanitizes a product ID affix mode value.
 *
 * @param mixed $value Raw input value.
 * @return string One of 'global', 'custom', 'none'.
 */
function fupi_sanitize_woo_prod_id_affix_mode( $value ) {
	$clean = sanitize_key( $value );
	return in_array( $clean, array( 'global', 'custom', 'none' ), true ) ? $clean : 'global';
}

/**
 * Resolves the effective prefix and suffix for a tool.
 *
 * @param array|false $woo_settings  Global fupi_woo settings.
 * @param array|false $tool_settings Per-tool settings (optional).
 * @return array{prefix: string, suffix: string}
 */
function fupi_resolve_woo_prod_id_affixes( $woo_settings, $tool_settings = null ) {
	$mode = ( is_array( $tool_settings ) && ! empty( $tool_settings['woo_prod_id_affix_mode'] ) )
		? $tool_settings['woo_prod_id_affix_mode']
		: 'global';

	if ( 'none' === $mode ) {
		return array(
			'prefix' => '',
			'suffix' => '',
		);
	}

	if ( 'custom' === $mode ) {
		return array(
			'prefix' => ( is_array( $tool_settings ) && isset( $tool_settings['woo_prod_id_prefix'] ) ) ? (string) $tool_settings['woo_prod_id_prefix'] : '',
			'suffix' => ( is_array( $tool_settings ) && isset( $tool_settings['woo_prod_id_suffix'] ) ) ? (string) $tool_settings['woo_prod_id_suffix'] : '',
		);
	}

	return array(
		'prefix' => ( is_array( $woo_settings ) && isset( $woo_settings['prod_id_prefix'] ) ) ? (string) $woo_settings['prod_id_prefix'] : '',
		'suffix' => ( is_array( $woo_settings ) && isset( $woo_settings['prod_id_suffix'] ) ) ? (string) $woo_settings['prod_id_suffix'] : '',
	);
}

/**
 * Formats a WooCommerce product ID with prefix/suffix when it is not a SKU.
 * Preserves the original value and type when no prefix and no suffix apply.
 *
 * @param mixed       $prod_id       Resolved product ID or SKU.
 * @param bool        $is_sku        Whether $prod_id came from a SKU field.
 * @param array|false $woo_settings  Global fupi_woo settings.
 * @param array|false $tool_settings Per-tool settings (optional).
 * @return mixed
 */
function fupi_format_woo_prod_id( $prod_id, $is_sku, $woo_settings, $tool_settings = null ) {
	if ( $is_sku || '' === $prod_id || null === $prod_id ) {
		return $prod_id;
	}

	$affixes = fupi_resolve_woo_prod_id_affixes( $woo_settings, $tool_settings );

	if ( '' === $affixes['prefix'] && '' === $affixes['suffix'] ) {
		return $prod_id;
	}

	return $affixes['prefix'] . $prod_id . $affixes['suffix'];
}
