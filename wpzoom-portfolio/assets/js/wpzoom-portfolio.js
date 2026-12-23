/**
 * Plugin functions file
 */
(function ($) {
    'use strict';

	// Array to store loaded post IDs
    window.loadedPosts = [];

	/**
	 * The items of a block, of one category or all of them.
	 */
	function getBlockItems( $block, category ) {
		var $items = $block.find( '.wpzoom-blocks_portfolio-block_items-list' ).children( '.wpzoom-blocks_portfolio-block_item' );
		return ! category || 'all' === category ? $items : $items.filter( '.wpzoom-blocks_portfolio-block_category-' + category );
	}

	/**
	 * Post IDs of items. Each block has its own: the same project can be in several blocks of a page.
	 */
	function getItemIds( $items ) {
		return $items.map( function () {
			var id = /wpzoom-blocks_portfolio-block_item-([0-9]+)/.exec( this.className );
			return id ? parseInt( id[1], 10 ) : null;
		} ).get();
	}

	/**
	 * Remember that the server has nothing more for this category.
	 */
	$.fn.portfolioLoadMoreEnded = function ( category ) {
		var ended = this.data( 'load-more-ended' ) || {};
		ended[ category ] = true;
		return this.data( 'load-more-ended', ended );
	};

	/**
	 * Hide the Load More button when everything is loaded, and disable it when the chosen category is.
	 */
	$.fn.portfolioLoadMoreState = function () {
		return this.each( function () {
			var $block   = $( this ),
				data     = $block.data( 'load-more' ) || {},
				ended    = $block.data( 'load-more-ended' ) || {},
				current  = $block.find( '.wpzoom-blocks_portfolio-block_filter .current-cat' ).attr( 'class' ) || '',
				category = /cat-item-([0-9]+)/.exec( current ),
				total    = /cat-posts-total-([0-9]+)/.exec( current ),
				allDone  = ended.all || getBlockItems( $block ).length >= data.total,
				catDone  = category && ( ended[ category[1] ] || ( total && getBlockItems( $block, category[1] ).length >= parseInt( total[1], 10 ) ) ),
				$buttons = $block.find( '.wpzoom-blocks_portfolio-block_show-more, .wpzoom-blocks_portfolio-block-pro_show-more' );

			$buttons.toggle( ! allDone );
			$buttons.children( '.wpz-portfolio-button__link' ).toggleClass( 'disabled', !! catDone );
		} );
	};

	$.fn.magnificPopupCallbackforPortfolioBlock = function(){

        this.magnificPopup({
            disableOn: function() { if( $(window).width() < 0) { return false; } return true; },
            type: 'image',
            gallery: {
                enabled: true,
            },
            image: {
                titleSrc: function (item) {

                    let $el = this.currItem.el,
                    	$popover_content = $el.closest('.portfolio-block-entry-thumbnail-popover-content'),
                    	$link = $popover_content.find('.portfolio_item-title a'),
                    	$title = $link.html(),
                    	$href = $link.attr('href'),
                    	show_caption = $popover_content.data('show-caption');

                    if ( show_caption ) {
                        return '<a href="' + $href + '">' + $title + '</a>';
                    }
                }
            },
            iframe: {
                markup: '<div class="mfp-iframe-scaler">'+
                '<div class="mfp-close"></div>'+
                '<iframe class="mfp-iframe" frameborder="0" allow="autoplay" allowfullscreen></iframe>'+
                '<div class="mfp-bottom-bar"><div class="mfp-title"></div></div>'+
                '</div>',
                callbacks: {

                },
                patterns: {
                    vimeo: {
                        index: 'vimeo.com/',
                        id: function(url) {
                            // Handle vimeo.com/ID, vimeo.com/ID/HASH and player.vimeo.com/video/ID?h=HASH (private links).
                            var m = url.match(/vimeo\.com\/(?:.*?\/)?(\d+)(?:\/([a-z0-9]+))?/i);
                            if (!m) return null;
                            var hash = m[2] || (url.match(/[?&]h=([a-z0-9]+)/i) || [])[1] || '';
                            return m[1] + '?autoplay=1' + (hash ? '&h=' + hash : '');
                        },
                        src: '//player.vimeo.com/video/%id%'
                    },
                    youtu: {
                        index: 'youtu.be',
                        id: function( url ) {
                            // Capture everything after the hostname, excluding possible querystrings.
                            var m = url.match( /^.+youtu.be\/([^?]+)/ );

                            if ( null !== m ) {
                                return m[1];
                            }

                            return null;
                        },
                        // Use the captured video ID in an embed URL.
                        // Add/remove querystrings as desired.
                        src: '//www.youtube.com/embed/%id%?autoplay=1&rel=0'
                    }
                }
            },
            mainClass: 'mfp-fade',
            removalDelay: 160,
            preloader: false,
            fixedContentPos: false,
            callbacks: {
                change: function() {
                    if(this.currItem.type === 'inline'){
                        $(this.content).find('video')[0].play();
                    }
                },
                beforeClose: function () {
                    if (this.currItem.type === 'inline') {
                        var $video = $(this.content).find('video');

                        if ($video.length) {
                            var videoElement = $video[0];

                            var currentSrc = videoElement.currentSrc;
                            videoElement.pause();
                            videoElement.currentTime = 0;
                            videoElement.src = '';
                            videoElement.src = currentSrc;
                        }
                    }
                },
                markupParse: function (template, values, item) {

                    if ( item.type === 'iframe' ) {

                        let $el = item.el,
							$popover_content = $el.closest('.portfolio-block-entry-thumbnail-popover-content'),
							$link = $el.closest('.portfolio-block-entry-thumbnail-popover-content').find('.portfolio_item-title a'),
							$title = $link.html(),
							$href = $link.attr('href'),
							show_caption = $popover_content.data('show-caption');

                        if ( show_caption ) {
                            values.title = '<a href="' + $href + '">' + $title + '</a>';
                        }
                    }

                }
            }
        });
    };

    var $document = $(document);
    var $window = $(window);

    /**
     * Document ready (jQuery)
     */
	$(function () {

        $('.entry-cover').find('.portfolio-block-popup-video').magnificPopupCallbackforPortfolioBlock();
		$('.wpzoom-blocks_portfolio-block').each(function(){
            $(this).find('.portfolio_item .portfolio-block-popup-video').magnificPopupCallbackforPortfolioBlock();
        });

        /**
         * "Make Entire Item Clickable" → "Open Lightbox" action.
         *
         * Magnific Popup is bound directly to the lightbox icon anchors
         * (.portfolio-block-popup-video in the free plugin,
         * .portfolio-pro-popup-video in Pro). When a block opts into the
         * lightbox action, forward a click anywhere on the item to that
         * anchor so the whole card opens the image (free) or video (Pro)
         * lightbox. Delegated on document so it also covers items added
         * later via Load More / category filtering. This script is always
         * enqueued (even when Pro is active), so a single handler here
         * covers both plugins.
         */
        $document.on('click', '.entire-item-action-lightbox .portfolio_item', function( e ) {
            // Clicked a lightbox trigger directly (default image/video icon or
            // the Pro album button) — let Magnific Popup handle it.
            if ( $( e.target ).closest('.portfolio-block-popup-video, .portfolio-pro-popup-video, .portfolio-pro-popup-album').length ) {
                return;
            }
            // Prefer the album trigger when the item is a Pro album, so the
            // whole card opens the album gallery rather than the hidden
            // featured-image link that joins the default lightbox gallery.
            var $lightbox = $(this).find('.portfolio-pro-popup-album.popup_album_icon').first();
            if ( ! $lightbox.length ) {
                $lightbox = $(this).find('.portfolio-block-popup-video, .portfolio-pro-popup-video').first();
            }
            // No lightbox on this item (e.g. lightbox disabled) — fall back
            // to the item's default link behaviour.
            if ( ! $lightbox.length ) {
                return;
            }
            e.preventDefault();
            $lightbox.trigger('click');
        });

		/**
		 * Portfolio Block Filter click.
		 */
		$('.wpzoom-blocks_portfolio-block_filter ul').portfolioBlockFilter();

		//Apply Masonry
		let container = document.getElementsByClassName('wpzoom-blocks_portfolio-block');
		[].forEach.call(container, function(el) {
			if( el.classList.contains( 'layout-masonry' ) ) {
				var elem = el.querySelector('.wpzoom-blocks_portfolio-block_items-list');
				var msnry = new Masonry( elem, {
					// options
					itemSelector: '.wpzoom-blocks_portfolio-block_item',
					// percentPosition lets Masonry reflow when the items'
					// CSS width changes via responsive media queries — the
					// default (false) caches a pixel column-width at init
					// time and items keep their original left positions
					// even after a window resize that triggers new CSS
					// widths.
					percentPosition: true,
				});

				// element
				imagesLoaded( el ).on( 'progress', function() {
					msnry.layout();
				});
			}
		});

		// Debounced window resize handler: Masonry's own resize listener
		// recomputes layout but doesn't always re-measure column widths
		// when items grow/shrink via @media. Force a clean recalc by
		// destroying and recreating each instance on resize.
		var __wpzMasonryResizeTimer;
		window.addEventListener('resize', function () {
			clearTimeout( __wpzMasonryResizeTimer );
			__wpzMasonryResizeTimer = setTimeout( function () {
				var lists = document.querySelectorAll( '.wpzoom-blocks_portfolio-block.layout-masonry .wpzoom-blocks_portfolio-block_items-list' );
				[].forEach.call( lists, function ( list ) {
					try {
						var existing = ( window.Masonry && window.Masonry.data ) ? window.Masonry.data( list ) : null;
						if ( existing && existing.destroy ) { existing.destroy(); }
						new Masonry( list, {
							itemSelector: '.wpzoom-blocks_portfolio-block_item',
							percentPosition: true,
						} );
					} catch ( e ) {}
				} );
			}, 180 );
		} );

		initPortfolio();

		/**
		 * Load more stuff.
		 */
		var portfolioBlocks = $('.wpzoom-blocks_portfolio-block');
		portfolioBlocks.each(function () {

			let $this = $(this),
				$portfolioList    = $this.children('.wpzoom-blocks_portfolio-block_items-list'),
				portfolioData     = $this.data( 'load-more' ),

				loadMoreContainer = $this.find( '.wpzoom-blocks_portfolio-block_show-more' ),
				btnLoadMore       = loadMoreContainer.children( '.wpz-portfolio-button__link' ),
				btnLoadMoreText   = btnLoadMore.html();

				var post_filter_regex = /wpzoom-blocks_portfolio-block_item-([0-9]+)/gi;
				var tax_filter_regex = /cat-item-([0-9]+)/gi;

				var $newItems = $portfolioList.find('.wpzoom-blocks_portfolio-block_item');

				//exclude new items from the next query
				if( $newItems ) {
					var newPosts = [];
					$newItems.each(function() {
						var postID = post_filter_regex.exec( $(this).attr( 'class' ) );
						post_filter_regex.lastIndex = 0;
						newPosts.push( postID[1] );
						loadedPosts.push( parseInt( postID[1] ) );
					}); 

				};

				btnLoadMore.on( 'click', function(e) {

					e.preventDefault();
					var $currentCat = $this.find('.wpzoom-blocks_portfolio-block_filter .current-cat');
					var category_id = 'all';
					var requestData = $.extend( {}, portfolioData );

					// Only override categories if a specific (non-All) filter tab is selected
					if ( $currentCat.length && !$currentCat.hasClass('cat-item-all') ) {
						var catID = tax_filter_regex.exec( $currentCat.attr('class') );
						tax_filter_regex.lastIndex = 0;

						category_id = ( null == catID ) ? 'all' : catID[1];

						if( undefined !== category_id && 'all' !== category_id ) {
							requestData.categories = [ category_id ];
						}
					}

					btnLoadMore.html( WPZoomPortfolioBlock.loadingString );

					$.post(
						WPZoomPortfolioBlock.ajaxURL,
						{
							action: 'wpzoom_load_more_items',
							posts_data: JSON.stringify( requestData ),
							exclude: getItemIds( getBlockItems( $this ) ),
						},
						function( data, status, code ) {
							
							if ( status == 'success' ) {

								var $newItems = $(data).find('.wpzoom-blocks_portfolio-block_item');
								if ( $newItems.length < requestData.per_page ) {
									$this.portfolioLoadMoreEnded( category_id );
								}
								$newItems.find('article').removeClass('hentry').addClass('portfolio_item');
								$portfolioList.append( $newItems );

								//exclude new items from the next query
								if( $newItems ) {
									var newPosts = [];
									var exPosts = $this.attr( 'data-exclude-posts' );
									
									$newItems.each(function() {
										var postID = post_filter_regex.exec( $(this).attr( 'class' ) );
										post_filter_regex.lastIndex = 0;
										newPosts.push( postID[1] );
										loadedPosts.push( parseInt( postID[1] ) );
									}); 

								};

 								let filterTrigger = $this.find( '.wpzoom-blocks_portfolio-block_filter .current-cat a' );
								if( !$this.hasClass( 'layout-masonry' ) && typeof( filterTrigger ) != 'undefined' && filterTrigger != null ) {
									filterTrigger.click();
								};
	
								let container = document.getElementsByClassName('wpzoom-blocks_portfolio-block');
								[].forEach.call(container, function(el) {
									if( el.classList.contains( 'layout-masonry' ) ) {
										var elem = el.querySelector('.wpzoom-blocks_portfolio-block_items-list');
										var msnry = new Masonry( elem, {
											// options
											itemSelector: '.wpzoom-blocks_portfolio-block_item',
											percentPosition: true,
										});

										// element
										imagesLoaded( el ).on( 'progress', function() {
											msnry.layout();
										});
									}
								});

								//trigger jetpack lazy images event
								$( 'body' ).trigger( 'jetpack-lazy-images-load');
								$portfolioList.find('.portfolio_item .portfolio-block-popup-video').magnificPopupCallbackforPortfolioBlock();
								

								$this.portfolioLoadMoreState();

								btnLoadMore.html( btnLoadMoreText );
	
							}
						}
					);
				
				});
		});

	});

	/**
	 * Portfolio Block Filter click function.
	 */
	$.fn.portfolioBlockFilter = function () {

		return this.each(function () {
			let $this = $(this),
				$taxs = $this.find('li'),
				$portfolioWrapper = $(this).closest('.wpzoom-blocks_portfolio-block'),
				$portfolio = $portfolioWrapper.find('.wpzoom-blocks_portfolio-block_items-list'),
				perPage = $portfolioWrapper.data('load-more').per_page,

				loadMoreContainer = $portfolioWrapper.find( '.wpzoom-blocks_portfolio-block_show-more' ),
				btnLoadMorePro    = $portfolioWrapper.find( '.wpzoom-blocks_portfolio-block-pro_show-more' ).children( '.wpz-portfolio-button__link' ),
				btnLoadMore       = loadMoreContainer.children( '.wpz-portfolio-button__link' ),
				btnLoadMoreText   = btnLoadMore.html();

			var tax_filter_regex = /cat-item-([0-9]+)/gi;
			var tax_total_regex = /cat-posts-total-([0-9]+)/gi;

			//Filtering of the portfolio items
			$taxs.on( 'click', function ( event ) {
				event.preventDefault();
				
				$this = $(this);

				$taxs.removeClass( 'current-cat' );
				$this.addClass( 'current-cat' );

				var catID = tax_filter_regex.exec($this.attr('class'));
				tax_filter_regex.lastIndex = 0;

				var taxTotalPosts = tax_total_regex.exec($this.attr('class'));
				tax_total_regex.lastIndex = 0;

				var filter;

				if ( catID === null ) {
					filter = '.wpzoom-blocks_portfolio-block_item';
				} else {
					filter = '.wpzoom-blocks_portfolio-block_category-' + catID[1];
				}

				var category_id = ( null == catID ) ? 'all' : catID[1];

				if ( category_id == 'all' && $portfolio.attr('data-subcategory') ) {
					category_id = $portfolio.attr('data-subcategory');
				}

				//get total posts for category
				var category_total = ( null == taxTotalPosts ) ? $portfolioWrapper.data( 'load-more' ).total : taxTotalPosts[1];

				let show = 'all' == category_id ? $portfolio.find( '[data-category]' ) : $portfolio.find( '.wpzoom-blocks_portfolio-block_category-' + category_id + '' ),
			    	hide = 'all' == category_id ? null : $portfolio.find( '[data-category]:not(.wpzoom-blocks_portfolio-block_category-' + category_id + ')' );

				var items_number = $taxs.siblings( '.current-cat' ).attr( 'data-counter' );
				var filteredItems = $( filter );

				let toLoad = 0;

				var items_left = category_total - show.length;

				//Check if we need to load more items
				if( show.length < perPage ) {
					toLoad = perPage - show.length;
					if( toLoad > items_left ) {
						toLoad = items_left;
					}
				}

				if(  $portfolioWrapper.hasClass( 'ajax-load-items' ) ) {
					if( 0 == show.length ) {
						$this.getPortfolioFilteredItems( perPage );
					} 
					else if( toLoad > 0 ) {
						$this.getPortfolioFilteredItems( toLoad );
					}
				}

				show.find('.portfolio-block-popup-video').magnificPopupCallbackforPortfolioBlock();
				show.find('.portfolio-pro-popup-video').magnificPopupCallbackforPortfolioBlock();

				//Show items
				show.each(function () {

					var item = $(this);
					
					if( item.hasClass( 'fade-out' ) )  {
						item.removeClass( 'fade-out' );
					}

					if( !item.hasClass( 'fade-in' ) )  {
						item.addClass( 'fade-in' );
					}
				
				});				

				//Hide items
				if ( null !== hide ) {
					hide.each(function () {

						var item = $(this);
						
						// It fades in when it comes back.
						item.removeClass( 'is-first-load' );

						if( !item.hasClass( 'fade-out' ) )  {
							item.addClass( 'fade-out' );
						}
					
					});
				}

				btnLoadMore.attr( 'data-category', category_id );

				$portfolioWrapper.portfolioLoadMoreState();

			});

		});
	};

	function initPortfolio() {

		let container = document.getElementsByClassName('wpzoom-blocks_portfolio-block');
	
		[].forEach.call(container, function(el) {
	
			
			let itemsContainer = el.querySelector('.wpzoom-blocks_portfolio-block_items-list');
	
			let minHeight = itemsContainer.firstChild.offsetHeight;
			if( undefined !== minHeight ) {
				itemsContainer.style.minHeight = minHeight + 'px';
			}
	
			if( ! el.classList.contains( 'layout-masonry' ) ) {
				for (var i = 0; i < itemsContainer.children.length; i++ ) {
					var child = itemsContainer.children[i];
					if ( child.tagName == 'LI' ) {
						child.classList.add( 'fade-in', 'is-first-load' );
					}
				}
			}
	
		});
	
	}

	/**
	 * Get Portfolio Filtered Items.
	 */
	$.fn.getPortfolioFilteredItems = function ( toLoad = 0 ) {
		
		let $this = $(this),
			$portfolioWrapper = $(this).closest('.wpzoom-blocks_portfolio-block'),
			$portfolio = $portfolioWrapper.find('.wpzoom-blocks_portfolio-block_items-list'),
			$preloader = $portfolio.find('.wpzoom-preloader-container'),
			exclude = $portfolioWrapper.data( 'exclude-posts' ),

			//Load More Button
			loadMoreContainer = $portfolioWrapper.find( '.wpzoom-blocks_portfolio-block_show-more' ),
			btnLoadMorePro    = $portfolioWrapper.find( '.wpzoom-blocks_portfolio-block-pro_show-more' ).children( '.wpz-portfolio-button__link' ),
			btnLoadMore       = loadMoreContainer.children( '.wpz-portfolio-button__link' ),
			btnLoadMoreText   = btnLoadMore.html();
			
			$preloader.css({ display: 'flex' });

		let portfolioData     = $.extend( {}, $portfolioWrapper.data( 'load-more' ) );
		
		var tax_filter_regex  = /cat-item-([0-9]+)/gi;
		var post_filter_regex = /wpzoom-blocks_portfolio-block_item-([0-9]+)/gi;
		var tax_total_regex = /cat-posts-total-([0-9]+)/gi;

		var catID = tax_filter_regex.exec( $this.attr( 'class' ) );
		tax_filter_regex.lastIndex = 0;

		var filter;

		var taxTotalPosts = tax_total_regex.exec($this.attr('class'));
		tax_total_regex.lastIndex = 0;

		if ( catID === null ) {
			filter = '.wpzoom-blocks_portfolio-block_item';
		} else {
			filter = '.wpzoom-blocks_portfolio-block_category-' + catID[1];
		}

		var category_id = ( null == catID ) ? 'all' : catID[1];
		
		//get total posts for category
		var category_total = ( null == taxTotalPosts ) ? 'all' : taxTotalPosts[1];

		if ( category_id == 'all' && $portfolio.attr('data-subcategory') ) {
			category_id = $portfolio.attr('data-subcategory');
		}
		
		if ( 'all' !== category_id ) {
			portfolioData.categories = [ category_id ];
		}
		
		if( toLoad && undefined !== toLoad && toLoad > 0 ) {
			portfolioData.per_page = toLoad;
		}
		
		$.post(
			WPZoomPortfolioBlock.ajaxURL,
			{
				action: 'wpzoom_load_more_items',
				posts_data: JSON.stringify( portfolioData ),
				exclude: getItemIds( getBlockItems( $portfolioWrapper ) ),
				offset: 0,
			},
			function( data, status, code ) {
				
				if ( status == 'success' ) {
					
					//append new items
					var $newItems = $( data).find('.wpzoom-blocks_portfolio-block_item' );
					if ( $newItems.length < portfolioData.per_page ) {
						$portfolioWrapper.portfolioLoadMoreEnded( category_id );
					}
					$newItems.addClass( 'fade-in' );
					$newItems.find('article').removeClass('hentry').addClass('portfolio_item');
					$preloader.hide();
					$portfolio.append( $newItems );
					
					$newItems.find('.portfolio_item .portfolio-block-popup-video').magnificPopupCallbackforPortfolioBlock();
					$newItems.find('.portfolio_item .portfolio-pro-popup-video').magnificPopupCallbackforPortfolioBlock();
					

					//exclude new items from the next query
					if( $newItems ) {
						var newPosts = [];
						var exPosts = $portfolioWrapper.attr( 'data-exclude-posts' );
						
						$newItems.each(function() {
							var postID = post_filter_regex.exec( $(this).attr( 'class' ) );
							post_filter_regex.lastIndex = 0;
							newPosts.push( postID[1] );
							loadedPosts.push( parseInt( postID[1] ) );
						}); 

					};

					$portfolioWrapper.portfolioLoadMoreState();

					let container = document.getElementsByClassName('wpzoom-blocks_portfolio-block');
					[].forEach.call(container, function(el) {
						if( el.classList.contains( 'layout-masonry' ) ) {
							var elem = el.querySelector('.wpzoom-blocks_portfolio-block_items-list');
							var msnry = new Masonry( elem, {
								// options
								itemSelector: '.wpzoom-blocks_portfolio-block_item',
								percentPosition: true,
							});

							// element
							imagesLoaded( el ).on( 'progress', function() {
								msnry.layout();
							});
						}
					});

					//trigger jetpack lazy images event
					$( 'body' ).trigger( 'jetpack-lazy-images-load');

				}
			}
		);

	};

})(jQuery);