<?php
/**
 * Plugin Name:       Remove Category from Slug
 * Plugin URI:        https://headwall-hosting.com/plugins/remove-category-from-slug/
 * Description:       Removes the "/category/" base from category archive URLs and 301-redirects the old URLs.
 * Version:           2.0.0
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

define( 'RCFS_VERSION', '2.0.0' );
define( 'RCFS_FILE', __FILE__ );
define( 'RCFS_PATH', plugin_dir_path( __FILE__ ) );
define( 'RCFS_BASENAME', plugin_basename( __FILE__ ) );

require_once RCFS_PATH . 'constants.php';
require_once RCFS_PATH . 'functions-deprecated.php';
require_once RCFS_PATH . 'includes/class-plugin.php';

// GitHub auto-updates (admin, cron and WP-CLI only — no need to load on front-end requests).
if ( is_admin() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once RCFS_PATH . 'includes/class-github-updater.php';
	new Remove_Category_From_Slug\Github_Updater( RCFS_FILE, Remove_Category_From_Slug\UPDATER_GITHUB_REPO, RCFS_VERSION, 'rcfs_updater_enabled' );
}

/**
 * Activation hook: save our rewrite rules.
 *
 * @since 2.0.0
 */
function rcfs_activate(): void {
	Remove_Category_From_Slug\Plugin::instance()->flush_rules();
}
register_activation_hook( __FILE__, 'rcfs_activate' );

/**
 * Deactivation hook: put WordPress's own category rules back.
 *
 * @since 1.0.0
 */
function rcfs_deactivate(): void {
	Remove_Category_From_Slug\Plugin::instance()->deactivate();
}
register_deactivation_hook( __FILE__, 'rcfs_deactivate' );

/**
 * Start the plugin.
 *
 * @since 2.0.0
 */
function rcfs_run(): void {
	Remove_Category_From_Slug\Plugin::instance()->run();
	rcfs_attach_deprecated_callbacks();
}
rcfs_run();
