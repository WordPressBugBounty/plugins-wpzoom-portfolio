/* Portfolio > Settings: tabs, options that depend on others, colors, unsaved changes and the reset. */
( function () {
	'use strict';

	var form = document.getElementById( 'wpzoom-portfolio-settings' );
	var text = window.WPZOOM_Settings || {};
	if ( ! form ) {
		return;
	}

	function each( selector, callback, root ) {
		Array.prototype.forEach.call( ( root || document ).querySelectorAll( selector ), callback );
	}

	/* ---------- tabs ---------- */

	var save = form.querySelector( '.wpzpf-save' );
	var status = form.querySelector( '.wpzpf-status' );
	var referer = form.querySelector( '[name="_wp_http_referer"]' );

	function showTab( id, url ) {
		each( '.wpzpf-tab', function ( tab ) {
			tab.hidden = tab.id !== id;
			if ( ! tab.hidden ) {
				save.hidden = tab.hasAttribute( 'data-no-save' );
			}
		}, form );
		each( '.wpzpf-nav [data-tab]', function ( link ) {
			if ( link.getAttribute( 'data-tab' ) === id ) {
				link.setAttribute( 'aria-current', 'page' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		} );
		// Saving comes back to the same tab.
		if ( url && referer ) {
			referer.value = url.pathname + url.search;
		}
	}

	each( '.wpzpf-nav [data-tab]', function ( link ) {
		link.addEventListener( 'click', function ( event ) {
			if ( event.metaKey || event.ctrlKey || event.shiftKey ) {
				return;
			}
			event.preventDefault();
			var url = new URL( link.href );
			showTab( link.getAttribute( 'data-tab' ), url );
			window.history.replaceState( null, '', url );
			window.scrollTo( 0, 0 );
		} );
		if ( link.hasAttribute( 'aria-current' ) ) {
			showTab( link.getAttribute( 'data-tab' ), new URL( link.href ) );
		}
	} );

	// Without what only says how the page was reloaded.
	if ( /[?&](settings-updated|wpzoom_reset_settings)=/.test( window.location.search ) ) {
		var clean = new URL( window.location.href );
		clean.searchParams.delete( 'settings-updated' );
		clean.searchParams.delete( 'wpzoom_reset_settings' );
		window.history.replaceState( null, '', clean );
	}

	/* ---------- options that depend on others ---------- */

	function valueOf( id ) {
		var field = document.getElementById( id );
		if ( ! field ) {
			return null;
		}
		if ( 'radiogroup' === field.getAttribute( 'role' ) ) {
			var chosen = field.querySelector( 'input:checked' );
			return chosen ? chosen.value : '';
		}
		return 'checkbox' === field.type ? ( field.checked ? '1' : '0' ) : field.value;
	}

	function showRows() {
		each( '[data-show-if]', function ( row ) {
			var rules = JSON.parse( row.getAttribute( 'data-show-if' ) );
			row.hidden = ! Object.keys( rules ).every( function ( id ) {
				var value = valueOf( id );
				return null === value || [].concat( rules[ id ] ).indexOf( value ) > -1;
			} );
		}, form );
		// A panel with nothing left in it.
		each( '.wpzpf-card', function ( card ) {
			var rows = card.querySelectorAll( '.wpzpf-row' );
			card.hidden = rows.length > 0 && ! card.querySelector( '.wpzpf-row:not([hidden])' );
		}, form );
	}
	showRows();

	/* ---------- colors ---------- */

	each( '.wpzpf-color', function ( color ) {
		var picker = color.querySelector( '[type="color"]' );
		var field = color.querySelector( '[type="text"]' );
		picker.addEventListener( 'input', function () {
			field.value = picker.value.toUpperCase();
		} );
		field.addEventListener( 'input', function () {
			var value = field.value.trim();
			if ( /^#[0-9a-f]{3}$/i.test( value ) ) {
				value = value.replace( /[0-9a-f]/gi, '$&$&' );
			}
			if ( /^#[0-9a-f]{6}$/i.test( value ) ) {
				picker.value = value.toLowerCase();
			}
		} );
	} );

	/* ---------- unsaved changes ---------- */

	var changed = false;

	function onChange() {
		showRows();
		if ( ! changed ) {
			changed = true;
			status.textContent = text.unsaved || '';
		}
	}
	form.addEventListener( 'input', onChange );
	form.addEventListener( 'change', onChange );
	form.addEventListener( 'submit', function () {
		changed = false;
	} );
	window.addEventListener( 'beforeunload', function ( event ) {
		if ( changed ) {
			event.preventDefault();
		}
	} );

	/* ---------- reset ---------- */

	form.querySelector( '.wpzpf-reset' ).addEventListener( 'click', function () {
		if ( ! window.confirm( text.confirm ) ) {
			return;
		}
		var body = new URLSearchParams( { action: 'wpzoom_reset_settings', security: text.ajax_nonce } );
		window.fetch( text.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( response ) {
			return response.json();
		} ).then( function ( answer ) {
			if ( ! answer.success ) {
				throw new Error();
			}
			var url = new URL( window.location.href );
			url.searchParams.set( 'wpzoom_reset_settings', '1' );
			changed = false;
			window.location.href = url;
		} ).catch( function () {
			status.textContent = text.failed;
		} );
	} );
}() );
