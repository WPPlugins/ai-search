/**
 * AI Search Box - live dropdown.
 *
 * Two phases, so typing stays free:
 *   1. every keystroke (debounced) asks for keyword matches, which cost
 *      no embedding at all;
 *   2. when typing stops, one "full" request adds the AI suggestions
 *      underneath the results already on screen.
 *
 * @since 1.33.0
 */
( function () {
	var DEBOUNCE_KEYWORD = 180;
	var DEBOUNCE_FULL = 400;
	var MIN_CHARS = 3;

	function esc( value ) {
		var div = document.createElement( 'div' );
		div.textContent = value == null ? '' : String( value );
		return div.innerHTML;
	}

	function initBox( root ) {
		var config;
		try {
			config = JSON.parse( root.getAttribute( 'data-ai-search-box' ) || '{}' );
		} catch ( e ) {
			return;
		}

		var input = root.querySelector( '.ai-search-box__input' );
		var list = root.querySelector( '.ai-search-box__results' );
		var status = root.querySelector( '[data-ai-search-status]' );
		var form = root.querySelector( '.ai-search-box__form' );
		if ( ! input || ! list ) {
			return;
		}

		// Overlay mode: the same box, opened by a trigger elsewhere on the
		// page. Focus moves in on open and back to the trigger on close.
		if ( config.overlay ) {
			var trigger = document.querySelector( '[data-ai-search-trigger="' + config.overlay + '"]' );
			var closeBtn = root.querySelector( '.ai-search-overlay__close' );

			var openOverlay = function ( event ) {
				if ( event ) {
					event.preventDefault();
				}
				root.hidden = false;
				document.body.classList.add( 'ai-search-overlay-open' );
				input.focus();
			};
			var closeOverlay = function () {
				root.hidden = true;
				document.body.classList.remove( 'ai-search-overlay-open' );
				if ( trigger ) {
					trigger.focus();
				}
			};

			if ( trigger ) {
				trigger.addEventListener( 'click', openOverlay );
			}
			if ( closeBtn ) {
				closeBtn.addEventListener( 'click', closeOverlay );
			}
			root.addEventListener( 'click', function ( event ) {
				if ( event.target === root ) {
					closeOverlay();
				}
			} );
			// First Escape dismisses the suggestions, a second one closes the
			// overlay. The input's own handler runs first and hides the
			// list, so read the state BEFORE it does - hence capture phase.
			root.addEventListener(
				'keydown',
				function ( event ) {
					if ( event.key !== 'Escape' ) {
						return;
					}
					if ( ! list.hidden ) {
						return; // let the input handler dismiss the list
					}
					closeOverlay();
				},
				true
			);
		}

		var keywordTimer = null;
		var fullTimer = null;
		var keywordController = null;
		var fullController = null;
		var activeIndex = -1;
		var lastQuery = '';

		function close( discard ) {
			list.hidden = true;
			if ( discard ) {
				list.innerHTML = '';
			}
			input.setAttribute( 'aria-expanded', 'false' );
			input.removeAttribute( 'aria-activedescendant' );
			activeIndex = -1;
		}

		function options() {
			return list.querySelectorAll( '[role="option"]' );
		}

		function setActive( index ) {
			var items = options();
			if ( ! items.length ) {
				return;
			}
			if ( index < 0 ) {
				index = items.length - 1;
			}
			if ( index >= items.length ) {
				index = 0;
			}
			items.forEach( function ( item, i ) {
				item.classList.toggle( 'is-active', i === index );
				item.setAttribute( 'aria-selected', i === index ? 'true' : 'false' );
			} );
			activeIndex = index;
			input.setAttribute( 'aria-activedescendant', items[ index ].id );
			items[ index ].scrollIntoView( { block: 'nearest' } );
		}

		function itemMarkup( result, index, idBase ) {
			var media = '';
			if ( config.showImages && result.image ) {
				media = '<img class="ai-search-box__thumb" src="' + esc( result.image ) + '" alt="" loading="lazy" width="44" height="44" />';
			} else if ( config.showImages ) {
				media = '<span class="ai-search-box__thumb ai-search-box__thumb--empty" aria-hidden="true"></span>';
			}

			var meta = '';
			if ( config.showPrice && result.price ) {
				meta += '<span class="ai-search-box__price">' + esc( result.price ) + '</span>';
			}
			if ( config.showBadges && result.tier ) {
				meta += '<span class="ai-search-box__tier ai-search-box__tier--' + esc( result.tier ) + '">' + esc( result.tier ) + '</span>';
			}

			// One row per product: thumbnail, title, then price pushed to
			// the right. Anything stacked here makes the list read as a
			// pile of blocks instead of a list.
			return (
				'<a class="ai-search-box__item" role="option" aria-selected="false" id="' + idBase + '-opt-' + index + '" href="' + esc( result.url ) + '">' +
				media +
				'<span class="ai-search-box__title">' + esc( result.title ) + '</span>' +
				( meta ? '<span class="ai-search-box__meta">' + meta + '</span>' : '' ) +
				'</a>'
			);
		}

		// The AI tier is the part shoppers do not expect, so it gets a quiet
		// label when it appears below results the keyword pass already found.
		// No label when AI is all there is - there is nothing to contrast it
		// with, and a lone heading just adds noise.
		function groupMarkup( results, idBase ) {
			var html = '';
			var labelled = false;
			var hasNonAi = results.some( function ( result ) {
				return 'ai' !== result.tier;
			} );

			results.forEach( function ( result, index ) {
				if ( hasNonAi && ! labelled && 'ai' === result.tier ) {
					html += '<p class="ai-search-box__group">' + esc( config.i18n.aiSuggestions ) + '</p>';
					labelled = true;
				}
				html += itemMarkup( result, index, idBase );
			} );

			return html;
		}

		function render( results, query, isPartial ) {
			var idBase = input.id;
			if ( ! results.length ) {
				// Nothing found: say so rather than leaving the shopper
				// staring at an empty box. During the keyword phase the
				// AI pass may still rescue the query, so keep any results
				// already on screen and only show the empty state when
				// there is nothing to keep.
				if ( isPartial && list.innerHTML && ! list.hidden ) {
					return;
				}
				list.innerHTML = '<p class="ai-search-box__empty">'
					+ esc( isPartial ? config.i18n.searching : config.i18n.noResults )
					+ '</p>';
				list.hidden = false;
				input.setAttribute( 'aria-expanded', 'true' );
				status.textContent = config.i18n.noResults;
				return;
			}

			var html = groupMarkup( results, idBase );

			html += '<a class="ai-search-box__all" href="' + esc( form.action + '?s=' + encodeURIComponent( query ) + ( config.postType ? '&post_type=' + encodeURIComponent( config.postType ) : '' ) ) + '">' + esc( config.i18n.seeAll ) + '</a>';

			list.innerHTML = html;
			list.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			activeIndex = -1;
			input.removeAttribute( 'aria-activedescendant' );
			status.textContent = ( config.i18n.resultsFound || '%d results' ).replace( '%d', results.length );
		}

		function request( query, mode, controllerSetter ) {
			var url =
				config.endpoint +
				'?q=' + encodeURIComponent( query ) +
				'&mode=' + mode +
				'&limit=' + ( config.limit || 6 ) +
				( config.postType ? '&post_type=' + encodeURIComponent( config.postType ) : '' );

			var controller = window.AbortController ? new AbortController() : null;
			controllerSetter( controller );

			return fetch( url, controller ? { signal: controller.signal } : undefined )
				.then( function ( response ) {
					return response.ok ? response.json() : null;
				} )
				.catch( function () {
					return null;
				} );
		}

		function search( query ) {
			// Phase one: free keyword matches, fast.
			request( query, 'keyword', function ( c ) {
				if ( keywordController ) {
					keywordController.abort();
				}
				keywordController = c;
			} ).then( function ( data ) {
				if ( ! data || data.query !== query || input.value.trim() !== query ) {
					return;
				}
				render( data.results || [], query, true );
			} );

			// Phase two: one embedding, only once typing settles.
			clearTimeout( fullTimer );
			fullTimer = setTimeout( function () {
				request( query, 'full', function ( c ) {
					if ( fullController ) {
						fullController.abort();
					}
					fullController = c;
				} ).then( function ( data ) {
					if ( ! data || data.query !== query || input.value.trim() !== query ) {
						return;
					}
					render( data.results || [], query, false );
				} );
			}, DEBOUNCE_FULL );
		}

		input.addEventListener( 'input', function () {
			var query = input.value.trim();
			clearTimeout( keywordTimer );

			if ( query.length < MIN_CHARS ) {
				clearTimeout( fullTimer );
				lastQuery = '';
				close( true );
				return;
			}
			// Same text as last time: no need to fetch again, but the list
			// may have been closed (Escape, a deleted character retyped),
			// so reopen what we already have instead of going silent.
			if ( query === lastQuery ) {
				if ( list.innerHTML && list.hidden ) {
					list.hidden = false;
					input.setAttribute( 'aria-expanded', 'true' );
				}
				return;
			}
			lastQuery = query;

			keywordTimer = setTimeout( function () {
				search( query );
			}, DEBOUNCE_KEYWORD );
		} );

		input.addEventListener( 'keydown', function ( event ) {
			if ( list.hidden ) {
				return;
			}
			if ( event.key === 'ArrowDown' ) {
				event.preventDefault();
				setActive( activeIndex + 1 );
			} else if ( event.key === 'ArrowUp' ) {
				event.preventDefault();
				setActive( activeIndex - 1 );
			} else if ( event.key === 'Enter' ) {
				var items = options();
				if ( activeIndex > -1 && items[ activeIndex ] ) {
					event.preventDefault();
					window.location = items[ activeIndex ].getAttribute( 'href' );
				}
			} else if ( event.key === 'Escape' ) {
				// type="search" clears itself on Escape in most browsers.
				// The first Escape should only dismiss the suggestions and
				// leave the query alone, so block that default.
				event.preventDefault();
				close();
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( ! config.overlay && ! root.contains( event.target ) ) {
				close();
			}
		} );

		input.addEventListener( 'focus', function () {
			if ( input.value.trim().length >= MIN_CHARS && list.innerHTML ) {
				list.hidden = false;
				input.setAttribute( 'aria-expanded', 'true' );
			}
		} );
	}

	document.querySelectorAll( '[data-ai-search-box]' ).forEach( initBox );
} )();
