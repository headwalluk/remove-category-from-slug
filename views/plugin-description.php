<?php
/**
 * Plugin Description Template
 *
 * Printed by Github_Updater in the "View details" panel, which allows only basic HTML.
 *
 * @package Remove_Category_From_Slug
 * @since 2.1.0
 */

namespace Remove_Category_From_Slug;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

$rcfs_docs_url = 'https://github.com/' . UPDATER_GITHUB_REPO . '/tree/main/docs';

printf(
	'<p>%s</p>',
	sprintf(
		/* translators: 1: a category address with the base, 2: the same address without it */
		esc_html__( 'Remove Category from Slug takes the category base out of your category archive addresses, so %1$s becomes %2$s. There is nothing to set up: activate it and the addresses change.', 'remove-category-from-slug' ),
		'<code>/category/news/</code>',
		'<code>/news/</code>'
	)
);

printf( '<h4>%s</h4>', esc_html__( 'What it does', 'remove-category-from-slug' ) );

$rcfs_features = array(
	__( 'Shortens the addresses of all your categories, including child categories, later pages and feeds.', 'remove-category-from-slug' ),
	__( 'Permanently redirects the old addresses to the new ones, so existing links and bookmarks keep working.', 'remove-category-from-slug' ),
	__( 'Works with a custom category base, if you have set one on the Permalinks screen.', 'remove-category-from-slug' ),
	sprintf(
		/* translators: %s: Yoast SEO, a plugin name */
		__( 'Keeps the canonical URLs from %s in step with the new addresses.', 'remove-category-from-slug' ),
		'Yoast SEO'
	),
);

echo '<ul>';
foreach ( $rcfs_features as $rcfs_feature ) {
	printf( '<li>%s</li>', esc_html( $rcfs_feature ) );
}
echo '</ul>';

printf( '<h4>%s</h4>', esc_html__( 'Before you start', 'remove-category-from-slug' ) );

printf(
	'<p>%s</p>',
	esc_html__( 'Check that no category shares its slug with a page. Both would want the same address, and the category wins, so visitors would no longer reach the page. Rename one of them first.', 'remove-category-from-slug' )
);

printf(
	'<p>%s</p>',
	esc_html__( 'If you deactivate the plugin later, the original addresses come back and links to the short ones can stop working.', 'remove-category-from-slug' )
);

printf( '<p><a href="%s">%s</a></p>', esc_url( $rcfs_docs_url ), esc_html__( 'Read the documentation', 'remove-category-from-slug' ) );
