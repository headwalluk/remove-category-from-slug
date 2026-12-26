<?php
/**
 * Main Plugin Class
 *
 * @package Remove_Category_From_Slug
 * @since 2.0.0
 */

namespace Remove_Category_From_Slug;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Wires every hook, and removes the category base from URLs.
 *
 * @since 2.0.0
 */
class Plugin {

	/**
	 * Single instance of the class.
	 *
	 * @since 2.0.0
	 * @var ?Plugin
	 */
	private static ?Plugin $instance = null;

	/**
	 * Rules from the last build in this request, for dropping the ones no longer needed.
	 *
	 * @since 2.0.0
	 * @var array<string, string>
	 */
	private array $previous_rules = array();

	/**
	 * Get single instance of the class.
	 *
	 * @since 2.0.0
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Attach every hook. Called as the main file loads: on activation, "init" has already fired.
	 *
	 * @since 2.0.0
	 */
	public function run(): void {
		add_action( 'init', array( $this, 'override_permastruct' ) );
		add_action( 'init', array( $this, 'load_textdomain' ) );

		// Rewrite rules: list each category by name, and rebuild when one changes.
		add_filter( 'category_rewrite_rules', array( $this, 'discard_catch_all_rules' ), PHP_INT_MIN );
		add_filter( 'category_rewrite_rules', array( $this, 'build_category_rules' ) );
		add_action( 'created_category', array( $this, 'flush_rules' ) );
		add_action( 'edited_category', array( $this, 'flush_rules' ) );
		add_action( 'delete_category', array( $this, 'flush_rules' ) );

		// Old "/category/..." URLs.
		add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
		add_filter( 'request', array( $this, 'redirect_old_urls' ) );

		// Yoast SEO.
		add_filter( 'wpseo_canonical', array( $this, 'filter_yoast_canonical' ), 10, 2 );
	}

	/**
	 * Flush rewrite rules. Called on activation and whenever categories change.
	 *
	 * @since 2.0.0
	 */
	public function flush_rules(): void {
		global $wp_rewrite;
		$wp_rewrite->flush_rules();
	}

	/**
	 * Drop our rules and restore core's category permastruct, then flush.
	 *
	 * @since 2.0.0
	 */
	public function deactivate(): void {
		global $wp_rewrite;

		remove_filter( 'category_rewrite_rules', array( $this, 'build_category_rules' ) );

		// An earlier flush in this request has already merged our rules in.
		$wp_rewrite->extra_rules_top = array_diff_key( $wp_rewrite->extra_rules_top, $this->build_category_rules( array() ) );

		// With the bare "%category%" struct, core would save a catch-all rule that hides every post and page.
		$taxonomy = get_taxonomy( 'category' );
		if ( $taxonomy instanceof \WP_Taxonomy ) {
			$taxonomy->add_rewrite_rules();
		}

		$this->flush_rules();
	}

	/**
	 * Load the plugin's translations from languages/.
	 *
	 * @since 2.0.0
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'remove-category-from-slug', false, dirname( RCFS_BASENAME ) . '/languages' );
	}

	/**
	 * Strip the category base from the category permastruct so get_category_link() returns the bare slug.
	 *
	 * @since 2.0.0
	 */
	public function override_permastruct(): void {
		global $wp_rewrite;
		$wp_rewrite->extra_permastructs['category']['struct'] = '%category%';
	}

	/**
	 * Drop the rules core builds from the bare "%category%" struct, which match every page and post.
	 *
	 * Runs even when build_category_rules() has been removed or replaced.
	 *
	 * @since 2.0.0
	 *
	 * @param mixed $category_rewrite Rules built by core.
	 * @return mixed An empty array while the category base is stripped, otherwise the rules unchanged.
	 */
	public function discard_catch_all_rules( mixed $category_rewrite ): mixed {
		global $wp_rewrite;
		$struct = $wp_rewrite->extra_permastructs['category']['struct'] ?? '';

		return '%category%' === $struct ? array() : $category_rewrite;
	}

	/**
	 * Build category rewrite rules without the "/category/" base.
	 *
	 * Emits root, paged and feed rules per category, joining parent slugs with "/", plus a
	 * catch-all that maps the old base to QUERY_VAR_REDIRECT for redirect_old_urls().
	 *
	 * @since 2.0.0
	 *
	 * @param mixed $category_rewrite Existing rules (discarded).
	 * @return array<string, string>
	 */
	public function build_category_rules( mixed $category_rewrite ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Filter signature; core's rules are replaced, not extended.
		global $wp_rewrite;

		$rules      = array();
		$categories = get_categories( array( 'hide_empty' => false ) );

		foreach ( $categories as $category ) {
			if ( ! ( $category instanceof \WP_Term ) ) {
				continue;
			}

			$slug = $category->slug;

			if ( $category->parent === $category->cat_ID ) {
				$category->parent = 0;
			}

			if ( 0 !== $category->parent ) {
				$parent_path = get_category_parents( $category->parent, false, '/', true );

				// A broken parent chain returns WP_Error; serve the category at its bare slug.
				if ( is_string( $parent_path ) ) {
					$slug = $parent_path . $slug;
				}
			}

			$rules[ '(' . $slug . ')/(?:feed/)?(feed|rdf|rss|rss2|atom)/?$' ]                = 'index.php?category_name=$matches[1]&feed=$matches[2]';
			$rules[ '(' . $slug . ')/' . $wp_rewrite->pagination_base . '/?([0-9]{1,})/?$' ] = 'index.php?category_name=$matches[1]&paged=$matches[2]';
			$rules[ '(' . $slug . ')/?$' ] = 'index.php?category_name=$matches[1]';
		}

		$rules[ preg_quote( $this->get_old_base(), '#' ) . '/(.*)$' ] = 'index.php?' . QUERY_VAR_REDIRECT . '=$matches[1]';

		// Core merges these into extra_rules_top and never empties it, so a second flush in one process keeps dropped rules.
		$wp_rewrite->extra_rules_top = array_diff_key( $wp_rewrite->extra_rules_top, array_diff_key( $this->previous_rules, $rules ) );
		$this->previous_rules        = $rules;

		return $rules;
	}

	/**
	 * Get the path that category URLs start with when the plugin isn't active, such as "category" or "blog/category".
	 *
	 * @since 2.0.0
	 *
	 * @return string The path, without slashes at either end.
	 */
	private function get_old_base(): string {
		global $wp_rewrite;

		// As in core's create_initial_taxonomies(): a custom base leaves out the fixed start of the post permalinks.
		$custom_base = trim( (string) get_option( 'category_base' ), '/' );
		$has_front   = '' === $custom_base || $wp_rewrite->using_index_permalinks();
		$prefix      = $has_front ? $wp_rewrite->front : $wp_rewrite->root;

		return ltrim( $prefix, '/' ) . ( '' !== $custom_base ? $custom_base : DEFAULT_CATEGORY_BASE );
	}

	/**
	 * Register the query var used by the legacy-URL redirect.
	 *
	 * @since 2.0.0
	 *
	 * @param mixed $public_query_vars Public query var names.
	 * @return mixed The list with our query var added, or the input unchanged if it isn't an array.
	 */
	public function register_query_vars( mixed $public_query_vars ): mixed {
		if ( is_array( $public_query_vars ) ) {
			$public_query_vars[] = QUERY_VAR_REDIRECT;
		}

		return $public_query_vars;
	}

	/**
	 * 301-redirect any request that still uses the old "/category/<slug>/" form to the bare slug URL.
	 *
	 * @since 2.0.0
	 *
	 * @param mixed $query_vars Parsed query vars.
	 * @return mixed The query vars, without ours if it held anything other than a path.
	 */
	public function redirect_old_urls( mixed $query_vars ): mixed {
		$redirect_path = is_array( $query_vars ) ? ( $query_vars[ QUERY_VAR_REDIRECT ] ?? null ) : null;

		if ( null === $redirect_path ) {
			// Not a legacy category URL.
		} elseif ( is_string( $redirect_path ) && '' !== $redirect_path ) {
			$target       = trailingslashit( home_url() ) . user_trailingslashit( $redirect_path, 'category' );
			$query_string = $this->get_request_query_string();

			if ( '' !== $query_string ) {
				$target .= '?' . $query_string;
			}

			wp_safe_redirect( $target, 301 );
			exit();
		} else {
			// The query var is public, so "?category_redirect[]=" arrives as an array.
			unset( $query_vars[ QUERY_VAR_REDIRECT ] );
		}

		return $query_vars;
	}

	/**
	 * Get the visitor's query string as sent, without our own query var.
	 *
	 * @since 2.0.0
	 *
	 * @return string The query string, or '' when there is none.
	 */
	private function get_request_query_string(): string {
		// Read from REQUEST_URI: some servers add their own parameters to QUERY_STRING when rewriting to index.php.
		$request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$query_string = explode( '?', $request_uri, 2 )[1] ?? '';
		$parameters   = array();

		// Split by hand: parse_str() on the whole string would drop repeated names and rewrite the encoding.
		foreach ( explode( '&', $query_string ) as $parameter ) {
			// PHP reads "category.redirect" as our query var too. Keeping it would redirect forever.
			parse_str( $parameter, $parsed_parameter );

			if ( '' !== $parameter && ! isset( $parsed_parameter[ QUERY_VAR_REDIRECT ] ) ) {
				$parameters[] = $parameter;
			}
		}

		return implode( '&', $parameters );
	}

	/**
	 * Re-point Yoast SEO's canonical URL at the bare-slug category link, keeping the page number.
	 *
	 * Yoast caches term permalinks in its indexables, so it keeps emitting "/category/<slug>/".
	 * See docs/how-it-works.md.
	 *
	 * @since 2.0.0
	 *
	 * @param mixed $canonical    The canonical URL Yoast computed, or false to omit it.
	 * @param mixed $presentation Yoast's Indexable_Presentation, whose model holds the category's custom canonical.
	 * @return mixed The bare-slug link to the current page on category archives. $canonical unchanged elsewhere,
	 *               when it is false, or when the category has a custom canonical.
	 */
	public function filter_yoast_canonical( mixed $canonical, mixed $presentation = null ): mixed {
		global $wp_rewrite;

		$result               = $canonical;
		$has_custom_canonical = is_object( $presentation ) && ! empty( $presentation->model->canonical );

		if ( false !== $canonical && ! $has_custom_canonical && is_category() ) {
			$category_link = get_category_link( get_queried_object_id() );

			if ( is_string( $category_link ) && '' !== $category_link ) {
				$result      = $category_link;
				$page_number = (int) get_query_var( 'paged' );

				if ( $page_number <= 1 ) {
					// Page 1 is the category link itself.
				} elseif ( str_contains( $category_link, '?' ) ) {
					// Plain permalinks, or a term_link filter that added a query string.
					$result = add_query_arg( 'paged', $page_number, $category_link );
				} else {
					$result = trailingslashit( $category_link ) . user_trailingslashit( $wp_rewrite->pagination_base . '/' . $page_number, 'paged' );
				}
			}
		}

		return $result;
	}
}
