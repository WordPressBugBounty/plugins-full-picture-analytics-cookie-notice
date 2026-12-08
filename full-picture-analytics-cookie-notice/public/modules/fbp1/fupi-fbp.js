function fupi_fbp(){

	

	function getEventTimeInSecs(diff){
		let d = new Date();
		return Math.floor( ( d.getTime() / 1000 ) - diff ); // timestamp in seconds minus 0 secs (if FB makes problems, increase up to 2 secs);
	}

	let meta_cookie_domain = null;

	function getMetaCookieDomain(){
		if ( meta_cookie_domain !== null ) return meta_cookie_domain;

		let host = ( location.hostname || '' ).toLowerCase().replace( /\.+$/, '' );
		if ( ! host || host === 'localhost' || host.endsWith( '.localhost' ) || /^\d+(\.\d+){3}$/.test( host ) || host.indexOf( ':' ) !== -1 ) {
			meta_cookie_domain = '';
			return meta_cookie_domain;
		}

		let parts = host.split( '.' );
		if ( parts.length < 2 ) {
			meta_cookie_domain = '';
			return meta_cookie_domain;
		}

		let secure = location.protocol === 'https:' ? '; Secure' : '',
			probe = '__fupi_dtest__';

		// Defensively clear any stale host-only probe before probing.
		document.cookie = probe + '=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Path=/; SameSite=Lax' + secure;

		for ( let i = 2; i <= parts.length; i++ ) {
			let candidate = parts.slice( parts.length - i ).join( '.' );
			document.cookie = probe + '=1; Domain=' + candidate + '; Path=/; SameSite=Lax' + secure;
			let accepted = document.cookie.split( ';' ).some( item => item.trim() === probe + '=1' );
			if ( accepted ) {
				document.cookie = probe + '=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Domain=' + candidate + '; Path=/; SameSite=Lax' + secure;
				meta_cookie_domain = candidate;
				return meta_cookie_domain;
			}
		}

		meta_cookie_domain = '';
		return meta_cookie_domain;
	}

	function setMetaCookie( name, value, days ){
		let expires = '; Expires=' + new Date( Date.now() + days * 24 * 60 * 60 * 1000 ).toUTCString(),
			secure = location.protocol === 'https:' ? '; Secure' : '',
			domain = getMetaCookieDomain();

		if ( domain ) {
			// Write Domain-scoped cookie first, then clear any host-only duplicate so it cannot shadow it.
			document.cookie = name + '=' + value + expires + '; Domain=' + domain + '; Path=/; SameSite=Lax' + secure;
			document.cookie = name + '=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Path=/; SameSite=Lax' + secure;
		} else {
			document.cookie = name + '=' + value + expires + '; Path=/; SameSite=Lax' + secure;
		}
	}

	function deleteMetaCookie( name ){
		let secure = location.protocol === 'https:' ? '; Secure' : '',
			domain = getMetaCookieDomain();

		document.cookie = name + '=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Path=/; SameSite=Lax' + secure;
		if ( domain ) {
			document.cookie = name + '=; Max-Age=0; Expires=Thu, 01 Jan 1970 00:00:00 GMT; Domain=' + domain + '; Path=/; SameSite=Lax' + secure;
		}
	}

	function hasLegacyPrefix( name ){
		let prefix = name + '=__fp1__';
		return document.cookie.split( ';' ).some( item => item.trim().startsWith( prefix ) );
	}

	function getRawFbclid(){
		let search = window.location.search;
		if ( ! search || search.length < 2 ) return null;

		let pairs = search.slice( 1 ).split( '&' );
		for ( let i = 0; i < pairs.length; i++ ) {
			let eq_idx = pairs[ i ].indexOf( '=' ),
				key = eq_idx === -1 ? pairs[ i ] : pairs[ i ].slice( 0, eq_idx );

			if ( key === 'fbclid' ) {
				let val = eq_idx === -1 ? '' : pairs[ i ].slice( eq_idx + 1 );
				return val || null;
			}
		}

		return null;
	}

	function makeFBC( now, fbclid ){
		if ( fbclid && fbclid.indexOf( ';' ) === -1 ) {
			let fbc = 'fb.1.' + now + '.' + fbclid;
			setMetaCookie( '_fbc', fbc, 90 );
			fp.fbp.fbc = fbc;
			return true;
		}
		return false;
	}

	function set_fbp_fbc(){
		
		let fbp = FP.readCookie( '_fbp' ),
			fbc = FP.readCookie( '_fbc' ),
			now = Date.now(),
			url_fbclid = getRawFbclid();

		if ( ! fbp ) {
			let rand_num = Math.floor( Math.random() * 10000000000000 );
			fbp = 'fb.1.' + now + '.' + rand_num;
			setMetaCookie( '_fbp', fbp, 90 );
		} else if ( hasLegacyPrefix( '_fbp' ) ) {
			setMetaCookie( '_fbp', fbp, 90 );
		}

		fp.fbp.fbp = fbp; // save for easy access

		if ( ! fbc ) {
			makeFBC( now, url_fbclid );
		} else {
			
			let fbc_parts = fbc.split( '.' ),
				fbc_timestamp = fbc_parts.length >= 4 ? parseInt( fbc_parts[2], 10 ) : NaN;
			
			if ( fbc_parts.length >= 4 && fbc_parts[0] === 'fb' && ! isNaN( fbc_timestamp ) ) {
				
				let age_in_days = ( now - fbc_timestamp ) / ( 1000 * 60 * 60 * 24 ),
					fbc_fbclid = fbc_parts.slice( 3 ).join( '.' );
				
				if ( age_in_days < 90 ) {
					if ( ! ( url_fbclid && url_fbclid !== fbc_fbclid && makeFBC( now, url_fbclid ) ) ) {
						fp.fbp.fbc = fbc;
						if ( hasLegacyPrefix( '_fbc' ) ) setMetaCookie( '_fbc', fbc, 90 );
					}
				} else {
					deleteMetaCookie( '_fbc' );
					makeFBC( now, url_fbclid );
				}

			} else {
				deleteMetaCookie( '_fbc' );
				makeFBC( now, url_fbclid ); // Fallback for malformed cookies
			}
		}
	}

	

	FP.track_fbp_evt = ( custom, evt_name, evt_time, extra_custom_data = false, use_capi = true, delivery_options = false ) => {

		if ( ! evt_time ) evt_time = getEventTimeInSecs(0);
		
		let custom_data = extra_custom_data ? { ...fp.fbp.custom_data, ...extra_custom_data } : fp.fbp.custom_data,
			server_promise = Promise.resolve({
				success: true,
				skipped: true,
			});

		// EVENT ID
		let evt_id = evt_time + fp.random + evt_name;

		// PIXEL EVT
		let pixel_ids = delivery_options && Array.isArray( delivery_options.pixel_ids ) ? delivery_options.pixel_ids : false;

		if ( typeof fbq !== 'undefined' ) {
			if ( pixel_ids ) {
				pixel_ids.forEach( pixel_id => {
					if ( ! pixel_id ) return;
					fbq( custom ? 'trackSingleCustom' : 'trackSingle', pixel_id, evt_name, custom_data, { 'eventID' : evt_id } );
				} );
			} else {
				let event_type = custom ? 'trackCustom' : 'track';
				fbq( event_type, evt_name, custom_data, { 'eventID' : evt_id } );
			}
		}
		
		if ( fp.main.debug ) console.log( '[FP] Meta Pixel "' + evt_name + '" event:', custom_data );

		

		return server_promise;
	}

	function set_custom_data(){

		let custom_data = {};

		// PAGE TYPE
		if ( fp.fbp.track_pagetype && fpdata.page_type ) custom_data.page_type = fpdata.page_type;

		// PAGE TITLE
		if ( fp.fbp.track_pagetitle && fpdata.page_title ) custom_data.page_title = fpdata.page_title;

		// AUTHOR DISPLAY NAME
		if ( fp.fbp.track_author && fpdata.author_name ) custom_data.author = fpdata.author_name;

		// PAGE NUMBER
		if ( fp.fbp.track_pagenum && fpdata.page_number > 0 ) custom_data.page_number = fpdata.page_number;

		// PAGE LANGUAGE
		if ( fp.fbp.page_lang ) custom_data.page_lang = document.documentElement.lang || 'undefined';

		// PAGE ID
		if ( fp.fbp.track_pageid && fpdata.page_id && fpdata.page_id > 0 ) custom_data.page_id = fpdata.page_id;

		// PUBLISH DATE
		if ( fp.fbp.track_pobdate && fpdata.published && fpdata.published.length > 0 ) custom_data.published = fpdata.published;

		

		// USER'S BROWSER LANGUANGE
		if ( fp.fbp.track_lang ) custom_data.browser_lang = navigator.language;

		// USER ROLE
		if ( fp.fbp.track_user_role && fpdata.user.role && fpdata.user.role.length > 0 ) custom_data.user_type = fpdata.user.role;

		// TERMS
		if ( fp.fbp.track_terms && fpdata.terms && fpdata.terms.length > 0 ) {

			var term_arr = fpdata.terms.map( function (term_data) {
				var term = fp.fbp.send_tax_terms_titles ? term_data.name : term_data.slug;
				term += fp.fbp.add_tax_term_cat ? ' (' + term_data.taxonomy + ')' : '';
				return term;
			});

			custom_data.terms = term_arr.join(', ');
		};

		// save in a variable for later use
		fp.fbp.custom_data = custom_data;
	}

	

	function set_user_data(){
		
		// PIXEL
		// !! Fires the "Init" ( with or without Advanced Matching data )
		// https://developers.facebook.com/docs/meta-pixel/advanced/advanced-matching

		if ( fp.fbp.disable_auto_events ) {
			fbq( 'set', 'autoConfig', false, fp.fbp.pixel_id );
			
		}

		
			fbq( 'init', fp.fbp.pixel_id );
		
	}

	// Sends the Meta "Search" event on site and WooCommerce product search pages.
	function track_search(){

		if ( ! fp.fbp.track_search ) return;

		if ( fpdata.page_type != 'Search' && fpdata.page_type != 'Woo Product Search' ) return;

		FP.track_fbp_evt( false, 'Search', false, { 'search_string' : fpdata.search_query } );
	}

	function load_pixel(){
		
		if ( ! fp.loading.includes('fbp')) {
			
			fp.loading.push('fbp');

			!function(f,b,e,v,n,t,s)
			{if(f.fbq){if(fp.fbp.disable_auto_events)f.fbq.disablePushState=!0;return}n=f.fbq=function(){n.callMethod?
			n.callMethod.apply(n,arguments):n.queue.push(arguments)};
			if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
			n.queue=[];if(fp.fbp.disable_auto_events)n.disablePushState=!0;t=b.createElement(e);t.async=!0;
			t.src=v;s=b.getElementsByTagName(e)[0];
			s.parentNode.insertBefore(t,s)}(window, document,'script',
			'https://connect.facebook.net/en_US/fbevents.js');
		}

		// Set data processing options
		// https://developers.facebook.com/docs/meta-pixel/implementation/data-processing-options
		if ( fp.fbp.limit_data_use ) fbq('dataProcessingOptions', ['LDU'], 0, 0);
	}

	set_fbp_fbc();
	load_pixel();
	
	set_user_data();
	set_custom_data();

	FP.track_fbp_evt( false, 'PageView' );

	
	
	// Track Search
	track_search();

	FP.loaded('fbp-setup', 'fbp_setup', '[FP] Meta Pixel loaded');
};

fupi_fbp();
