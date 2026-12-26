<?php
/**
 * Plugin Name:       Remove Category from Slug
 * Plugin URI:        https://headwall-hosting.com/plugins/remove-category-from-slug/
 * Description:       Removes the "/category/" base from category archive URLs and 301-redirects the old URLs.
 * Version:           1.2.0
 * Requires at least: 7.2
 * Requires PHP:      8.2
 * Author:            Paul Faulkner
 * Author URI:        https://headwall-hosting.com/a-web-guys-blog/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       remove-category-from-slug
 * Domain Path:       /languages
 *
 * @package Remove_Category_From_Slug
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

define( 'RCFS_VERSION', '1.2.0' );
define( 'RCFS_FILE', __FILE__ );
define( 'RCFS_PATH', plugin_dir_path( __FILE__ ) );
define( 'RCFS_BASENAME', plugin_basename( __FILE__ ) );

require_once RCFS_PATH . 'constants.php';

// GitHub auto-updates (admin, cron and WP-CLI only — no need to load on front-end requests).
if ( is_admin() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once RCFS_PATH . 'includes/class-github-updater.php';
	new Remove_Category_From_Slug\Github_Updater( RCFS_FILE, Remove_Category_From_Slug\UPDATER_GITHUB_REPO, RCFS_VERSION, 'rcfs_updater_enabled' );
}

register_activation_hook( __FILE__, 'rcfs_flush_rules' );
register_deactivation_hook( __FILE__, 'rcfs_deactivate' );

add_action( 'created_category', 'rcfs_flush_rules' );
add_action( 'edited_category', 'rcfs_flush_rules' );
add_action( 'delete_category', 'rcfs_flush_rules' );
add_action( 'init', 'rcfs_override_permastruct' );
add_action( 'init', 'rcfs_load_textdomain' );

add_filter( 'category_rewrite_rules', 'rcfs_category_rewrite_rules' );
add_filter( 'query_vars', 'rcfs_register_query_vars' );
add_filter( 'request', 'rcfs_redirect_old_urls' );
add_filter( 'wpseo_canonical', 'rcfs_filter_yoast_canonical', 10, 2 );

/**
 * Flush rewrite rules. Called on activation and whenever categories change.
 *
 * @since 1.0.0
 */
function rcfs_flush_rules(): void {
	global $wp_rewrite;
	$wp_rewrite->flush_rules();
}

/**
 * On deactivation, drop our rules and restore core's category permastruct before flushing.
 *
 * @since 1.0.0
 */
function rcfs_deactivate(): void {
	global $wp_rewrite;

	remove_filter( 'category_rewrite_rules', 'rcfs_category_rewrite_rules' );

	// An earlier flush in this request has already merged our rules in.
	$wp_rewrite->extra_rules_top = array_diff_key( $wp_rewrite->extra_rules_top, rcfs_category_rewrite_rules( array() ) );

	// With the bare "%category%" struct, core would save a catch-all rule that hides every post and page.
	$taxonomy = get_taxonomy( 'category' );
	if ( $taxonomy instanceof \WP_Taxonomy ) {
		$taxonomy->add_rewrite_rules();
	}

	rcfs_flush_rules();
}

/**
 * Load the plugin's translations from languages/.
 *
 * @since 1.2.0
 */
function rcfs_load_textdomain(): void {
	load_plugin_textdomain( 'remove-category-from-slug', false, dirname( RCFS_BASENAME ) . '/languages' );
}

/**
 * Strip the category base from the generated category permastruct so get_category_link() returns the bare slug.
 *
 * @since 1.0.0
 */
function rcfs_override_permastruct(): void {
	global $wp_rewrite;
	$wp_rewrite->extra_permastructs['category']['struct'] = '%category%';
}

/**
 * Build category rewrite rules without the "/category/" base.
 *
 * Emits root, paged and feed rules per category, joining parent slugs with "/", plus a
 * catch-all that maps the old base to QUERY_VAR_REDIRECT for rcfs_redirect_old_urls().
 *
 * @since 1.0.0
 *
 * @param mixed $category_rewrite Existing rules (discarded).
 * @return array<string, string>
 */
function rcfs_category_rewrite_rules( mixed $category_rewrite ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Filter signature; core's rules are replaced, not extended.
	global $wp_rewrite;
	static $previous_rules = array();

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

	$old_base = (string) get_option( 'category_base' );
	$old_base = '' !== $old_base ? trim( $old_base, '/' ) : Remove_Category_From_Slug\DEFAULT_CATEGORY_BASE;

	$rules[ $old_base . '/(.*)$' ] = 'index.php?' . Remove_Category_From_Slug\QUERY_VAR_REDIRECT . '=$matches[1]';

	// Core merges these into extra_rules_top and never empties it, so a second flush in one process keeps dropped rules.
	$wp_rewrite->extra_rules_top = array_diff_key( $wp_rewrite->extra_rules_top, array_diff_key( $previous_rules, $rules ) );
	$previous_rules              = $rules;

	return $rules;
}

/**
 * Register the query var used by the legacy-URL redirect.
 *
 * @since 1.0.0
 *
 * @param mixed $public_query_vars Public query var names.
 * @return mixed The list with our query var added, or the input unchanged if it isn't an array.
 */
function rcfs_register_query_vars( mixed $public_query_vars ): mixed {
	if ( is_array( $public_query_vars ) ) {
		$public_query_vars[] = Remove_Category_From_Slug\QUERY_VAR_REDIRECT;
	}

	return $public_query_vars;
}

/**
 * 301-redirect any request that still uses the old "/category/<slug>/" form to the bare slug URL.
 *
 * @since 1.0.0
 *
 * @param mixed $query_vars Parsed query vars.
 * @return mixed The query vars, without ours if it held anything other than a path.
 */
function rcfs_redirect_old_urls( mixed $query_vars ): mixed {
	$redirect_path = is_array( $query_vars ) ? ( $query_vars[ Remove_Category_From_Slug\QUERY_VAR_REDIRECT ] ?? null ) : null;

	if ( null === $redirect_path ) {
		// Not a legacy category URL.
	} elseif ( is_string( $redirect_path ) && '' !== $redirect_path ) {
		$target = trailingslashit( home_url() ) . user_trailingslashit( $redirect_path, 'category' );
		wp_safe_redirect( $target, 301 );
		exit();
	} else {
		// The query var is public, so "?category_redirect[]=" arrives as an array.
		unset( $query_vars[ Remove_Category_From_Slug\QUERY_VAR_REDIRECT ] );
	}

	return $query_vars;
}

/**
 * Re-point Yoast SEO's canonical URL at the bare-slug category link, keeping the page number.
 *
 * Yoast caches term permalinks in its indexables, so it keeps emitting "/category/<slug>/".
 * See docs/how-it-works.md.
 *
 * @since 1.0.1
 *
 * @param mixed $canonical    The canonical URL Yoast computed, or false to omit it.
 * @param mixed $presentation Yoast's Indexable_Presentation, whose model holds the category's custom canonical.
 * @return mixed The bare-slug link to the current page on category archives. $canonical unchanged elsewhere,
 *               when it is false, or when the category has a custom canonical.
 */
function rcfs_filter_yoast_canonical( mixed $canonical, mixed $presentation = null ): mixed {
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
