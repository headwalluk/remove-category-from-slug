# Security policy

## Reporting a vulnerability

**Please don't report a vulnerability in a public GitHub issue.**

Use GitHub's private form: [Report a vulnerability](https://github.com/headwalluk/remove-category-from-slug/security/advisories/new).
If you can't use GitHub, email `webmaster@headwall-hosting.com`.

Please include:

- the version you tested, and the WordPress and PHP versions
- a small script or set of steps that reproduces the problem, and what happened when you ran it
- what an attacker could do with it, and what they'd need first (logged out, a customer, an editor)
- anything you haven't confirmed

Reports prepared with AI tools are welcome if you've run the reproduction yourself.

## What counts

This plugin redirects URLs that any visitor can request, and installs its own updates, so these are
the reports we're most interested in:

- a crafted URL that redirects a visitor to another site
- a request from a logged-out visitor that causes a fatal error, or takes the site down
- a way to make the updater offer or install a file that isn't a release from this repository
- a way to put script or HTML into a page through the canonical URL or the *View details* panel

A category and a page competing for the same URL, or an archive returning a 404, isn't a
vulnerability here. Please open an
[ordinary issue](https://github.com/headwalluk/remove-category-from-slug/issues) for those.

## What happens next

We'll try to reproduce the problem and tell you what we find. If it's confirmed, we'll release a
fix, then publish a GitHub security advisory. Please keep the details private until then. We'll
credit you in the advisory and the changelog unless you'd rather we didn't.

We decide case by case whether to request a CVE. There's no bug bounty.

## Supported versions

Fixes go into a new release of the latest version. Older versions aren't patched, so please check
that the problem is still there in the latest release.
