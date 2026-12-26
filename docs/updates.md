# Updates

The plugin is distributed through
[GitHub Releases](https://github.com/headwalluk/remove-category-from-slug/releases), not the
wordpress.org directory. From 1.1.0 it updates itself: new releases appear on the **Plugins**
screen and in **Dashboard → Updates** like any other plugin update. **View details** in the
plugin's row on the Plugins screen lists the changes in recent versions.

Sites on 1.0.x need one manual install of 1.1.0 or later. After that, updates arrive
automatically.

## How it checks

The updater runs only in the admin area, under cron and under WP-CLI, never on front-end
requests. When WordPress checks for plugin updates, it asks the GitHub API for the latest
release of `headwalluk/remove-category-from-slug` and offers the `remove-category-from-slug.zip`
attached to it. It also reads that release's plugin header, for the WordPress and PHP versions it
needs.

- A successful lookup is cached for 12 hours
- A failed lookup (network error, rate limit, a release with no zip) is cached for 1 hour, so
  an unreachable API doesn't hold up every admin page for the 10-second request timeout
- The changelog is requested only when someone opens **View details**, then cached for 12 hours
- All three caches are cleared after the plugin updates

A release that needs a newer WordPress or PHP than the site has can't be installed from the
Updates screen, and a background auto-update to it is refused. Versions up to 1.1.1 don't make
this check before a background auto-update.

## What it sends

Requests go to `api.github.com` and `raw.githubusercontent.com`, and carry nothing about your site
or its users. The user agent is a plain `WordPress`, not WordPress's default, which includes the
site's address. GitHub sees the server's IP address.

## Version numbers

The installed version is read from the plugin file's `Version:` header, the value WordPress
itself shows, and not the `RCFS_VERSION` constant. If the two disagree, the updater logs an
error. The release workflow refuses to build a tag unless the header and the constant both match it,
because a mismatch makes every site see an update that never goes away.

## Forcing a fresh check

To check GitHub now instead of waiting for the cache to expire:

```bash
wp transient delete remove_category_from_slug_github_release
wp transient delete remove_category_from_slug_github_failed
wp transient delete update_plugins --network
wp plugin list --name=remove-category-from-slug --fields=name,version,update,update_version
```

`remove_category_from_slug_github_failed` is set for an hour after a failed lookup, and the
updater makes no new request while it exists. The last command runs the fresh check; visiting
**Dashboard → Updates** in the WordPress admin does the same.

## Logging

Failures (HTTP errors, malformed responses, a release with no matching zip) are always written
to the PHP error log, prefixed `Remove_Category_From_Slug Github_Updater [error]:`. Routine
tracing (cache hits, "up to date") is logged only when `WP_DEBUG` is on.

## Turning updates off

To stop update checks, on a staging site or to pin the installed version, add this to a
must-use plugin or your theme's `functions.php`:

```php
add_filter( 'rcfs_updater_enabled', '__return_false' );
```

An update already found is withdrawn at once. The plugin's row on the Plugins screen also loses its
**View details** and auto-updates links.
