/**
 * Settings screen enhancements. The screen still works as a plain form without this file.
 */
( function () {
	'use strict';

	var CONFIG = window.pragmaAcbAdmin || {};
	var I18N = CONFIG.i18n || {};
	var root = document.querySelector( '.pragma-acb-settings' );

	if ( ! root ) {
		return;
	}

	function $( selector, context ) {
		return ( context || root ).querySelector( selector );
	}

	function $$( selector, context ) {
		return Array.prototype.slice.call( ( context || root ).querySelectorAll( selector ) );
	}

	function sprintf( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var index = 0;
		return String( text ).replace( /%(\d+\$)?[sd]/g, function ( match, position ) {
			var value = position ? args[ parseInt( position, 10 ) - 1 ] : args[ index++ ];
			return value === undefined ? match : value;
		} );
	}

	/* ---------------------------------------------------------------------
	 * Tooltips: Escape closes an open one, as per WCAG 1.4.13.
	 * ------------------------------------------------------------------- */
	/**
	 * Keeps a tooltip inside the visible content area: narrows it on small screens,
	 * shifts it sideways just enough (the arrow stays on its icon), and opens it below
	 * when it would run under the admin bar.
	 */
	function placeTip( tip ) {
		var bubble = $( '.pragma-acb-tip__bubble', tip );
		var content = document.getElementById( 'wpbody-content' ) || document.body;
		var minLeft = Math.max( 0, content.getBoundingClientRect().left ) + 8;
		var maxRight = document.documentElement.clientWidth - 8;
		var adminBar = document.getElementById( 'wpadminbar' );
		var minTop = ( adminBar ? adminBar.getBoundingClientRect().bottom : 0 ) + 8;
		var shift = 0;

		tip.classList.remove( 'is-below' );
		bubble.style.maxWidth = Math.max( 160, Math.min( 300, maxRight - minLeft ) ) + 'px';

		// Worked out from the icon's position and the bubble's size, never from the bubble's own
		// on-screen box: that box is mid-animation from the previous hover and would carry its old shift.
		var anchor = tip.getBoundingClientRect();
		var width = bubble.offsetWidth;
		var left = anchor.left + ( anchor.width / 2 ) - ( width / 2 );
		var right = left + width;
		var top = anchor.top - 8 - bubble.offsetHeight;

		if ( left < minLeft ) {
			shift = minLeft - left;
		} else if ( right > maxRight ) {
			shift = maxRight - right;
		}

		// A plain margin applies at once; the arrow moves back by the same amount to stay on its icon.
		bubble.style.marginLeft = Math.round( shift ) + 'px';
		bubble.style.setProperty( '--pragma-acb-shift', Math.round( shift ) + 'px' );

		if ( top < minTop ) {
			tip.classList.add( 'is-below' );
		}
	}

	$$( '.pragma-acb-tip' ).forEach( function ( tip ) {
		var button = $( '.pragma-acb-tip__button', tip );

		tip.addEventListener( 'mouseenter', function () {
			placeTip( tip );
		} );
		button.addEventListener( 'focus', function () {
			placeTip( tip );
		} );

		button.addEventListener( 'click', function () {
			tip.classList.remove( 'is-closed' );
			tip.classList.toggle( 'is-open' );
		} );
		tip.addEventListener( 'mouseleave', function () {
			tip.classList.remove( 'is-closed' );
		} );
		button.addEventListener( 'blur', function () {
			tip.classList.remove( 'is-open', 'is-closed' );
		} );
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' !== event.key ) {
			return;
		}
		$$( '.pragma-acb-tip' ).forEach( function ( tip ) {
			tip.classList.remove( 'is-open' );
			tip.classList.add( 'is-closed' );
		} );
	} );

	/* ---------------------------------------------------------------------
	 * Status badge and dependent sections follow the master switch.
	 * ------------------------------------------------------------------- */
	var master = $( '#pragma_acb_enabled' );
	var status = $( '[data-pragma-acb-status]' );

	function syncMaster() {
		if ( ! master ) {
			return;
		}
		var on = master.checked;

		if ( status ) {
			status.classList.toggle( 'is-active', on );
			status.classList.toggle( 'is-paused', ! on );
			$( '.pragma-acb-status__text', status ).textContent = on ? I18N.active : I18N.paused;
		}

		// Dimmed only, never disabled, since disabled inputs would not be submitted and would save as "off".
		$$( '[data-pragma-acb-dependent]' ).forEach( function ( section ) {
			section.classList.toggle( 'is-dimmed', ! on );
		} );
	}

	if ( master ) {
		master.addEventListener( 'change', syncMaster );
		syncMaster();
	}

	/* ---------------------------------------------------------------------
	 * Live preview of the version parameter name, plus quick picks.
	 * ------------------------------------------------------------------- */
	var paramInput = $( '[data-pragma-acb-param]' );
	var previewParam = $( '[data-pragma-acb-preview-param]' );

	function cleanParam( value ) {
		return String( value ).toLowerCase().replace( /[^a-z0-9_\-]/g, '' ).slice( 0, 20 );
	}

	function syncParam() {
		var value = cleanParam( paramInput.value ) || 'ver';
		previewParam.textContent = value;
		$$( '[data-pragma-acb-preset]' ).forEach( function ( button ) {
			var active = button.getAttribute( 'data-pragma-acb-preset' ) === value;
			button.classList.toggle( 'is-pressed', active );
			button.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
		} );
	}

	if ( paramInput && previewParam ) {
		paramInput.addEventListener( 'input', syncParam );
		$$( '[data-pragma-acb-preset]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				paramInput.value = button.getAttribute( 'data-pragma-acb-preset' );
				paramInput.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				paramInput.focus();
			} );
		} );
		syncParam();
	}

	/* ---------------------------------------------------------------------
	 * Handles and path patterns as removable tags. The textarea stays the real field.
	 * ------------------------------------------------------------------- */
	$$( '[data-pragma-acb-tags]' ).forEach( function ( tagsWrap ) {
		var textarea = $( 'textarea', tagsWrap );
		var list = document.createElement( 'ul' );
		var input = document.createElement( 'input' );
		var disallowed = '*' === tagsWrap.getAttribute( 'data-allow' ) ? /[^A-Za-z0-9_\-\.\/\*]/g : /[^A-Za-z0-9_\-\.\/@]/g;

		list.className = 'pragma-acb-tags__list';
		input.type = 'text';
		input.className = 'pragma-acb-tags__input code';
		input.id = textarea.id + '-entry';
		input.setAttribute( 'autocomplete', 'off' );
		input.setAttribute( 'spellcheck', 'false' );
		var placeholder = tagsWrap.getAttribute( 'data-placeholder' ) || '';

		var label = root.querySelector( 'label[for="' + textarea.id + '"]' );
		if ( label ) {
			label.setAttribute( 'for', input.id );
		}

		function clean( value ) {
			return value.split( /[\s,]+/ ).map( function ( item ) {
				return item.replace( disallowed, '' );
			} ).filter( Boolean );
		}

		function readTags() {
			return clean( textarea.value ).filter( function ( item, i, all ) {
				return all.indexOf( item ) === i;
			} );
		}

		function writeTags( tags ) {
			textarea.value = tags.join( '\n' );
			textarea.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			renderTags();
		}

		function renderTags() {
			var tags = readTags();

			list.innerHTML = '';
			// An example only helps while the box is empty; next to real tags it looks like a duplicate.
			input.placeholder = tags.length ? '' : placeholder;

			tags.forEach( function ( tag ) {
				var item = document.createElement( 'li' );
				var text = document.createElement( 'span' );
				var remove = document.createElement( 'button' );

				item.className = 'pragma-acb-tag';
				text.textContent = tag;
				remove.type = 'button';
				remove.className = 'pragma-acb-tag__remove';
				remove.setAttribute( 'aria-label', sprintf( I18N.removeTag, tag ) );
				remove.innerHTML = '<span aria-hidden="true">&times;</span>';
				remove.addEventListener( 'click', function () {
					writeTags( readTags().filter( function ( t ) {
						return t !== tag;
					} ) );
					input.focus();
				} );

				item.appendChild( text );
				item.appendChild( remove );
				list.appendChild( item );
			} );
		}

		function commitInput() {
			var added = clean( input.value );
			if ( added.length ) {
				writeTags( readTags().concat( added ) );
			}
			input.value = '';
		}

		input.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key || ',' === event.key ) {
				event.preventDefault();
				commitInput();
			} else if ( 'Backspace' === event.key && '' === input.value ) {
				var tags = readTags();
				tags.pop();
				writeTags( tags );
			}
		} );
		input.addEventListener( 'blur', commitInput );
		tagsWrap.addEventListener( 'click', function ( event ) {
			if ( event.target === tagsWrap || event.target === list ) {
				input.focus();
			}
		} );

		textarea.addEventListener( 'pragma-acb:refresh', renderTags );
		textarea.hidden = true;
		tagsWrap.classList.add( 'is-enhanced' );
		tagsWrap.appendChild( list );
		tagsWrap.appendChild( input );
		renderTags();
	} );

	/* ---------------------------------------------------------------------
	 * "You have unsaved changes" indicator, plus a leave-page warning.
	 * ------------------------------------------------------------------- */
	var form = $( '[data-pragma-acb-form]' );
	var dirtyNote = $( '[data-pragma-acb-dirty]' );
	var savebar = $( '[data-pragma-acb-savebar]' );
	var isDirty = false;

	function markDirty() {
		if ( isDirty ) {
			return;
		}
		isDirty = true;
		if ( dirtyNote ) {
			dirtyNote.hidden = false;
		}
		if ( savebar ) {
			savebar.classList.add( 'is-dirty' );
		}
	}

	if ( form ) {
		form.addEventListener( 'input', markDirty );
		form.addEventListener( 'change', markDirty );
		form.addEventListener( 'submit', function () {
			isDirty = false;
		} );
		window.addEventListener( 'beforeunload', function ( event ) {
			if ( isDirty ) {
				event.preventDefault();
				event.returnValue = '';
			}
		} );
	}

	/* ---------------------------------------------------------------------
	 * One-click refresh over AJAX, falling back to the normal form post.
	 * ------------------------------------------------------------------- */
	var refreshForm = $( '[data-pragma-acb-refresh-form]' );
	var refreshButton = $( '[data-pragma-acb-refresh-button]' );
	var refreshFeedback = $( '[data-pragma-acb-refresh-feedback]' );
	var lastRefresh = $( '[data-pragma-acb-last-refresh]' );

	function setFeedback( text, type ) {
		refreshFeedback.textContent = text;
		refreshFeedback.className = 'pragma-acb-refresh__feedback' + ( type ? ' is-' + type : '' );
	}

	if ( refreshForm && refreshButton && window.fetch && CONFIG.ajaxUrl ) {
		refreshForm.addEventListener( 'submit', function ( event ) {
			event.preventDefault();

			if ( refreshButton.classList.contains( 'is-busy' ) ) {
				return;
			}

			var label = $( '.pragma-acb-refresh__label', refreshButton );
			var original = label.textContent;
			var body = new window.FormData();

			body.append( 'action', CONFIG.refreshAction );
			body.append( '_ajax_nonce', CONFIG.refreshNonce );

			refreshButton.classList.add( 'is-busy' );
			refreshButton.setAttribute( 'aria-busy', 'true' );
			label.textContent = I18N.refreshing;
			setFeedback( '', '' );

			window.fetch( CONFIG.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( json ) {
					if ( ! json || ! json.success ) {
						throw new Error( 'refresh failed' );
					}
					if ( lastRefresh && json.data && json.data.lastRefresh ) {
						lastRefresh.textContent = json.data.lastRefresh;
						lastRefresh.classList.remove( 'is-flash' );
						void lastRefresh.offsetWidth; // Restart the highlight animation.
						lastRefresh.classList.add( 'is-flash' );
					}
					var cleared = json.data && json.data.cleared && json.data.cleared.length ? json.data.cleared : null;
					setFeedback( cleared ? sprintf( I18N.clearedCaches, cleared.join( ', ' ) ) : I18N.refreshed, 'success' );
					refreshButton.classList.add( 'is-done' );
					window.setTimeout( function () {
						refreshButton.classList.remove( 'is-done' );
					}, 1800 );
				} )
				.catch( function () {
					setFeedback( I18N.refreshFailed, 'error' );
				} )
				.then( function () {
					refreshButton.classList.remove( 'is-busy' );
					refreshButton.removeAttribute( 'aria-busy' );
					label.textContent = original;
				} );
		} );
	}

	/* ---------------------------------------------------------------------
	 * "Check a page": loads a page of this site and lists its CSS/JS files.
	 * ------------------------------------------------------------------- */
	var scan = $( '[data-pragma-acb-scan]' );

	if ( scan && window.fetch && window.DOMParser ) {
		var scanForm = $( '[data-pragma-acb-scan-form]', scan );
		var scanUrl = $( '[data-pragma-acb-scan-url]', scan );
		var scanButton = $( '[data-pragma-acb-scan-button]', scan );
		var scanSummary = $( '[data-pragma-acb-scan-summary]', scan );
		var scanFilters = $( '[data-pragma-acb-scan-filters]', scan );
		var scanTable = $( '[data-pragma-acb-scan-table]', scan );
		var scanBody = $( 'tbody', scanTable );
		var homeOrigin = new URL( CONFIG.homeUrl || window.location.href ).origin;
		var excluded = ( CONFIG.excluded || '' ).split( ',' ).filter( Boolean );

		scan.hidden = false;

		function classify( url, versionValue, param, handle ) {
			if ( url.origin !== homeOrigin ) {
				return 'external';
			}
			if ( /\/wp-(includes|admin)\//.test( url.pathname ) ) {
				return 'core';
			}
			if ( null === versionValue ) {
				return 'none';
			}
			if ( handle && excluded.indexOf( handle ) !== -1 ) {
				return 'other';
			}
			return /^[a-f0-9]{10}$/.test( versionValue ) ? 'plugin' : 'other';
		}

		var STATUS_LABELS = {
			plugin: I18N.statusPlugin,
			core: I18N.statusCore,
			external: I18N.statusExternal,
			other: I18N.statusOther,
			none: I18N.statusNone
		};

		function cell( row, text, className ) {
			var td = document.createElement( 'td' );
			if ( className ) {
				td.className = className;
			}
			td.textContent = text;
			row.appendChild( td );
			return td;
		}

		function applyFilter( filter ) {
			$$( 'tr', scanBody ).forEach( function ( row ) {
				var group = 'plugin' === row.getAttribute( 'data-status' ) ? 'plugin' : 'other';
				row.hidden = 'all' !== filter && group !== filter;
			} );
			$$( '[data-pragma-acb-filter]', scanFilters ).forEach( function ( button ) {
				var active = button.getAttribute( 'data-pragma-acb-filter' ) === filter;
				button.classList.toggle( 'is-pressed', active );
				button.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			} );
		}

		$$( '[data-pragma-acb-filter]', scanFilters ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				applyFilter( button.getAttribute( 'data-pragma-acb-filter' ) );
			} );
		} );

		scanForm.addEventListener( 'submit', function ( event ) {
			event.preventDefault();

			var target;
			try {
				target = new URL( scanUrl.value, CONFIG.homeUrl );
			} catch ( e ) {
				target = null;
			}

			if ( ! target || target.origin !== homeOrigin ) {
				scanSummary.textContent = I18N.scanSameSite;
				scanSummary.className = 'pragma-acb-scan__summary is-error';
				return;
			}

			var param = CONFIG.queryParam || 'ver';

			scanButton.disabled = true;
			scanSummary.textContent = I18N.scanning;
			scanSummary.className = 'pragma-acb-scan__summary';

			window.fetch( target.href, { credentials: 'same-origin', cache: 'no-store' } )
				.then( function ( response ) {
					if ( ! response.ok ) {
						throw new Error( 'HTTP ' + response.status );
					}
					return response.text();
				} )
				.then( function ( html ) {
					var doc = new window.DOMParser().parseFromString( html, 'text/html' );
					var nodes = doc.querySelectorAll( 'link[rel~="stylesheet"][href], script[src]' );
					var counted = 0;
					var ours = 0;

					scanBody.innerHTML = '';

					Array.prototype.forEach.call( nodes, function ( node ) {
						var isCss = 'LINK' === node.tagName;
						var raw = node.getAttribute( isCss ? 'href' : 'src' );
						var url;

						try {
							url = new URL( raw, target.href );
						} catch ( e ) {
							return;
						}

						// Core prints id="handle-css" / id="handle-js" on enqueued files.
						var id = node.getAttribute( 'id' ) || '';
						var handle = id.replace( /-(css|js|js-module)$/, '' );
						var versionValue = url.searchParams.get( param );
						var statusKey = classify( url, versionValue, param, handle );
						var row = document.createElement( 'tr' );
						var fileName = url.pathname.split( '/' ).pop() || url.pathname;

						row.setAttribute( 'data-status', statusKey );

						var fileCell = cell( row, '', 'pragma-acb-scan__file' );
						var link = document.createElement( 'a' );
						link.href = url.href;
						link.target = '_blank';
						link.rel = 'noopener noreferrer';
						link.textContent = fileName;
						link.title = url.href;
						fileCell.appendChild( link );

						cell( row, handle || '—', 'code' );
						cell( row, isCss ? I18N.typeCss : I18N.typeJs );
						cell( row, null === versionValue ? '—' : versionValue, 'code' );

						var statusCell = cell( row, '' );
						var pill = document.createElement( 'span' );
						pill.className = 'pragma-acb-pill pragma-acb-pill--' + statusKey;
						pill.textContent = STATUS_LABELS[ statusKey ];
						statusCell.appendChild( pill );

						scanBody.appendChild( row );
						counted++;
						if ( 'plugin' === statusKey ) {
							ours++;
						}
					} );

					scanTable.hidden = 0 === counted;
					scanFilters.hidden = 0 === counted;
					applyFilter( 'all' );
					scanSummary.textContent = counted ? sprintf( I18N.scanSummary, counted, ours ) : I18N.scanNone;
					scanSummary.className = 'pragma-acb-scan__summary' + ( counted ? ' is-success' : '' );
				} )
				.catch( function () {
					scanSummary.textContent = I18N.scanFailed;
					scanSummary.className = 'pragma-acb-scan__summary is-error';
					scanTable.hidden = true;
					scanFilters.hidden = true;
				} )
				.then( function () {
					scanButton.disabled = false;
				} );
		} );
	}

	/* ---------------------------------------------------------------------
	 * Settings and Exclusions forms save over AJAX through options.php itself,
	 * then copy back the sanitized values from the page WordPress redirects to.
	 * ------------------------------------------------------------------- */
	function showNotice( container, type, text ) {
		if ( ! container ) {
			return;
		}
		container.innerHTML = '';
		if ( ! text ) {
			return;
		}
		var notice = document.createElement( 'div' );
		var p = document.createElement( 'p' );
		notice.className = 'notice notice-' + type + ' inline pragma-acb-flash';
		p.textContent = text;
		notice.appendChild( p );
		container.appendChild( notice );
	}

	// Escapes a value for use inside a quoted attribute selector.
	function attr( value ) {
		return String( value ).replace( /["\\]/g, '\\$&' );
	}

	function syncFormFrom( formEl, doc ) {
		var fresh = doc.querySelector( '[data-pragma-acb-form]' );
		if ( ! fresh ) {
			return;
		}

		$$( 'input[name], textarea[name]', formEl ).forEach( function ( field ) {
			if ( /^(_wpnonce|_wp_http_referer|option_page|action)$/.test( field.name ) ) {
				return;
			}
			if ( 'checkbox' === field.type || 'radio' === field.type ) {
				var match = fresh.querySelector( 'input[name="' + attr( field.name ) + '"][value="' + attr( field.value ) + '"]' );
				field.checked = !! ( match && match.checked );
			} else {
				var other = fresh.querySelector( '[name="' + attr( field.name ) + '"]' );
				if ( other ) {
					field.value = 'TEXTAREA' === other.tagName ? other.value : other.getAttribute( 'value' ) || '';
					field.defaultValue = field.value;
				}
			}
			field.dispatchEvent( new Event( 'pragma-acb:refresh' ) );
		} );

		$$( '[data-pragma-acb-glance]' ).forEach( function ( count ) {
			var other = doc.querySelector( '[data-pragma-acb-glance="' + count.getAttribute( 'data-pragma-acb-glance' ) + '"]' );
			if ( other ) {
				count.textContent = other.textContent;
				count.classList.toggle( 'has-items', '0' !== other.textContent.trim() );
			}
		} );
	}

	if ( form && window.fetch && window.FormData && window.DOMParser ) {
		var saveNotice = document.createElement( 'div' );
		saveNotice.className = 'pragma-acb-savebar__result';
		saveNotice.setAttribute( 'role', 'status' );
		saveNotice.setAttribute( 'aria-live', 'polite' );
		if ( savebar ) {
			savebar.insertBefore( saveNotice, savebar.firstChild );
		}

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();

			var button = $( '[type="submit"]', form );
			var label = button ? button.value : '';

			if ( button ) {
				button.disabled = true;
				button.value = I18N.saving;
			}
			showNotice( saveNotice, '', '' );

			var body = new window.FormData( form );

			window.fetch( form.getAttribute( 'action' ), { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( response ) {
					if ( ! response.ok ) {
						throw new Error( 'save failed' );
					}
					return response.text().then( function ( html ) {
						return { html: html, url: response.url };
					} );
				} )
				.then( function ( result ) {
					var doc = new window.DOMParser().parseFromString( result.html, 'text/html' );
					var saved = -1 !== result.url.indexOf( 'settings-updated=true' ) || doc.querySelector( '#setting-error-settings_updated' );
					var error = doc.querySelector( '.settings-error.notice-error p, #setting-error-invalid p' );

					if ( ! saved || ! doc.querySelector( '[data-pragma-acb-form]' ) ) {
						throw new Error( 'save not confirmed' );
					}

					syncFormFrom( form, doc );
					isDirty = false;
					if ( dirtyNote ) {
						dirtyNote.hidden = true;
					}
					if ( savebar ) {
						savebar.classList.remove( 'is-dirty' );
					}
					showNotice( saveNotice, error ? 'error' : 'success', error ? error.textContent : I18N.saved );
				} )
				.catch( function () {
					// Never lose what was typed: fall back to a normal form submit.
					isDirty = false;
					window.HTMLFormElement.prototype.submit.call( form );
				} )
				.then( function () {
					if ( button ) {
						button.disabled = false;
						button.value = label;
					}
				} );
		} );
	}

	/* ---------------------------------------------------------------------
	 * Exclusions page: pages card. Add, remove, bulk remove and pagination all
	 * run over AJAX; the server sends back the re-rendered card.
	 * ------------------------------------------------------------------- */
	/**
	 * Gently shakes an empty field, focuses it, and tells screen reader users why.
	 */
	function shake( field, liveRegion, message ) {
		field.classList.remove( 'pragma-acb-shake' );
		void field.offsetWidth; // Restart the animation on repeated clicks.
		field.classList.add( 'pragma-acb-shake' );
		field.setAttribute( 'aria-invalid', 'true' );
		field.focus();

		if ( liveRegion ) {
			liveRegion.innerHTML = '';
			var spoken = document.createElement( 'span' );
			spoken.className = 'screen-reader-text';
			spoken.textContent = message;
			liveRegion.appendChild( spoken );
		}

		var clear = function () {
			field.removeAttribute( 'aria-invalid' );
			field.removeEventListener( 'input', clear );
			field.removeEventListener( 'blur', clear );
		};
		field.addEventListener( 'input', clear );
		field.addEventListener( 'blur', clear );

		// A timer rather than animationend, which never fires when reduced motion turns the animation off.
		window.setTimeout( function () {
			field.classList.remove( 'pragma-acb-shake' );
		}, 450 );
	}

	function postAjax( action, body ) {
		body.set( 'action', action );
		return window.fetch( CONFIG.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( 'request failed' );
				}
				return json.data;
			} );
	}

	function replaceCard( card, data, focusSelector ) {
		var wrap = document.createElement( 'div' );
		wrap.innerHTML = data.html;
		var fresh = wrap.firstElementChild;

		card.parentNode.replaceChild( fresh, card );
		initPagesCard( fresh );
		showNotice( $( '[data-pragma-acb-pages-notice]', fresh ), data.type, data.message );

		var glance = root.querySelector( '[data-pragma-acb-glance="pages"]' );
		if ( glance && 'undefined' !== typeof data.total ) {
			glance.textContent = String( data.total );
			glance.classList.toggle( 'has-items', data.total > 0 );
		}

		var focusTarget = $( focusSelector || '[data-pragma-acb-add-input]', fresh );
		if ( focusTarget ) {
			focusTarget.focus();
		}
	}

	function initPagesCard( card ) {
		if ( ! card ) {
			return;
		}

		var canAjax = !! ( window.fetch && window.FormData && CONFIG.ajaxUrl );
		var addForm = $( '[data-pragma-acb-add]', card );
		var bulkForm = $( '[data-pragma-acb-bulk]', card );
		var notice = $( '[data-pragma-acb-pages-notice]', card );

		function setBusy( busy ) {
			card.classList.toggle( 'is-busy', busy );
			card.setAttribute( 'aria-busy', busy ? 'true' : 'false' );
		}

		function fail() {
			setBusy( false );
			showNotice( notice, 'error', I18N.requestFailed );
		}

		/* Live search */
		if ( addForm && canAjax ) {
			var addInput = $( '[data-pragma-acb-add-input]', addForm );
			var addId = $( '[data-pragma-acb-add-id]', addForm );
			var addResults = $( '[data-pragma-acb-add-results]', addForm );
			var searchTimer = null;
			var activeIndex = -1;
			var lastTerm = '';

			var closeResults = function () {
				addResults.hidden = true;
				addInput.setAttribute( 'aria-expanded', 'false' );
				addInput.removeAttribute( 'aria-activedescendant' );
				activeIndex = -1;
			};

			var options = function () {
				return $$( '[role="option"]:not([aria-disabled="true"])', addResults );
			};

			var highlight = function ( index ) {
				var items = options();
				items.forEach( function ( item, i ) {
					item.classList.toggle( 'is-active', i === index );
					item.setAttribute( 'aria-selected', i === index ? 'true' : 'false' );
				} );
				activeIndex = index;
				if ( items[ index ] ) {
					addInput.setAttribute( 'aria-activedescendant', items[ index ].id );
					items[ index ].scrollIntoView( { block: 'nearest' } );
				}
			};

			var submitAdd = function () {
				setBusy( true );
				var body = new window.FormData( addForm );
				body.set( 'paged', card.getAttribute( 'data-paged' ) || '1' );
				postAjax( CONFIG.addAction, body )
					.then( function ( data ) {
						replaceCard( card, data );
					} )
					.catch( fail );
			};

			var choose = function ( item ) {
				addId.value = item.getAttribute( 'data-id' );
				addInput.value = item.getAttribute( 'data-title' );
				closeResults();
				submitAdd();
			};

			var renderResults = function ( items ) {
				addResults.innerHTML = '';

				if ( ! items.length ) {
					var empty = document.createElement( 'li' );
					empty.className = 'pragma-acb-add__empty';
					empty.textContent = I18N.noMatches;
					addResults.appendChild( empty );
				}

				items.forEach( function ( result, i ) {
					var li = document.createElement( 'li' );
					var title = document.createElement( 'span' );
					var meta = document.createElement( 'span' );

					li.id = 'pragma-acb-add-option-' + i;
					li.setAttribute( 'role', 'option' );
					li.setAttribute( 'data-id', result.id );
					li.setAttribute( 'data-title', result.title );
					title.className = 'pragma-acb-add__title';
					title.textContent = result.title;
					meta.className = 'pragma-acb-pill';
					meta.textContent = result.excluded ? I18N.alreadyAdded : result.type;

					if ( result.excluded ) {
						li.setAttribute( 'aria-disabled', 'true' );
						li.classList.add( 'is-disabled' );
					} else {
						li.addEventListener( 'mousedown', function ( event ) {
							event.preventDefault();
							choose( li );
						} );
					}

					li.appendChild( title );
					li.appendChild( meta );
					addResults.appendChild( li );
				} );

				addResults.hidden = false;
				addInput.setAttribute( 'aria-expanded', 'true' );
				activeIndex = -1;
			};

			addInput.addEventListener( 'input', function () {
				var term = addInput.value.trim();
				addId.value = '';
				window.clearTimeout( searchTimer );

				// An address is resolved on the server, no need to search for it.
				if ( term.length < 2 || /^https?:\/\//i.test( term ) ) {
					closeResults();
					return;
				}

				searchTimer = window.setTimeout( function () {
					lastTerm = term;
					addResults.innerHTML = '<li class="pragma-acb-add__empty">' + I18N.searching + '</li>';
					addResults.hidden = false;

					window.fetch( CONFIG.ajaxUrl + '?action=' + encodeURIComponent( CONFIG.searchAction ) + '&_ajax_nonce=' + encodeURIComponent( CONFIG.searchNonce ) + '&term=' + encodeURIComponent( term ), { credentials: 'same-origin' } )
						.then( function ( response ) {
							return response.json();
						} )
						.then( function ( json ) {
							if ( term === lastTerm ) {
								renderResults( json && json.success ? json.data : [] );
							}
						} )
						.catch( closeResults );
				}, 250 );
			} );

			addInput.addEventListener( 'keydown', function ( event ) {
				var items = options();

				if ( 'ArrowDown' === event.key && items.length ) {
					event.preventDefault();
					highlight( Math.min( activeIndex + 1, items.length - 1 ) );
				} else if ( 'ArrowUp' === event.key && items.length ) {
					event.preventDefault();
					highlight( Math.max( activeIndex - 1, 0 ) );
				} else if ( 'Enter' === event.key && activeIndex > -1 && items[ activeIndex ] ) {
					event.preventDefault();
					choose( items[ activeIndex ] );
				} else if ( 'Escape' === event.key ) {
					closeResults();
				}
			} );

			addInput.addEventListener( 'blur', function () {
				window.setTimeout( closeResults, 150 );
			} );

			addForm.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				closeResults();
				if ( addId.value || addInput.value.trim() ) {
					submitAdd();
				} else {
					shake( addInput, notice, I18N.emptyAdd );
				}
			} );
		}

		/* Bulk import: paste lines, or read a .txt/.csv file into the box */
		var importForm = $( '[data-pragma-acb-import]', card );

		if ( importForm ) {
			var importLines = $( '[data-pragma-acb-import-lines]', importForm );
			var fileInput = $( '[data-pragma-acb-import-file]', importForm );
			var fileName = $( '[data-pragma-acb-import-filename]', importForm );

			var readFile = function ( file ) {
				if ( ! file || ! window.FileReader ) {
					return;
				}
				var reader = new window.FileReader();
				reader.onload = function () {
					var text = String( reader.result || '' ).trim();
					var current = importLines.value.trim();
					importLines.value = current ? current + '\n' + text : text;
					importLines.removeAttribute( 'aria-invalid' );
					fileName.textContent = file.name;
				};
				reader.readAsText( file );
			};

			if ( fileInput ) {
				fileInput.addEventListener( 'change', function () {
					readFile( fileInput.files[ 0 ] );
					fileInput.value = '';
				} );
			}

			[ 'dragenter', 'dragover' ].forEach( function ( type ) {
				importLines.addEventListener( type, function ( event ) {
					event.preventDefault();
					importLines.classList.add( 'is-dragging' );
				} );
			} );
			[ 'dragleave', 'drop' ].forEach( function ( type ) {
				importLines.addEventListener( type, function ( event ) {
					importLines.classList.remove( 'is-dragging' );
					if ( 'drop' === type && event.dataTransfer && event.dataTransfer.files.length ) {
						event.preventDefault();
						readFile( event.dataTransfer.files[ 0 ] );
					}
				} );
			} );

			importForm.addEventListener( 'submit', function ( event ) {
				if ( ! importLines.value.trim() ) {
					event.preventDefault();
					shake( importLines, notice, I18N.emptyImport );
					return;
				}

				if ( ! canAjax ) {
					return;
				}

				event.preventDefault();
				setBusy( true );

				var body = new window.FormData( importForm );
				body.set( 'paged', card.getAttribute( 'data-paged' ) || '1' );

				postAjax( CONFIG.importAction, body )
					.then( function ( data ) {
						replaceCard( card, data );
					} )
					.catch( fail );
			} );
		}

		/* Select all, confirm, remove and bulk remove */
		if ( bulkForm ) {
			var selectAll = $( '[data-pragma-acb-select-all]', bulkForm );
			var bulkButton = $( '[data-pragma-acb-bulk-button]', bulkForm );
			var rowBoxes = $$( 'tbody input[type="checkbox"]', bulkForm );
			var submitter = null;

			var syncBulk = function () {
				var checked = rowBoxes.filter( function ( box ) {
					return box.checked;
				} ).length;

				bulkButton.disabled = 0 === checked;
				if ( selectAll ) {
					selectAll.checked = checked > 0 && checked === rowBoxes.length;
					selectAll.indeterminate = checked > 0 && checked < rowBoxes.length;
				}
				return checked;
			};

			if ( selectAll ) {
				selectAll.addEventListener( 'change', function () {
					rowBoxes.forEach( function ( box ) {
						box.checked = selectAll.checked;
					} );
					syncBulk();
				} );
			}

			rowBoxes.forEach( function ( box ) {
				box.addEventListener( 'change', syncBulk );
			} );

			$$( '[type="submit"]', bulkForm ).forEach( function ( button ) {
				button.addEventListener( 'click', function () {
					submitter = button;
				} );
			} );

			bulkForm.addEventListener( 'submit', function ( event ) {
				var single = submitter && 'single' === submitter.name ? submitter : null;
				var selected = syncBulk();
				var question;

				if ( single ) {
					question = sprintf( I18N.confirmRemove, single.getAttribute( 'data-title' ) );
				} else {
					question = 1 === selected ? I18N.confirmBulkOne : sprintf( I18N.confirmBulk, selected );
				}

				submitter = null;

				// Confirmation applies with or without JavaScript-powered saving.
				if ( ! window.confirm( question ) ) {
					event.preventDefault();
					return;
				}

				if ( ! canAjax ) {
					if ( single ) {
						var hidden = document.createElement( 'input' );
						hidden.type = 'hidden';
						hidden.name = 'single';
						hidden.value = single.value;
						bulkForm.appendChild( hidden );
					}
					return;
				}

				event.preventDefault();
				setBusy( true );

				var body = new window.FormData( bulkForm );
				if ( single ) {
					body.set( 'single', single.value );
				}
				body.set( 'paged', card.getAttribute( 'data-paged' ) || '1' );

				postAjax( CONFIG.removeAction, body )
					.then( function ( data ) {
						replaceCard( card, data );
					} )
					.catch( fail );
			} );

			syncBulk();
		}

		/* Pagination */
		if ( canAjax ) {
			$$( '.pragma-acb-pagination a.page-numbers', card ).forEach( function ( link ) {
				link.addEventListener( 'click', function ( event ) {
					var match = /[?&]paged=(\d+)/.exec( link.getAttribute( 'href' ) );
					if ( ! match ) {
						return;
					}

					event.preventDefault();
					setBusy( true );

					var body = new window.FormData();
					body.set( '_ajax_nonce', CONFIG.searchNonce );
					body.set( 'paged', match[ 1 ] );

					postAjax( CONFIG.pageAction, body )
						.then( function ( data ) {
							replaceCard( card, data, '.pragma-acb-table' );
							card.scrollIntoView( { block: 'start' } );
						} )
						.catch( fail );
				} );
			} );
		}
	}

	initPagesCard( root.querySelector( '#pragma-acb-pages' ) );
}() );
