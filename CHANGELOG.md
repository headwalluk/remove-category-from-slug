# Changelog

All notable changes to this project are documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.1.0] - 2026-12-26

### Added
- An icon, shown beside the plugin's updates.
- **View details** has a banner and a fuller description: what the plugin does, and what to check before relying on it.

## [2.0.0] - 2026-12-26

**For developers: the plugin's `rcfs_*` callback functions are deprecated.** They are now methods of `Remove_Category_From_Slug\Plugin`. Code that calls the old functions, or removes them with `remove_filter()` or `remove_action()`, keeps working and logs a deprecation notice when `WP_DEBUG` is on. The old names will be removed in 3.0.0. `docs/developers/hooks-and-filters.md` lists the replacements. If you have no custom code for this plugin, there is nothing to do.

### Changed
- The main plugin file now only loads the plugin. The hooks and callbacks are in `includes/class-plugin.php`. Category URLs and rewrite rules are the same as in 1.2.0.

### Deprecated
- `rcfs_flush_rules()`, `rcfs_load_textdomain()`, `rcfs_override_permastruct()`, `rcfs_category_rewrite_rules()`, `rcfs_register_query_vars()`, `rcfs_redirect_old_urls()` and `rcfs_filter_yoast_canonical()`. Use the methods of `Plugin` instead.

### Fixed
- Redirects from old `/category/...` URLs keep the query string, so `/category/news/?utm_source=example` goes to `/news/?utm_source=example`. Since 1.0.0.
- Old category URLs redirect on sites whose post permalinks start with fixed text. With `/blog/%postname%/`, `/blog/category/news/` now goes to `/news/`. Since 1.0.0.
- A custom category base containing punctuation, such as `topics.v2`, no longer redirects unrelated URLs that look similar. Since 1.0.0.
- Removing only the callback that builds the category rules no longer makes pages and posts return 404. Since 1.0.0.

## [1.2.0] - 2026-12-26

**Requires WordPress 7.2.** Update WordPress first. The updater in 1.1.1 and earlier doesn't check, so an older site is still shown this release: the Updates screen refuses to install it, but a background auto-update can still go through.

### Added
- The plugin loads its translations from `languages/`, with a British English (`en_GB`) translation of the plugin header.
- **View details** and the auto-updates link are always shown in the plugin's row on the Plugins screen, not only while an update is waiting. The panel's changelog tab lists the ten newest versions.
- `docs/getting-started.md`, with the requirements and installation steps that were in the README.

### Changed
- The plugin and author links on the Plugins screen now go to the plugin's page and the author's page on headwall-hosting.com.
- Minimum WordPress version raised from 6.0 to 7.2.
- The updater checks each new release's WordPress and PHP requirements, and refuses a background auto-update the site can't run.
- The updater's checks no longer send the site's address to GitHub in their user agent. WordPress still includes it when it downloads an update.
- Each GitHub Release lists what changed in it, from this file. The release workflow's third-party actions are pinned to exact commits.
- `SECURITY.md` now points to GitHub's private vulnerability reporting, with email as the alternative.
- Building the rewrite rules skips anything in the category list that isn't a term, in case another plugin filters it.
- `CLAUDE.md` now follows the shared Headwall plugin conventions and holds only what is specific to this plugin.

### Fixed
- With Yoast SEO active, page 2 onwards of a category archive now has its own URL as the canonical (`/news/page/2/`) instead of pointing at page 1. Since 1.0.1.
- A canonical URL typed into Yoast SEO for a category is no longer overwritten. Since 1.0.1.
- When other code returns `false` from `wpseo_canonical` to omit the canonical, the plugin no longer puts one back on category archives. Since 1.0.1.
- Paged category archives work on sites that change WordPress's pagination base from `page`. Since 1.0.0.
- Deactivating the plugin no longer makes posts and pages return 404 until the permalinks are next saved. Since 1.0.0.
- Turning the updater off with `rcfs_updater_enabled` now withdraws an update that had already been found. Since 1.1.0.
- Deleting several categories in one request no longer leaves rewrite rules behind for the deleted ones. Since 1.0.0.

### Removed
- `readme.txt`. The plugin isn't distributed through WordPress.org, and the updater builds its details panel from the plugin header. `README.md` and `docs/` hold its content, and release builds now check only the plugin header and `RCFS_VERSION` against the tag.

## [1.1.1] - 2026-11-07

### Changed
- The GitHub updater is now a verbatim copy of the shared Headwall updater, configured from the main plugin file. No behaviour change: `rcfs_updater_enabled` works as before.
- The updater's cache transients are renamed from `rcfs_github_release` / `rcfs_github_failed` to `remove_category_from_slug_github_release` / `remove_category_from_slug_github_failed`. They hold only cached release data; the old ones expire on their own within 12 hours, and the first check after upgrading makes one fresh GitHub request.
- `docs/updates.md` now shows how to force a fresh update check.

## [1.1.0] - 2026-10-05

### Added
- In-plugin GitHub updater: new releases are offered on the Plugins screen. Disable with the `rcfs_updater_enabled` filter.
- `uninstall.php`, which removes the updater's cached release data.
- Release workflow refuses to build unless the plugin header, `RCFS_VERSION` and the `readme.txt` stable tag match the tag.
- `docs/` for site owners and developers, `SECURITY.md`, and `phpcs.xml`.

### Fixed
- A request with `?category_redirect[]=` no longer causes a fatal error (HTTP 500). Since 1.0.0.
- `rcfs_filter_yoast_canonical()` no longer throws a `TypeError` when another `wpseo_canonical` callback returns `null`. Since 1.0.1.
- A category whose parent chain cannot be resolved is served at its bare slug instead of causing a fatal error while rules are built. Since 1.0.0.

### Changed
- Minimum PHP version raised from 8.0 to 8.2; earlier versions are end-of-life.
- The legacy-URL redirect uses `wp_safe_redirect()` and `home_url()`.

## [1.0.1] - 2026-06-28

### Fixed
- Yoast SEO canonical URLs on category archives now use the bare-slug form instead of the legacy `/category/<slug>/` URL, via the `wpseo_canonical` filter.

## [1.0.0] - 2026-04-27

### Added
- Initial release.
- Override category permastruct to remove the `/category/` base from generated permalinks.
- Custom `category_rewrite_rules` filter emitting root, paged, and feed rules per category, with nested-category support.
- 301 redirect from legacy `/category/<slug>/` URLs to the new bare-slug form via a `category_redirect` query var.
- Automatic rewrite-rule flush on activation, deactivation, and category create/edit/delete.
