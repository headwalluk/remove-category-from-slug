<?php
/**
 * The rcfs_* callback names from before 2.0.0, kept until 3.0.0.
 *
 * The callbacks are now methods of Plugin. Each old name stays attached to its hook as a marker that
 * does nothing there, so remove_filter() on it can still be noticed and honoured. To drop them, delete
 * this file, its require_once and the rcfs_attach_deprecated_callbacks() call in the main plugin file.
 *
 * @package Remove_Category_From_Slug
 * @since 2.0.0
 */

use Remove_Category_From_Slug\Plugin;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * List each old callback name with its hook and the Plugin method that replaced it.
 *
 * @since 2.0.0
 *
 * @return array<int, array{hook: string, old_name: string, method: string}>
 */
function rcfs_get_deprecated_callbacks(): array {
	$names = array(
		array( 'init', 'rcfs_override_permastruct', 'override_permastruct' ),
		array( 'init', 'rcfs_load_textdomain', 'load_textdomain' ),
		array( 'category_rewrite_rules', 'rcfs_category_rewrite_rules', 'build_category_rules' ),
		array( 'created_category', 'rcfs_flush_rules', 'flush_rules' ),
		array( 'edited_category', 'rcfs_flush_rules', 'flush_rules' ),
		array( 'delete_category', 'rcfs_flush_rules', 'flush_rules' ),
		array( 'query_vars', 'rcfs_register_query_vars', 'register_query_vars' ),
		array( 'request', 'rcfs_redirect_old_urls', 'redirect_old_urls' ),
		array( 'wpseo_canonical', 'rcfs_filter_yoast_canonical', 'filter_yoast_canonical' ),
	);

	return array_map( fn( array $row ): array => array_combine( array( 'hook', 'old_name', 'method' ), $row ), $names );
}

/**
 * Attach the old names as markers, and the check that runs just ahead of the Plugin methods.
 *
 * @since 2.0.0
 */
function rcfs_attach_deprecated_callbacks(): void {
	foreach ( rcfs_get_deprecated_callbacks() as $callback ) {
		add_filter( $callback['hook'], $callback['old_name'] );
		add_filter( $callback['hook'], 'rcfs_sync_deprecated_callbacks', 9 );
	}
}

/**
 * Detach each Plugin method whose old name has been removed, and re-attach it if the old name comes back.
 *
 * Checks every hook, not only the one running, so a removal made early is honoured from "init" on.
 *
 * @since 2.0.0
 *
 * @param mixed $value The filtered value, or an action's first argument.
 * @return mixed The value, unchanged.
 */
function rcfs_sync_deprecated_callbacks( mixed $value = null ): mixed {
	static $detached = array();

	foreach ( rcfs_get_deprecated_callbacks() as $callback ) {
		$hook         = $callback['hook'];
		$key          = $hook . ' ' . $callback['method'];
		$method       = array( Plugin::instance(), $callback['method'] );
		$old_priority = has_filter( $hook, $callback['old_name'] );

		if ( false === $old_priority && false !== has_filter( $hook, $method ) ) {
			remove_filter( $hook, $method );
			$detached[ $key ] = true;
			_deprecated_function( esc_html( $callback['old_name'] ), '2.0.0', esc_html( Plugin::class . '::' . $callback['method'] ) );
		} elseif ( false !== $old_priority && isset( $detached[ $key ] ) ) {
			add_filter( $hook, $method, $old_priority, 'wpseo_canonical' === $hook ? 2 : 1 );
			unset( $detached[ $key ] );
		} else {
			// In step already.
		}
	}

	return $value;
}

/**
 * Whether an old name is being run as a marker on its own hook, not called directly.
 *
 * Once removed from the hook it is no longer a marker, so a site's replacement callback can still call it.
 * Logs a deprecation notice for a direct call.
 *
 * @since 2.0.0
 *
 * @param string $old_name The old function name.
 * @return bool
 */
function rcfs_is_deprecated_marker( string $old_name ): bool {
	$is_marker = false;
	$method    = '';

	foreach ( rcfs_get_deprecated_callbacks() as $callback ) {
		if ( $old_name === $callback['old_name'] ) {
			$method    = $callback['method'];
			$is_marker = $is_marker || ( current_filter() === $callback['hook'] && false !== has_filter( $callback['hook'], $old_name ) );
		}
	}

	if ( ! $is_marker ) {
		_deprecated_function( esc_html( $old_name ), '2.0.0', esc_html( Plugin::class . '::' . $method ) );
	}

	return $is_marker;
}

/**
 * Flush rewrite rules.
 *
 * @since 1.0.0
 * @deprecated 2.0.0 Use Plugin::flush_rules().
 */
function rcfs_flush_rules(): void {
	if ( ! rcfs_is_deprecated_marker( __FUNCTION__ ) ) {
		Plugin::instance()->flush_rules();
	}
}

/**
 * Load the plugin's translations.
 *
 * @since 1.2.0
 * @deprecated 2.0.0 Use Plugin::load_textdomain().
 */
function rcfs_load_textdomain(): void {
	if ( ! rcfs_is_deprecated_marker( __FUNCTION__ ) ) {
		Plugin::instance()->load_textdomain();
	}
}

/**
 * Strip the category base from the category permastruct.
 *
 * @since 1.0.0
 * @deprecated 2.0.0 Use Plugin::override_permastruct().
 */
function rcfs_override_permastruct(): void {
	if ( ! rcfs_is_deprecated_marker( __FUNCTION__ ) ) {
		Plugin::instance()->override_permastruct();
	}
}

/**
 * Build category rewrite rules without the "/category/" base.
 *
 * @since 1.0.0
 * @deprecated 2.0.0 Use Plugin::build_category_rules().
 *
 * @param mixed $category_rewrite Existing rules.
 * @return mixed
 */
function rcfs_category_rewrite_rules( mixed $category_rewrite ): mixed {
	return rcfs_is_deprecated_marker( __FUNCTION__ ) ? $category_rewrite : Plugin::instance()->build_category_rules( $category_rewrite );
}

/**
 * Register the query var used by the legacy-URL redirect.
 *
 * @since 1.0.0
 * @deprecated 2.0.0 Use Plugin::register_query_vars().
 *
 * @param mixed $public_query_vars Public query var names.
 * @return mixed
 */
function rcfs_register_query_vars( mixed $public_query_vars ): mixed {
	return rcfs_is_deprecated_marker( __FUNCTION__ ) ? $public_query_vars : Plugin::instance()->register_query_vars( $public_query_vars );
}

/**
 * Redirect old "/category/<slug>/" requests.
 *
 * @since 1.0.0
 * @deprecated 2.0.0 Use Plugin::redirect_old_urls().
 *
 * @param mixed $query_vars Parsed query vars.
 * @return mixed
 */
function rcfs_redirect_old_urls( mixed $query_vars ): mixed {
	return rcfs_is_deprecated_marker( __FUNCTION__ ) ? $query_vars : Plugin::instance()->redirect_old_urls( $query_vars );
}

/**
 * Re-point Yoast SEO's canonical URL at the bare-slug category link.
 *
 * @since 1.0.1
 * @deprecated 2.0.0 Use Plugin::filter_yoast_canonical().
 *
 * @param mixed $canonical    The canonical URL Yoast computed, or false to omit it.
 * @param mixed $presentation Yoast's Indexable_Presentation.
 * @return mixed
 */
function rcfs_filter_yoast_canonical( mixed $canonical, mixed $presentation = null ): mixed {
	return rcfs_is_deprecated_marker( __FUNCTION__ ) ? $canonical : Plugin::instance()->filter_yoast_canonical( $canonical, $presentation );
}
