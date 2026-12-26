# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Repository: public

Follows the **headwall-wp-plugin** skill, which holds the shared conventions: PHP style,
templates, logging, comments, public-contract rules, testing, release and the GitHub updater.
Load it before working on this plugin. This file holds only what is specific to Remove Category
from Slug.

## Project tracking

This repo is tracked in HISP Projects, project 55. Use the `hisp-projects` skill: read the
bundle at the start of a session, keep items ticked as work lands, and edit planning pages in HISP
rather than in files. `dev-notes/` holds only the test harnesses, logs and scratch notes, and the
archived tracker.

## Project Overview

Remove Category from Slug removes the `/category/` base from category archive URLs
(`/category/news/` → `/news/`) and 301-redirects the old URLs. It is intentionally minimal: a
few rewrite hooks, no settings, no admin UI, no telemetry, no SDKs. If a change pulls in vendor
libraries, settings pages or admin notices, the scope has drifted.

- **Namespace:** `Remove_Category_From_Slug` for constants and classes · **Text domain:**
  `remove-category-from-slug` (user-facing strings only in `views/plugin-description.php`) · **Prefixes:** `rcfs_`, `RCFS_`
- **PHP / WordPress floor:** 8.2 / 7.2, the skill's default
- **No build system:** no npm, no Composer, no bundler

**Deprecated global functions.** Before 2.0.0 the callbacks were global `rcfs_*` functions, documented
as removable with `remove_filter()`. `functions-deprecated.php` keeps the old names working until
3.0.0. Add nothing to it; new code goes in the namespace.

WPML support and branches for old WordPress versions are omitted on purpose.

## Testing

Harnesses are in `dev-notes/testing/`, run with `wp eval-file`. `test-yoast-canonical.php` creates
temporary categories, fetches pages over HTTP and removes them, so don't run it alongside another.
The rest is checked against the dev site with WP-CLI and curl:

```bash
SITE_URL=$(wp option get home)
CATEGORY_SLUG=$(wp term list category --field=slug | head -1)
wp rewrite flush
wp rewrite list --match="/${CATEGORY_SLUG}/"
curl -sk -o /dev/null -w '%{http_code} %{redirect_url}\n' "${SITE_URL}/category/${CATEGORY_SLUG}/"
curl -sk -o /dev/null -w '%{http_code}\n' "${SITE_URL}/?category_redirect%5B%5D=x"   # must not be 500
wp eval 'var_dump( Remove_Category_From_Slug\Plugin::instance()->filter_yoast_canonical( null ) );' # defensive path
```

Reset any state you touch (`wp transient delete remove_category_from_slug_github_release`).

## Architecture

### Entry Point

`remove-category-from-slug.php` defines `RCFS_VERSION`, `RCFS_FILE`, `RCFS_PATH` and
`RCFS_BASENAME`, loads the other files, and holds only the activation, deactivation and run
functions. The GitHub updater is constructed there, on admin, cron and WP-CLI requests only.

`Plugin::run()` attaches every hook as the main file loads. Don't defer it to `plugins_loaded` or
`init`: on activation both have already fired, and the flush would save WordPress's own rules.

### Hook Strategy

1. **`init` → override the category permastruct.** `$wp_rewrite->extra_permastructs['category']['struct'] = '%category%'` makes `get_category_link()` return the bare slug.
2. **`category_rewrite_rules` → rebuild rules per category.** Three rules per category (root, paged, feed) on the bare slug, with parent slugs joined by `/` via `get_category_parents()`.
3. **301 redirect for old URLs.** A catch-all rule maps `/<old_base>/(.*)` to the `category_redirect` query var; the `request` filter redirects it with `wp_safe_redirect()`, keeping the visitor's query string.
4. **`wpseo_canonical`:** on category archives, replaces Yoast SEO's cached `/category/` canonical with `get_category_link()` plus the page number. A custom canonical or `false` is left alone.
5. **`init` → load the text domain.**

Rewrite rules are flushed on activation, deactivation, and `created_category` / `edited_category` / `delete_category`.

### Key Files

| File | Purpose |
|------|---------|
| `remove-category-from-slug.php` | Plugin header, constants, loading, activation and deactivation |
| `includes/class-plugin.php` | `Plugin::run()` wires every hook; the rewrite, redirect and canonical callbacks |
| `functions-deprecated.php` | The `rcfs_*` callback names from before 2.0.0, until 3.0.0 |
| `constants.php` | Namespaced constants: query var, default category base, updater repository |
| `includes/class-github-updater.php` | The shared updater, ported from Quick 2FA. Never edit it here; see the skill's `github-updater.md` |
| `assets/icon.svg`, `assets/banner.svg`, `views/plugin-description.php` | Shown by the updater on the Updates screen and in *View details*. The banner is generated from the icon; see the skill's `scaffold.md` |
| `uninstall.php` | Deletes the updater's cached release transients via `Github_Updater::delete_cache()`. The plugin stores nothing else |

## Public Contracts

The skill's `public-contracts.md` has the rules. This plugin's contracts:

| Contract | Breaks when |
|----------|-------------|
| `Plugin::instance()`, and the callback method names and priorities | renamed or changed. Sites may `remove_filter()` them (see `docs/developers/hooks-and-filters.md`) |
| The old `rcfs_*` callback names | removed before 3.0.0 |
| `rcfs_updater_enabled` filter | renamed or removed |
| `category_redirect` query var | renamed. It is public, so it also arrives from query strings |
| Generated URLs (`/<parent>/<child>/`, paged, feed) | changed. Every inbound link and search ranking depends on them |
| Transient keys `remove_category_from_slug_github_release`, `_failed` and `_changelog` | the plugin slug changes, or the updater's naming scheme does; old caches are orphaned. Named `rcfs_github_*` in 1.1.0 |

### Where the Plugin Runs

- **Request context.** Callbacks run under WP-CLI, cron, AJAX and REST as well as browser requests. Check for what the code needs
- **Multisite is untested.** Rules are per-site; nothing is network-wide

## Release

Follow the skill's `release.md` (public). The version lives in the `Version:` header and
`RCFS_VERSION`; `.github/workflows/release.yml` refuses to build unless both match the tag. See
`docs/updates.md` for what a mismatch does to installed sites.

## Reference Files

`docs/` is tracked and public, one audience per document:

- `docs/how-it-works.md`, `docs/updates.md`: site owners and self-hosters
- `docs/developers/hooks-and-filters.md`: the public extension surface

`dev-notes/testing/` (private, untracked): the test harnesses.

## Translations

Run `wp-translate . --check-instructions` after a `wp-translate` upgrade; if it reports drift,
run `wp-translate . --sync-instructions` and review the diff. Never hand-edit inside the
`wp-translate:begin`/`end` markers: the block is hash-validated and edits break it.

<!-- wp-translate:begin v=1.2.0 hash=cf9a74bec8090b260eac9ed6c5b76f690565d014b28da2ccd29d235bc9b743f9 -->
## Translating this plugin (wp-translate conventions)

This plugin's `.po`/`.mo` files are generated from source by
[wp-translate](https://github.com/headwalluk/wp-translate-tool), which
machine-translates strings with DeepL. Machine translation is only as good as
the strings you give it — follow these conventions when adding or editing
user-facing text.

### 1. Disambiguate short or ambiguous strings with `_x()`

DeepL handles full sentences well but guesses badly on short, context-free
labels. Give it context with `_x()` (or `esc_html_x()`, `_ex()`):

```php
// Ambiguous out of context — DeepL may read "Sent" as "late", "Folder" as "leaflet"
__( 'Sent', 'remove-category-from-slug' );

// Disambiguated — the context is passed to the translator and to DeepL
_x( 'Sent', 'email delivery status', 'remove-category-from-slug' );
_x( 'Folder', 'IMAP mailbox', 'remove-category-from-slug' );
_x( 'Open', 'verb; button label', 'remove-category-from-slug' );
```

The context (2nd argument) is never shown to users. Use it whenever a string is a
single word, a short label, or has more than one plausible meaning.

### 2. Use placeholders, never concatenation

Build dynamic text with `printf`/`sprintf` so the whole sentence translates as a
unit, and add a `translators:` comment to explain each placeholder:

```php
/* translators: %s is the user's display name */
printf( esc_html__( 'Welcome back, %s', 'remove-category-from-slug' ), $name );
```

Never split a sentence across multiple translation calls — word order differs
between languages.

### 3. Use `_n()` for anything that can be counted

Never build a count-dependent sentence by hand, and never settle for a single
form that reads correctly only for one number. Languages differ in how many
plural forms they have — English and German have two, French treats 0 as
singular, Polish and Russian have three, Japanese has one, Arabic has six — and
`_n()` is the only way to express that.

```php
// Wrong — "1 reviews", and untranslatable into languages with other forms
printf( esc_html__( '%d reviews', 'remove-category-from-slug' ), $count );

// Right — wp-translate fills every form the target locale needs
printf(
    esc_html( _n( '%d review', '%d reviews', $count, 'remove-category-from-slug' ) ),
    $count
);
```

Keep the placeholder in **both** forms, even when the singular reads fine
without it (`'%d review'`, not `'One review'`) — some locales use the singular
slot for other numbers too.

For a short or ambiguous countable noun, use `_nx()` — the plural equivalent of
`_x()` — so the context reaches DeepL:

```php
// "Review" alone is ambiguous: critique? opinion? inspection?
_nx( '%d review', '%d reviews', $count, 'customer feedback on a company', 'remove-category-from-slug' );
```

**Locales needing more than two forms will have their extra slots left empty for
a human translator.** DeepL supplies a singular and a plural; nobody can invent
Polish's third form from those, and wp-translate deliberately leaves it blank
rather than filling it with a plausible guess. Expect to see empty
`msgstr[2]` entries in `pl_PL` — that is correct behaviour, not a failure.

### 4. Acronyms and technical tokens

wp-translate keeps common acronyms (`TLS`, `API`, `SMTP`, `URL`, `ID`, `UTC`, …)
verbatim automatically. If you introduce an unusual acronym or product name that
must not be translated, keep it as its own standalone string so it is recognised,
or ask the maintainer to add it to the tool's acronym list.

### 5. Don't translate dates — let WordPress localise them

Never add month or day-of-week names (full or abbreviated) as translatable
strings. DeepL frequently mistranslates short forms like `Mon`, `Tue`, `Jan`,
`Feb` even with context hints. WordPress already ships locale-aware names — use
`$wp_locale`:

```php
global $wp_locale;
$wp_locale->get_month( $month_number );        // "January" (1-based)
$wp_locale->get_month_abbrev( $month_name );   // "Jan"
$wp_locale->get_weekday( $weekday_number );     // "Monday" (0 = Sunday)
$wp_locale->get_weekday_abbrev( $weekday_name ); // "Mon"
```

For formatted dates, prefer `wp_date()` / `date_i18n()`, which localise month and
day names automatically.

### 6. English source dialect

Write source strings in standard English. wp-translate handles English targets
locally (no DeepL): `en`/`en_US` use the source as-is, and `en_GB`/`en_AU`/… get
American spellings converted to British automatically (`color` → `colour`).

### Running wp-translate

After changing strings, regenerate translations:

```bash
wp-translate /path/to/this-plugin              # auto-detect locales from languages/
wp-translate /path/to/this-plugin en_GB,fr_FR  # explicit locales
wp-translate /path/to/this-plugin --dry-run    # preview; no API calls, no writes
```

Requires WP-CLI (`wp`) and a DeepL API key at `~/.config/deepl.env`. The tool
regenerates the `.pot` from source, translates new/changed strings for each
locale, and compiles the `.mo` files.
<!-- wp-translate:end -->
