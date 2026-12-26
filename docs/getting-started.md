# Getting started

## Requirements

- WordPress 7.2 or later
- PHP 8.2 or later
- Pretty permalinks. With **Settings → Permalinks** set to *Plain*, category URLs have no
  `/category/` base to remove

## Install

1. Download `remove-category-from-slug.zip` from the [latest release](https://github.com/headwalluk/remove-category-from-slug/releases/latest)
2. In the WordPress admin, go to Plugins → Add New Plugin → Upload Plugin, choose the zip, then Install Now and Activate

There is nothing to configure. Category archives move to their new URLs straight away, and the old
ones redirect.

## Check it worked

Open a category archive from your site's menu or a post. The URL should have no `/category/` in it.
Then add `/category/` back in by hand: you should be redirected to the shorter URL.

If a page starts showing a category archive instead, the page and the category have the same slug. See
[slug collisions](how-it-works.md#slug-collisions).

## Next steps

- [How it works](how-it-works.md) covers redirects, nested categories and Yoast SEO
- [Updates](updates.md) covers how new versions arrive, and how to turn that off
