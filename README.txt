=== Cross Site Search ===
Contributors: yourname
Tags: search, api, elementor, widget, cross-site, ajax
Requires at least: 5.0
Tested up to: 6.4
Stable tag: 1.0.0
Requires PHP: 7.2
License: MIT
License URI: https://opensource.org/licenses/MIT

Allows cross-site searching across multiple WordPress sites via their REST APIs with a customizable Elementor widget.

== Description ==

Cross Site Search is a powerful WordPress plugin that enables you to search across multiple WordPress sites simultaneously using their REST APIs. The plugin provides a fully customizable Elementor widget that can be easily integrated into any page or post.

== Features ==

* Search across multiple WordPress sites via REST API
* Customizable Elementor widget with full styling options
* AJAX-powered search without page reloads
* Admin settings page for managing API endpoints
* Optional caching for improved performance
* Custom query parameters support
* Elementor control to toggle inline AJAX results or redirect to a dedicated results page
* Secure with nonce verification
* Responsive design
* User-friendly results display

== Installation ==

1. Upload the `cross-site-search` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to Settings > Cross Site Search
4. Add your WordPress REST API endpoints (one per line)
5. Optionally configure custom parameters and caching
6. Add the widget to your page using Elementor

== Configuration ==

= Adding API Endpoints =

1. Go to **Settings > Cross Site Search** in your WordPress admin
2. In the "API Endpoints" field, enter one endpoint per line
3. Example endpoints:
   * `https://example.com/wp-json/wp/v2/search`
   * `https://anothersite.com/wp-json/wp/v2/posts?search=`
   * `https://yoursite.com/wp-json/wp/v2/pages`

= Custom Query Parameters =

You can add custom query parameters that will be appended to every API request. For example:
* `per_page=10&context=view`
* `_embed=true`

= Caching =

Enable caching to reduce duplicate network calls:
1. Check the "Enable Caching" checkbox
2. Set the cache duration in minutes (minimum 1 minute)

== Using the Elementor Widget ==

1. Edit a page or post with Elementor
2. Search for "Cross Site Search" in the widget panel
3. Drag the widget to your desired location
4. Customize the widget settings:

   *Content Tab:*
   * Placeholder Text: Text shown in the search input
   * Button Text: Text on the search button
   * Results Container ID: Unique ID for results (optional)
   * Results Behavior:
     * Inline AJAX (default): Shows results immediately below the form
     * WordPress Search Page: Redirects to your default `/search/?s=term` page
     * Custom Page: Redirects to any URL you provide, with a configurable query parameter (default `?q=`). Perfect for a dedicated “Search Results” template or shortcode.

   *Style Tab:*
   * Layout: Choose between inline or stacked layout
   * Input Width: Adjust the search input width
   * Typography: Customize fonts for input and button
   * Colors: Set input, button, and results colors
   * Borders: Customize border styles and radius

== AJAX Search Functionality ==

The plugin uses WordPress AJAX to handle search requests:

1. User enters a search term in the widget
2. JavaScript either:
   * Sends an AJAX request (Inline mode) and renders results inside a dropdown panel; or
   * Redirects to the WordPress search template/custom page (Redirect modes).
3. For AJAX mode, PHP validates the request, queries external APIs, aggregates JSON, and returns the combined payload.
4. JavaScript handles rendering, errors, and dropdown visibility.

= Security =

* All user inputs are sanitized using WordPress functions
* Nonce verification prevents CSRF attacks
* URLs are validated using `esc_url_raw()`
* Text is escaped using `esc_html()` and `esc_attr()`

= Example AJAX Request =

```javascript
jQuery.ajax({
    url: ajaxurl,
    type: 'POST',
    data: {
        action: 'css_cross_site_search',
        nonce: 'nonce_value',
        term: 'search term'
    },
    success: function(response) {
        // Handle results
    }
});
```

= Example API Response Format =

The plugin expects API responses in WordPress REST API format:

```json
[
    {
        "title": {
            "rendered": "Post Title"
        },
        "link": "https://example.com/post-url"
    }
]
```

Or simplified format:

```json
[
    {
        "title": "Post Title",
        "url": "https://example.com/post-url"
    }
]
```

== Frequently Asked Questions ==

= Does this plugin require Elementor? =

Yes, the widget functionality requires Elementor to be installed and activated. However, you can also use the search form manually by adding the HTML structure to your theme.

= What WordPress REST API endpoints are supported? =

Any WordPress REST API endpoint that accepts a `search` parameter and returns JSON results. Common endpoints include:
* `/wp-json/wp/v2/search`
* `/wp-json/wp/v2/posts`
* `/wp-json/wp/v2/pages`

= Can I search sites that require authentication? =

Currently, the plugin only supports public REST API endpoints. Authentication support may be added in future versions.

= How does caching work? =

When enabled, search results are cached using WordPress transients. The cache key is based on the search term, endpoints, and custom parameters. Cached results expire after the specified duration.

= Can I customize the results display? =

Yes, you can customize the results appearance using Elementor's style controls or by adding custom CSS targeting the `.css-search-results` class.

== Screenshots ==

1. Admin settings page
2. Elementor widget in editor
3. Search widget on frontend
4. Search results display

== Changelog ==

= 1.0.0 =
* Initial release
* Admin settings page
* Elementor widget integration
* AJAX search functionality
* Caching support
* Custom styling options

== Upgrade Notice ==

= 1.0.0 =
Initial release of Cross Site Search plugin.

== Development ==

= File Structure =

```
cross-site-search/
├── cross-site-search.php (Main plugin file)
├── README.txt
├── includes/
│   ├── class-css-admin.php (Admin settings)
│   ├── class-css-search.php (AJAX handler)
│   ├── class-css-elementor.php (Elementor integration)
│   └── widgets/
│       └── class-css-elementor-widget.php (Widget class)
└── assets/
    ├── js/
    │   └── cross-site-search.js (Frontend JavaScript)
    └── css/
        └── cross-site-search.css (Styles)
```

= Hooks and Filters =

The plugin uses standard WordPress hooks. Future versions may include filters for customizing API requests and result formatting.

== Support ==

For support, please visit the plugin's support forum or contact the plugin author.

== Credits ==

Built following WordPress Plugin Development standards and best practices.

