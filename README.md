# Remove Category from Slug

[![Version](https://img.shields.io/github/v/release/headwalluk/remove-category-from-slug?label=version&color=blue)](https://github.com/headwalluk/remove-category-from-slug/releases/latest)
[![PHP](https://img.shields.io/badge/PHP-8.2+-purple.svg)](https://www.php.net/)
[![WordPress](https://img.shields.io/badge/WordPress-7.2+-21759B.svg)](https://wordpress.org/)
[![License](https://img.shields.io/badge/license-GPL--2.0+-green.svg)](LICENSE)

Remove Category from Slug takes the `/category/` base out of WordPress category archive URLs, so `/category/news/` becomes `/news/`. Child categories, later pages and feeds follow the same pattern. The old URLs are 301-redirected, so existing links and search rankings carry over.

It is for site owners who want shorter category URLs and nothing else. There is no settings page, no telemetry and no third-party code. If Yoast SEO is active, its canonical URLs are kept in step.

## Documentation

### Site owners

- [Getting started](docs/getting-started.md): requirements, installing it and checking it worked
- [How it works](docs/how-it-works.md): redirects, nested categories, Yoast SEO, slug collisions, deactivation
- [Updates](docs/updates.md): how the GitHub updater works, what it sends, and how to turn it off

### Developers

- [Hooks and filters](docs/developers/hooks-and-filters.md): the public extension surface
- [Changelog](CHANGELOG.md): every release, with breaking changes at the top of their entry
- [Security policy](SECURITY.md): how to report a vulnerability

## Licence

GPL v2 or later. See [LICENSE](LICENSE).
