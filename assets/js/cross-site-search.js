/**
 * Cross Site Search — Frontend JavaScript (Client-Side Only)
 *
 * All search happens in the browser using the JSON index PHP passed via
 * wp_localize_script. Zero AJAX / REST / network requests are made by
 * this plugin, so WAF/Cloudflare rate-limiting cannot interfere.
 *
 * How it works:
 *  1. On page load, cssCrossSiteSearch.searchIndex holds all local post
 *     data (title, url, excerpt) as a plain JS array.
 *  2. When the user types, _clientSearch() scores and ranks items by
 *     how well the term matches the title and excerpt.
 *  3. Remote sites configured as endpoints are shown as "Search on domain →"
 *     links (cssCrossSiteSearch.remoteLinks) — no fetch needed.
 *  4. If Google PSE is enabled, a "More results on Google →" button appears
 *     at the bottom, linking to cse.google.com with the query pre-filled.
 *
 * @package Cross_Site_Search
 */

(function ($) {
	'use strict';

	// ------------------------------------------------------------------
	// CrossSiteSearch — main module
	// ------------------------------------------------------------------

	var CrossSiteSearch = {

		/** Cached reference to cssCrossSiteSearch config object */
		cfg: {},

		/**
		 * Initialise event listeners.
		 */
		init: function () {
			this.cfg = (typeof cssCrossSiteSearch !== 'undefined') ? cssCrossSiteSearch : {};

			$(document).on('submit', '.css-search-form',  CrossSiteSearch.handleSubmit);
			$(document).on('input',  '.css-search-input', CrossSiteSearch.debounceSearch);

			// Close dropdown when clicking outside the widget.
			$(document).on('click', function (e) {
				if ( ! $(e.target).closest('.css-cross-site-search-widget').length ) {
					$('.css-search-results').removeClass('is-visible');
				}
			});
		},

		// ------------------------------------------------------------------
		// Event handlers
		// ------------------------------------------------------------------

		/**
		 * Handle form submit — prevent default, run instant search.
		 *
		 * @param {Event} e
		 */
		handleSubmit: function (e) {
			e.preventDefault();

			var $form    = $(this);
			var $input   = $form.find('.css-search-input');
			var $results = $form.siblings('.css-search-results');
			var behavior = $form.data('behavior') || 'ajax';
			var term     = $.trim( $input.val() );

			if ( term.length < 2 ) {
				CrossSiteSearch.showMessage( $results, 'Please enter at least 2 characters.' );
				return;
			}

			// On Enter / form submit, we always navigate to a full search results page.
			// If behavior was 'ajax', we default to 'wordpress' full page search on submit.
			var redirectBehavior = (behavior === 'ajax') ? 'wordpress' : behavior;
			CrossSiteSearch.redirect({
				behavior   : redirectBehavior,
				customUrl  : $form.attr('data-custom-url'),
				queryParam : $form.attr('data-query-param'),
				term       : term,
			});
		},

		/**
		 * Debounced live search while the user types.
		 *
		 * @param {Event} e
		 */
		debounceSearch: function (e) {
			var $input   = $(this);
			var $form    = $input.closest('.css-search-form');
			var $results = $form.siblings('.css-search-results');
			var behavior = $form.data('behavior') || 'ajax';
			var term     = $.trim( $input.val() );

			clearTimeout( $input.data('css-timeout') );

			if ( term.length < 2 || behavior !== 'ajax' ) {
				CrossSiteSearch.toggleResults( $results, false );
				return;
			}

			// Client-side search is instant, but we still debounce slightly
			// (300 ms) to avoid layout thrash while the user is still typing.
			var t = setTimeout( function () {
				CrossSiteSearch.search( term, $results );
			}, 300 );

			$input.data('css-timeout', t);
		},

		// ------------------------------------------------------------------
		// Search — 100% client-side, zero network requests
		// ------------------------------------------------------------------

		/**
		 * Search the local index, build remote links, and render results.
		 * This function is synchronous and makes no network requests.
		 *
		 * @param {string} term
		 * @param {jQuery} $results
		 */
		search: function ( term, $results ) {
			var cfg = CrossSiteSearch.cfg;

			// 1. Search the local JSON index.
			var localItems = CrossSiteSearch._clientSearch(
				term,
				cfg.searchIndex || []
			);

			// 2. Build remote-site search links (no fetch — just links).
			var remoteItems = CrossSiteSearch._buildRemoteItems(
				term,
				cfg.remoteLinks || []
			);

			// 3. Combine: local results first, then remote links.
			var allItems = localItems.concat( remoteItems );

			// 4. Render immediately.
			CrossSiteSearch.render( allItems, $results, term );
		},

		/**
		 * Score and filter the search index by term.
		 * Returns results sorted by relevance score (highest first), max 15.
		 *
		 * Scoring:
		 *   Title starts with term  → 100 pts
		 *   Title contains term     →  60 pts
		 *   Excerpt contains term   →  20 pts
		 *
		 * @param  {string}   term
		 * @param  {Object[]} index  cssCrossSiteSearch.searchIndex items.
		 * @return {Object[]}
		 */
		_clientSearch: function ( term, index ) {
			if ( ! index || ! index.length ) { return []; }

			var q = term.toLowerCase().trim();
			if ( ! q ) { return []; }

			var scored = [];

			for ( var i = 0; i < index.length; i++ ) {
				var item  = index[i];
				var title = ( item.t || '' ).toLowerCase();
				var excpt = ( item.e || '' ).toLowerCase();
				var cont  = ( item.c || '' ).toLowerCase();
				var score = 0;

				if ( title === q )                      { score += 200; }
				else if ( title.indexOf( q ) === 0 )   { score += 100; }
				else if ( title.indexOf( q ) !== -1 )  { score +=  60; }

				if ( excpt.indexOf( q ) !== -1 )       { score +=  20; }
				if ( cont.indexOf( q ) !== -1 )        { score +=  10; }

				if ( score > 0 ) {
					scored.push({ score: score, item: item });
				}
			}

			// Sort highest score first.
			scored.sort( function (a, b) { return b.score - a.score; });

			// Normalise to the standard item shape used by render().
			return scored.slice(0, 15).map( function (s) {
				var finalExcerpt = s.item.e || '';
				var finalUrl = s.item.u || '#';
				
				if ( q && s.item.u ) {
					var cLower = (s.item.c || '').toLowerCase();
					var eLower = finalExcerpt.toLowerCase();
					
					var matchIndex = eLower.indexOf(q);
					var sourceStr = finalExcerpt;
					
					// If not in excerpt but in content, use content for the snippet
					if ( matchIndex === -1 && cLower.indexOf(q) !== -1 ) {
						matchIndex = cLower.indexOf(q);
						sourceStr = s.item.c || '';
					}
					
					if ( matchIndex !== -1 ) {
						// Extract exact text match for browser scroll-to-text to work perfectly with correct case
						var exactMatch = sourceStr.substring(matchIndex, matchIndex + q.length);
						
						if (finalUrl.indexOf('#') !== -1) {
							finalUrl += ':~:text=' + encodeURIComponent(exactMatch);
						} else {
							finalUrl += '#:~:text=' + encodeURIComponent(exactMatch);
						}

						var start = Math.max(0, matchIndex - 60);
						var end = Math.min(sourceStr.length, matchIndex + q.length + 60);
						var snippet = sourceStr.substring(start, end);
						
						if ( start > 0 ) snippet = '...' + snippet;
						if ( end < sourceStr.length ) snippet = snippet + '...';
						
						// Escape before adding HTML tags
						snippet = esc(snippet);
						var regex = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
						finalExcerpt = snippet.replace(regex, '<mark class="css-highlight">$1</mark>');
					} else {
						finalExcerpt = esc(finalExcerpt);
					}
				} else {
					finalExcerpt = esc(finalExcerpt);
				}

				return {
					title   : s.item.t || '',
					url     : finalUrl,
					excerpt : finalExcerpt,
					source  : 'local',
					type    : 'local',
					isPreEscaped: true
				};
			});
		},

		/**
		 * Build "Search on domain →" link items for each remote site.
		 * These are regular link items — clicking them opens the remote
		 * site's native search results page in a new tab.
		 *
		 * @param  {string}   term
		 * @param  {Object[]} remoteLinks  cssCrossSiteSearch.remoteLinks items.
		 * @return {Object[]}
		 */
		_buildRemoteItems: function ( term, remoteLinks ) {
			if ( ! remoteLinks || ! remoteLinks.length ) { return []; }

			return remoteLinks.map( function (link) {
				return {
					title    : 'Search "' + term + '" on ' + link.d,
					url      : link.u + encodeURIComponent( term ),
					excerpt  : 'View search results on ' + link.d,
					source   : link.d,
					type     : 'remote-link',
					isLink   : true,
				};
			});
		},

		// ------------------------------------------------------------------
		// Rendering
		// ------------------------------------------------------------------

		/**
		 * Render result items into the dropdown.
		 *
		 * @param {Array}  items
		 * @param {jQuery} $results
		 * @param {string} term   Original search term (for Google link).
		 */
		render: function ( items, $results, term ) {
			CrossSiteSearch.toggleResults( $results, true );

			var cfg = CrossSiteSearch.cfg;
			var html = '';

			if ( ! items || items.length === 0 ) {
				html = '<div class="css-search-no-results"><p>' +
					esc( cfg.noResults || 'No results found.' ) +
					'</p></div>';

			} else {
				html = '<ul class="css-search-results-list">';

				$.each( items, function ( i, item ) {
					var title   = item.title   || 'Untitled';
					var url     = item.url     || '#';
					var excerpt = item.excerpt || '';
					var source  = item.source  || '';

					var badgeLabel = '';
					var badgeClass = 'css-badge';

					if ( source === 'local' ) {
						badgeLabel = 'Local';
						badgeClass += ' css-badge--local';
					} else if ( item.isLink ) {
						badgeLabel = '↗';
						badgeClass += ' css-badge--external';
					} else if ( source ) {
						badgeLabel = source;
						badgeClass += ' css-badge--external';
					}

					html += '<li class="css-result-item">';
					html += '<a href="' + esc(url) + '" target="_blank" rel="noopener noreferrer">';
					html += '<span class="css-result-title">' + esc(title) + '</span>';
					if ( badgeLabel ) {
						html += '<span class="' + esc(badgeClass) + '">' + esc(badgeLabel) + '</span>';
					}
					if ( excerpt ) {
						html += '<span class="css-result-excerpt">' + (item.isPreEscaped ? excerpt : esc(excerpt)) + '</span>';
					}
					html += '</a>';
					html += '</li>';
				});

				html += '</ul>';
			}

			// Append a "More results on Google" link if PSE is configured.
			if ( cfg.googlePseEnabled && cfg.googleSearchBase && term ) {
				var googleUrl = cfg.googleSearchBase + encodeURIComponent( term );
				html += '<div class="css-google-link">'
					+ '<a href="' + esc(googleUrl) + '" target="_blank" rel="noopener noreferrer">'
					+ '🔍 More results on Google'
					+ '</a>'
					+ '</div>';
			}

			$results.html( html );
		},

		// ------------------------------------------------------------------
		// State helpers
		// ------------------------------------------------------------------

		showMessage: function ( $results, message ) {
			CrossSiteSearch.toggleResults( $results, true );
			$results.html(
				'<div class="css-search-no-results"><p>' + esc( message ) + '</p></div>'
			);
		},

		toggleResults: function ( $results, show ) {
			if ( ! $results || ! $results.length ) { return; }
			if ( show ) {
				$results.addClass('is-visible');
			} else {
				$results.removeClass('is-visible').empty();
			}
		},

		// ------------------------------------------------------------------
		// Redirect mode
		// ------------------------------------------------------------------

		/**
		 * Redirect to WordPress search or a custom URL.
		 *
		 * @param {Object} config
		 */
		redirect: function ( config ) {
			var term = config.term || '';
			if ( ! term.length ) { return; }

			var target = '';

			if ( config.behavior === 'wordpress' ) {
				var base = ( CrossSiteSearch.cfg.siteSearchUrl )
					? CrossSiteSearch.cfg.siteSearchUrl
					: window.location.origin + '/';
				var sep = base.indexOf('?') === -1 ? '?' : '&';
				target  = base + sep + 's=' + encodeURIComponent( term );

			} else if ( config.behavior === 'custom' ) {
				var customUrl = config.customUrl || '';
				if ( ! customUrl.length ) {
					console.warn('[Cross Site Search] Custom results URL not configured.');
					return;
				}
				var param = config.queryParam || 'q';
				var sep2  = customUrl.indexOf('?') === -1 ? '?' : '&';
				target    = customUrl + sep2 + encodeURIComponent( param ) + '=' + encodeURIComponent( term );
			}

			if ( target ) { window.location.href = target; }
		},
	};

	// ------------------------------------------------------------------
	// Utility
	// ------------------------------------------------------------------

	/**
	 * Escape HTML entities to prevent XSS.
	 *
	 * @param  {string} text
	 * @return {string}
	 */
	function esc( text ) {
		if ( typeof text !== 'string' ) { text = String( text ); }
		return text.replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c];
		});
	}

	// ------------------------------------------------------------------
	// Boot
	// ------------------------------------------------------------------

	$(document).ready( function () {
		CrossSiteSearch.init();

		// Inject a Google PSE banner if we are on the native WordPress search results page
		var urlParams = new URLSearchParams(window.location.search);
		if ( urlParams.has('s') ) {
			var term = urlParams.get('s');
			var cfg  = CrossSiteSearch.cfg;

			if ( cfg && cfg.googlePseEnabled && cfg.googleSearchBase && term ) {
				var googleUrl = cfg.googleSearchBase + encodeURIComponent( term );
				
				var $banner = $('<div class="css-google-search-banner" style="margin: 30px 0; padding: 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; text-align: center; font-family: sans-serif;">' +
					'<span style="font-size: 16px; color: #334155; display: block; margin-bottom: 12px;">Didn\'t find what you were looking for?</span>' +
					'<a href="' + esc(googleUrl) + '" target="_blank" rel="noopener noreferrer" style="display: inline-block; padding: 10px 24px; background: #2563eb; color: #fff; font-weight: 600; text-decoration: none; border-radius: 6px; font-size: 15px; transition: background 0.2s;">' +
					'Search in our partner site ↗' +
					'</a></div>');
				
				// Try to prepend to common main content areas of standard WordPress themes
				if ( $('.site-main').length ) {
					$('.site-main').prepend($banner);
				} else if ( $('#main').length ) {
					$('#main').prepend($banner);
				} else if ( $('#primary').length ) {
					$('#primary').prepend($banner);
				} else if ( $('#content').length ) {
					$('#content').prepend($banner);
				} else {
					// Fallback to inserting after the first search widget we find
					$('.css-cross-site-search-widget').first().after($banner);
				}
			}
		}
	});

})(jQuery);
