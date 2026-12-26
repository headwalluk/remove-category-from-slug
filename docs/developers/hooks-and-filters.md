# Hooks and filters

## `rcfs_updater_enabled`

Whether the GitHub updater checks for new releases. Returning `false` also withdraws an update
already found. Since 1.1.0.

| Parameter | Type | Description |
|-----------|------|-------------|
| `$enabled` | `bool` | Default `true` |

```php
add_filter( 'rcfs_updater_enabled', '__return_false' );
```

See [Updates](../updates.md).

## Removing the plugin's own callbacks

The plugin's callbacks are methods of `Remove_Category_From_Slug\Plugin`, attached at the default
priority. Get the instance with `Plugin::instance()` and remove any of them with
`remove_filter()` / `remove_action()`. For example, to keep Yoast SEO's own canonical on category
archives, add this to a must-use plugin or a plugin of your own. In a theme it runs too late,
because `plugins_loaded` has already fired:

```php
add_action( 'plugins_loaded', 'my_site_keep_yoast_canonical' );

/**
 * Keep Yoast SEO's own canonical on category archives.
 */
function my_site_keep_yoast_canonical(): void {
	if ( class_exists( 'Remove_Category_From_Slug\Plugin' ) ) {
		$plugin = Remove_Category_From_Slug\Plugin::instance();
		remove_filter( 'wpseo_canonical', array( $plugin, 'filter_yoast_canonical' ) );
	}
}
```

| Hook | Method | Name before 2.0.0 |
|------|--------|-------------------|
| `init` | `override_permastruct` | `rcfs_override_permastruct` |
| `init` | `load_textdomain` | `rcfs_load_textdomain` |
| `category_rewrite_rules` | `build_category_rules` | `rcfs_category_rewrite_rules` |
| `query_vars` | `register_query_vars` | `rcfs_register_query_vars` |
| `request` | `redirect_old_urls` | `rcfs_redirect_old_urls` |
| `wpseo_canonical` | `filter_yoast_canonical` | `rcfs_filter_yoast_canonical` |
| `created_category`, `edited_category`, `delete_category` | `flush_rules` | `rcfs_flush_rules` |

Flush rewrite rules (`wp rewrite flush`) after removing a rewrite-related callback.

Remove `build_category_rules` only if you attach your own replacement to `category_rewrite_rules`.
Without one, category links have no rule to match and return 404. The array your callback receives is
empty: another method, `discard_catch_all_rules`, has already dropped WordPress's own rules, which
would match every page and post once the category base is gone. Leave that one attached.

### Function names from before 2.0.0

The old `rcfs_*` functions are deprecated and will be removed in 3.0.0. Until then, calling one runs
the new method, and removing one from its hook removes the new method too. Adding it back restores
the method. Calling or removing one logs a deprecation notice when `WP_DEBUG` is on.

## Query var

`category_redirect` is registered as a public query var. Any request carrying it as a
non-empty string is 301-redirected to that path under the site's home URL, keeping the rest of the
query string.
