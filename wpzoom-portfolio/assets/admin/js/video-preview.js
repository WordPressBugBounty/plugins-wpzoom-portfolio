/**
 * The Video panel in the block editor's sidebar, when WPZOOM Portfolio PRO isn't active: the two videos PRO adds to a
 * portfolio item, each with a small window that shows what it does. In the Classic Editor a side box does the same.
 *
 * Plain ES5 with wp.element.createElement, no build step.
 */
( function ( wp ) {
	'use strict';

	var cfg = window.wpzoomPortfolioVideoPreview;
	if ( ! cfg ) {
		return;
	}

	/** Hide it for good, for this person. */
	function hide() {
		var body = new window.FormData();
		body.append( 'action', cfg.action );
		body.append( '_ajax_nonce', cfg.nonce );
		window.fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } );
	}

	document.addEventListener( 'click', function ( e ) {
		var box = e.target.closest && e.target.closest( '#wpzoom_portfolio_video_preview' );
		if ( box && e.target.closest( '.wpzp-hide' ) ) {
			hide();
			box.remove();
		}
	} );

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.components ) {
		return;
	}

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var Button = wp.components.Button;
	// In wp.editor since WordPress 6.6.
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel ) {
		return;
	}

	/* ---------- pictures ---------- */

	function still( name ) {
		return el( 'img', { className: 'wpzp-still is-' + name, src: cfg.images + name + '.jpg', alt: '' } );
	}

	function icon( d, filled ) {
		return el( 'svg', { viewBox: '0 0 24 24', fill: filled ? 'currentColor' : 'none', stroke: filled ? 'none' : 'currentColor', strokeWidth: 1.8, 'aria-hidden': true }, el( 'path', { d: d } ) );
	}

	/** The same picture as the road still, driving. Plays while `playing`, always from the start. */
	function Clip( props ) {
		var video = useRef( null );
		useEffect( function () {
			var v = video.current;
			if ( ! props.playing ) {
				v.pause();
				return;
			}
			if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
				return;
			}
			v.muted = true;
			v.currentTime = 0;
			var started = v.play();
			if ( started && started.catch ) {
				started.catch( function () {} ); // the still stays
			}
		}, [ props.playing ] );
		return el( 'video', { ref: video, className: 'wpzp-clip', src: cfg.images + 'road.mp4', muted: true, loop: true, playsInline: true, preload: 'none', tabIndex: -1, 'aria-hidden': true } );
	}

	var PLAY = 'M8 5.5v13l10.5-6.5z';

	/** A portfolio of six films. The pointer goes to the second one: it opens, or plays in its thumbnail. */
	function Picture( props ) {
		var hover = 'hover' === props.video;
		return el( 'div', { className: 'wpzp-screen is-' + props.video, 'aria-hidden': true },
			el( 'div', { className: 'wpzp-grid' }, [ hover ? 'boxing' : 'road', hover ? 'road' : 'boxing', 'dance', 'concert', 'walk', 'fog' ].map( function ( name, i ) {
				return el( 'div', { key: name, className: 'wpzp-tile' + ( 1 === i ? ' is-hot' : '' ) }, still( name ), hover && 1 === i && el( Clip, { playing: true } ) );
			} ) ),
			! hover && el( 'div', { className: 'wpzp-player' },
				el( 'div', { className: 'wpzp-film' }, still( 'boxing' ) ),
				el( 'div', { className: 'wpzp-controls' },
					icon( PLAY, true ),
					el( 'span', null, '0:42' ),
					el( 'div', { className: 'wpzp-bar' }, el( 'i' ) ),
					el( 'span', null, '3:15' ),
					icon( 'M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5' )
				)
			),
			el( 'svg', { className: 'wpzp-pointer', viewBox: '0 0 24 30' }, el( 'path', { d: 'M2 2v21l5.5-5 4 9 4-1.7-4-9H19z', fill: '#111', stroke: '#fff', strokeWidth: 1.7, strokeLinejoin: 'round' } ) )
		);
	}

	function logo() {
		return el( 'img', { className: 'wpzp-logo', src: cfg.images + 'hosting.svg', alt: '' } );
	}

	/** Five hosted videos, the last one just being uploaded. */
	function Library() {
		return el( 'div', { className: 'wpzp-screen is-hosting', 'aria-hidden': true },
			el( 'div', { className: 'wpzp-library' }, [ [ 'dance', '3:15' ], [ 'boxing', '1:48' ], [ 'concert', '4:02' ], [ 'road', '0:58' ], [ 'walk', '2:20' ] ].map( function ( v, i ) {
				return el( 'div', { key: v[ 0 ], className: 'wpzp-tile' }, still( v[ 0 ] ),
					0 === i && el( 'span', { className: 'wpzp-play' }, icon( PLAY, true ) ),
					el( 'span', { className: 'wpzp-length' }, v[ 1 ] ),
					4 === i && el( 'div', { className: 'wpzp-upload' }, icon( 'M12 16V5M7 10l5-5 5 5M5 19h14' ), el( 'div', { className: 'wpzp-bar' }, el( 'i' ) ) )
				);
			} ) )
		);
	}

	/* ---------- the panel ---------- */

	var NAME = 'wpzoom-portfolio-video-preview';

	function VideoPreview() {
		var open = useState( '' );
		var hidden = useState( false );
		var playing = useState( '' ); // the row the mouse is over
		var video = cfg.videos[ open[ 0 ] ];

		// Open the first time, then as each person leaves it.
		useEffect( function () {
			var prefs = wp.data.select( 'core/preferences' );
			var panel = NAME + '/' + NAME;
			var editor = wp.data.select( 'core/editor' );
			if ( ! prefs || prefs.get( 'wpzoom-portfolio', 'videoPreviewSeen' ) ) {
				return;
			}
			wp.data.dispatch( 'core/preferences' ).set( 'wpzoom-portfolio', 'videoPreviewSeen', true );
			if ( editor.isEditorPanelOpened && ! editor.isEditorPanelOpened( panel ) ) {
				wp.data.dispatch( 'core/editor' ).toggleEditorPanelOpened( panel );
			}
		}, [] );

		if ( hidden[ 0 ] ) {
			return null;
		}

		var title = el( 'span', { className: 'wpzp-title' },
			el( 'svg', { width: 20, height: 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.5, 'aria-hidden': true }, el( 'path', { d: 'M3 5h18v14H3zM10 9v6l5-3z' } ) ),
			cfg.labels.panel,
			el( 'span', { className: 'wpzp-badge' }, cfg.labels.badge )
		);

		return el( Panel, { name: NAME, title: title, className: 'wpzp-panel' },
			el( 'div', { className: 'wpzp-rows' }, Object.keys( cfg.videos ).map( function ( name ) {
				function over() {
					playing[ 1 ]( name );
				}
				function out() {
					playing[ 1 ]( '' );
				}
				return el( 'button', { key: name, type: 'button', className: 'wpzp-row is-' + name + ( name === playing[ 0 ] ? ' is-over' : '' ), 'aria-haspopup': 'dialog', onMouseEnter: over, onMouseLeave: out, onFocus: over, onBlur: out, onClick: function () {
					out();
					open[ 1 ]( name );
				} },
					'hosting' === name ? logo() : still( 'lightbox' === name ? 'boxing' : 'road' ),
					'hover' === name && el( Clip, { playing: name === playing[ 0 ] } ),
					el( 'span', { className: 'wpzp-row__text' }, el( 'strong', null, cfg.videos[ name ].title ), el( 'span', null, cfg.videos[ name ].short ) ),
					'lightbox' === name && icon( PLAY, true )
				);
			} ) ),
			el( Button, { className: 'wpzp-hide', variant: 'link', onClick: function () {
				hide();
				hidden[ 1 ]( true );
			} }, cfg.labels.hide ),
			video && el( wp.components.Modal, { title: video.title, icon: 'hosting' === open[ 0 ] ? logo() : undefined, className: 'wpzp-modal', onRequestClose: function () {
				open[ 1 ]( '' );
			} },
				'hosting' === open[ 0 ] ? el( Library ) : el( Picture, { video: open[ 0 ] } ),
				el( 'p', null, video.text ),
				video.features && el( 'ul', { className: 'wpzp-features' }, video.features.map( function ( text ) {
					return el( 'li', { key: text }, icon( 'M5 12.5l4.5 4.5L19 7.5' ), text );
				} ) ),
				el( Button, { variant: 'primary', href: cfg.url, target: '_blank', rel: 'noopener', __next40pxDefaultSize: true }, cfg.labels.button, el( wp.components.VisuallyHidden, null, ' ' + cfg.labels.newTab ) )
			)
		);
	}

	wp.plugins.registerPlugin( NAME, { render: VideoPreview, icon: null } );
}( window.wp ) );
