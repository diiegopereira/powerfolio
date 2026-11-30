/* PowerFolio Templates screen (DOTREX-23/24): Free/PRO filter, copy shortcode, page preview, demo removal. */
( function () {
	'use strict';

	var i18n = window.powerfolioTemplates || { copied: 'Copied!', copyFailed: 'Press Ctrl+C to copy' };

	document.addEventListener( 'click', function ( event ) {
		var filter = event.target.closest( '[data-pf-filter]' );
		if ( filter ) {
			var value = filter.getAttribute( 'data-pf-filter' );
			document.querySelectorAll( '[data-pf-filter]' ).forEach( function ( button ) {
				var active = button === filter;
				button.classList.toggle( 'is-active', active );
				button.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );
			document.querySelectorAll( '.powerfolio-template-card' ).forEach( function ( card ) {
				card.hidden = 'all' !== value && card.getAttribute( 'data-tier' ) !== value;
			} );
			return;
		}

		// Full pages: long preview in a dialog (DOTREX-24).
		var zoom = event.target.closest( '[data-pf-preview]' );
		var dialog = document.querySelector( '[data-pf-preview-dialog]' );
		if ( zoom && dialog && dialog.showModal ) {
			dialog.querySelector( '[data-pf-preview-image]' ).src = zoom.getAttribute( 'data-pf-preview' );
			dialog.querySelector( '[data-pf-preview-image]' ).alt = zoom.getAttribute( 'data-pf-preview-name' );
			dialog.querySelector( '[data-pf-preview-title]' ).textContent = zoom.getAttribute( 'data-pf-preview-name' );
			dialog.querySelector( '.powerfolio-page-preview__body' ).scrollTop = 0;
			dialog.showModal();
			return;
		}
		if ( dialog && ( event.target.closest( '[data-pf-preview-close]' ) || event.target === dialog ) ) {
			dialog.close();
			return;
		}

		var copy = event.target.closest( '[data-pf-copy]' );
		if ( ! copy ) {
			return;
		}

		var input = copy.parentNode.querySelector( 'input' );
		var label = copy.textContent;
		var done = function ( text ) {
			copy.textContent = text;
			setTimeout( function () { copy.textContent = label; }, 1800 );
		};

		input.select();
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( input.value ).then( function () { done( i18n.copied ); }, function () { done( i18n.copyFailed ); } );
			return;
		}
		try {
			done( document.execCommand( 'copy' ) ? i18n.copied : i18n.copyFailed );
		} catch ( e ) {
			done( i18n.copyFailed );
		}
	} );

	// Remove demo content: ask before submitting (DOTREX-24).
	document.addEventListener( 'submit', function ( event ) {
		var form = event.target.closest( '[data-pf-confirm]' );
		if ( ! form ) {
			return;
		}
		if ( ! window.confirm( form.getAttribute( 'data-pf-confirm' ) ) ) {
			event.preventDefault();
			return;
		}
		form.querySelector( '[data-pf-confirm-field]' ).value = '1';
	} );
}() );
