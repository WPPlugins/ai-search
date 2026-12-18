/**
 * "Before you leave" survey when the admin deactivates AI Search.
 *
 * We intercept the click on the plugin row's Deactivate link, show the
 * modal, and only navigate to the deactivation URL AFTER the user
 * picks a reason (or clicks Skip / Cancel). This mirrors the pattern
 * used by mature freemium plugins - deactivation is never blocked, it
 * is just delayed by ~5 seconds while we ask a single question.
 *
 * All copy comes from the aiSearchDeactivation.i18n bag (localized in
 * PHP), so translations work out of the box.
 */
( function ( $ ) {
	'use strict';

	if ( typeof aiSearchDeactivation === 'undefined' ) {
		return;
	}

	var data = aiSearchDeactivation;

	// Deactivation link selector: WordPress renders the Plugins table
	// with data-plugin=<basename> on each row's action anchors. We
	// target only our own row so the modal never fires for other plugins.
	var pluginBase   = data.pluginBase;
	var deactivateEl = null;
	var pendingHref  = null;
	var submitted    = false;

	function findDeactivateAnchor() {
		var $row = $( 'tr[data-plugin="' + pluginBase + '"]' );
		if ( ! $row.length ) return $();
		return $row.find( '.deactivate a' );
	}

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function renderModalContent() {
		var $modal = $( '#ai-search-df-backdrop' );
		if ( ! $modal.length ) return $modal;

		$modal.find( '#ai-search-df-title' ).html( data.i18n.title );
		$modal.find( 'p.ai-search-df-intro' ).text( data.i18n.intro );

		var reasonsHtml = '';
		Object.keys( data.i18n.reasons ).forEach( function ( key ) {
			reasonsHtml +=
				'<label>' +
				'<input type="radio" name="ai_search_df_reason" value="' + esc( key ) + '" />' +
				'<span>' + esc( data.i18n.reasons[ key ] ) + '</span>' +
				'</label>';
		} );
		$modal.find( '.ai-search-df-reasons' ).html( reasonsHtml );

		$modal.find( '#ai-search-df-competitor label' ).text( data.i18n.competitorLabel );
		$modal.find( '#ai-search-df-comment label' ).text( data.i18n.commentLabel );

		$modal.find( '[data-df-action="submit"]' ).text( data.i18n.submit );
		$modal.find( '[data-df-action="skip"]' ).text( data.i18n.skip );
		$modal.find( '[data-df-action="cancel"]' ).text( data.i18n.cancel );

		return $modal;
	}

	function openModal( href ) {
		pendingHref = href;
		submitted   = false;

		var $modal = renderModalContent();
		if ( ! $modal.length ) {
			window.location.href = href;
			return;
		}

		$modal.addClass( 'is-open' ).attr( 'aria-hidden', 'false' );
		$modal.find( '.ai-search-df-extra' ).removeClass( 'is-visible' );
		$modal.find( 'input[type="radio"]' ).prop( 'checked', false );
		$modal.find( 'input[type="text"], textarea' ).val( '' );
		$modal.find( '.ai-search-df-modal' ).removeClass( 'is-busy' );
	}

	function closeModal() {
		$( '#ai-search-df-backdrop' ).removeClass( 'is-open' ).attr( 'aria-hidden', 'true' );
	}

	// Reveal follow-up input for "switched to another plugin". Other
	// reasons only show the free-text comment field, which is optional
	// and applies to all reasons.
	$( document ).on( 'change', 'input[name="ai_search_df_reason"]', function () {
		var reason = $( this ).val();
		$( '#ai-search-df-competitor' ).toggleClass( 'is-visible', reason === 'switched' );
		$( '#ai-search-df-comment' ).addClass( 'is-visible' );
	} );

	function proceedToDeactivate() {
		if ( pendingHref ) {
			window.location.href = pendingHref;
		}
	}

	function submit( reason ) {
		if ( submitted ) return;
		submitted = true;

		var $modal = $( '#ai-search-df-backdrop' );
		$modal.find( '.ai-search-df-modal' ).addClass( 'is-busy' );

		var payload = {
			action:     data.action,
			nonce:      data.nonce,
			reason:     reason,
			competitor: $( '#ai-search-df-competitor input' ).val() || '',
			comment:    $( '#ai-search-df-comment textarea' ).val() || '',
		};

		// Fire-and-forget: no matter what the service returns, we
		// deactivate. Never hold the user hostage on a network error.
		$.post( data.ajaxUrl, payload ).always( proceedToDeactivate );

		// Safety net: if the request hangs beyond 3s, deactivate anyway.
		setTimeout( proceedToDeactivate, 3000 );
	}

	$( document ).on( 'click', '#ai-search-df-backdrop [data-df-action="submit"]', function ( e ) {
		e.preventDefault();
		var reason = $( 'input[name="ai_search_df_reason"]:checked' ).val();
		if ( ! reason ) {
			// No selection: nudge instead of blocking. If they insist by
			// clicking again without picking, treat it as skipped.
			var $reasons = $( '.ai-search-df-reasons' );
			if ( $reasons.data( 'nudged' ) ) {
				submit( 'skipped' );
				return;
			}
			$reasons.data( 'nudged', true );
			$reasons.css( 'outline', '2px solid #f59f00' ).css( 'border-radius', '6px' );
			setTimeout( function () { $reasons.css( 'outline', '' ); }, 900 );
			return;
		}
		submit( reason );
	} );

	$( document ).on( 'click', '#ai-search-df-backdrop [data-df-action="skip"]', function ( e ) {
		e.preventDefault();
		submit( 'skipped' );
	} );

	$( document ).on( 'click', '#ai-search-df-backdrop [data-df-action="cancel"]', function ( e ) {
		e.preventDefault();
		pendingHref = null;
		closeModal();
	} );

	// Backdrop click = cancel. Do NOT dismiss when clicking inside the
	// modal itself.
	$( document ).on( 'click', '#ai-search-df-backdrop', function ( e ) {
		if ( e.target && e.target.id === 'ai-search-df-backdrop' ) {
			pendingHref = null;
			closeModal();
		}
	} );

	// Wire the intercept once the DOM is ready. The plugins.php table is
	// server-rendered so no MutationObserver is needed.
	$( function () {
		deactivateEl = findDeactivateAnchor();
		if ( ! deactivateEl.length ) return;

		deactivateEl.on( 'click', function ( e ) {
			var href = $( this ).attr( 'href' );
			if ( ! href ) return;
			e.preventDefault();
			openModal( href );
		} );
	} );

} )( jQuery );
