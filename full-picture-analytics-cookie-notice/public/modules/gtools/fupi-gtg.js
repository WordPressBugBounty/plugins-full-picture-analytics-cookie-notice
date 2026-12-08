function fupi_ga4_read_ids_cookie() {
	let raw = FP.readCookie( 'fp_ga_ids' );

	if ( ! raw ) return {};

	try {
		let parsed = JSON.parse( raw );
		return parsed && typeof parsed === 'object' && ! Array.isArray( parsed ) ? parsed : {};
	} catch ( e ) {
		return {};
	}
}

FP.fns.ga4_set_g_ids = function(nr, type, ID) {
	
	let ga_ids = fupi_ga4_read_ids_cookie();
	
	ga_ids['ga4' + nr + '_' + type] = ID;
	
	FP.setCookie( 'fp_ga_ids', JSON.stringify(ga_ids) );
}



function fupi_load_gads(){   
	
	var ga41_loaded = fp.loaded.includes('ga41'),
		ga42_loaded = fp.loaded.includes('ga42'),
		gads_id = fp.gads.id,
		ids_to_config = [ gads_id ];

	// A Google tag container (GT-...) already includes its destinations.
	if ( gads_id && ! gads_id.startsWith('GT-') && fp.gads.id2 && fp.gads.id2 !== gads_id && /^(AW|GT)-/.test( fp.gads.id2 ) ) {
		ids_to_config.push( fp.gads.id2 );
	}

	ids_to_config.forEach( function( id ) {
		if ( ! id ) return;
		if ( ga41_loaded && ( id === fp.ga41.id || id === fp.ga41.id2 ) ) return;
		if ( ga42_loaded && ( id === fp.ga42.id || id === fp.ga42.id2 ) ) return;

		if ( fp.gtag?.enh_conv ) {
			window.gtag( 'config', id, { 'allow_enhanced_conversions': true } );
		} else {
			window.gtag( 'config', id );
		}
	} );
	
	fp.loaded.push( 'gads' );
};

function fupi_load_ga4( nr ) {

	var _ga = fp[ 'ga4' + nr ],
		params = {};

	if ( fp?.gads?.id && fp?.gads?.id == _ga.id && fp.gtag?.enh_conv ) {
		params.allow_enhanced_conversions = true;
	}

	// CHANGE COOKIE PREFIX
	// optional for the tracking ID #1
	if ( _ga.cookie_prefix && nr == '1' ) params.cookie_prefix = '_fp4' + nr;

	// enable GA's debug mode
	// @ https://support.google.com/analytics/answer/7201382?hl=en

	let ga4_debug_url = FP.getUrlParamByName('ga4_debug');
	
	if ( ga4_debug_url ) {
		if ( ga4_debug_url == 'on' ) {
			FP.setCookie( 'fp_ga4_debug', '1', 0, 360 );
			fp.main.ga4_debug = true;
		} else {
			FP.deleteCookie( 'fp_ga4_debug' );
		}
	} else {
		fp.main.ga4_debug = FP.readCookie('fp_ga4_debug') === '1';
	}

	if ( fp.main.ga4_debug ) {
		params.debug_mode = true;
		window.gtag( 'set', { 'debug_mode': true } );
	}

	

	// SEND CLEAN "PAGE TITLE"
	if ( _ga.clean_page_title && fpdata.page_title && fpdata.page_title.length > 0 ) {
		params.page_title = fpdata.page_title;

		// "SEO TITLE" CUSTOM DIMENSION
		if ( _ga.seo_title ) {
			params.seo_title = document.title;
		}
	}

	// "PAGE LANGUAGE" CUSTOM DIMENSION
	if ( _ga.page_lang ) {
		params[_ga.page_lang] = document.documentElement.lang || 'undefined';
	}

	// "PAGE TYPE" CONTENT GROUPING
	if ( _ga.page_type && fpdata.page_type && fpdata.page_type.length > 1 ) {
		params[_ga.page_type] = fpdata.page_type;
	}

	// "PAGE ID" CUSTOM DIMENSION
	if ( _ga.page_id && fpdata.page_id && fpdata.page_id > 0 ) {
		params[_ga.page_id] = '' + fpdata.page_id;
	}

	// "PAGE NUMBER" CUSTOM DIMENSION
	if ( _ga.page_number && fpdata.page_number > 0 ) {
		params[_ga.page_number] = '' + fpdata.page_number;
	}

	// "AUTHOR DISPLAY NAME" CUSTOM DIMENSION
	if ( _ga.post_author && fpdata.author_name && fpdata.author_name.length > 0 ) {
		params[_ga.post_author] = fpdata.author_name;
	}

	// "AUTHOR ID" CUSTOM DIMENSION
	if ( _ga.author_id && fpdata.author_id > 0 ) {
		params[_ga.author_id] = '' + fpdata.author_id;
	}

	// "PUBLISHED DATE" CUSTOM DIMENSION
	if ( _ga.post_date && fpdata.published && fpdata.published.length > 0 ) {
		params[_ga.post_date] = fpdata.published;
	}

	

	// "SEARCH RESULTS" CUSTOM METRIC
	if ( _ga.search_results_nr && _ga.search_results_nr.length > 0 && fpdata.search_results && fpdata.search_results > 0 ) {
		params[_ga.search_results_nr] = parseInt(fpdata.search_results);
	}

	// "USER ROLE" USER PROPERTY
	if ( _ga.user_role ) {
		if ( fpdata.user.role && fpdata.user.role.length > 0 ) {
			params[_ga.user_role] = fpdata.user.role;
		}
	}

	// "TAXONOMY TERMS" CUSTOM DIMENSION
	if ( _ga.tax_terms && fpdata.terms && fpdata.terms.length > 0 ) {

		var term_arr = fpdata.terms.map( function (term_data) {
			var term = _ga.send_tax_terms_titles ? term_data.name : term_data.slug;
			term += _ga.add_tax_term_cat ? ' (' + term_data.taxonomy + ')' : '';
			return term;
		} );

		params[_ga.tax_terms] = term_arr.join(', ');
	}

	window.gtag( 'config', _ga.id, params );

	

	fp.loaded.push( 'ga4' + nr );
}



function fupi_gtag_load_allowed_tools() {

	let is_basic = fp?.gtag?.consent_mode === 'basic',
		can_load_ga4 = ! is_basic || !! fp.ga41?.force_load || !! fpdata?.consents?.can_track_stats,
		can_load_gads = ! is_basic || !! fp.gads?.force_load || ( !! fpdata?.consents?.can_track_stats && !! fpdata?.consents?.can_track_market );

	if ( can_load_ga4 && fp.ga41?.id && ! fp.loaded.includes('ga41') ) {
		fupi_load_ga4(1);
		
	}

	if ( can_load_gads && fp.gads?.id && ! fp.loaded.includes('gads') ) {
		fupi_load_gads();
	}
}

function fupi_enable_gtag() {

	// First, fix GAds IDs
	if ( fp.gads ) {
		if ( 
			fp.gads.id && 
			! fp.gads.id.includes('AW-') && 
			! fp.gads.id.includes('GT-') && 
			! fp.gads.id.includes('G-') 
		) fp.gads.id = 'AW-' + fp.gads.id;
	
		if ( 
			fp.gads.id2 && 
			! fp.gads.id2.includes('AW-') && 
			! fp.gads.id2.includes('GT-') && 
			! fp.gads.id2.includes('G-')
		) fp.gads.id2 = 'AW-' + fp.gads.id2;
	}

	// set gtag date
	if ( ! fp.loaded.includes('gtg') ) {
		window.gtag('js', new Date());
	}

	fp.vars.gtag_enh_conv = false;

	// SET GTAG url_passthrough
    if ( fp?.gtag?.url_passthrough ) window.gtag('set', 'url_passthrough', true);

	

	fupi_gtag_load_allowed_tools();

	FP.addAction( ['privacy_consents_changed'], () => {
		
		fupi_gtag_load_allowed_tools();
	} );

	FP.loaded('gtg-config', 'gtg');
}

FP.load('gtg-config', 'fupi_enable_gtag');
