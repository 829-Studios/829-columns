# 829 Columns

829 Studios' column shortcodes. It replaces two abandoned plugins,
**Column Shortcodes** (Codepress) and **Easy Columns** (Pat Friedl).
829 Studios maintains it.

Install it, and pages built with either old plugin keep rendering the same
way. Then run one WP-CLI command to move their content onto the `e29_`
shortcodes, and deactivate the old plugin.

Requires WordPress 5.8+ and PHP 7.4+ (tested on 7.4, 8.2, 8.4).

## Shortcodes

```
[e29_row gap="md" stack="md" align="top" class="" id=""]
  [e29_col width="1/3" padding="" class="" id="" style=""] … [/e29_col]
  [e29_col width="2/3"] … [/e29_col]
[/e29_row]

[e29_div class="" id="" style=""] … [/e29_div]
```

| Attribute | Values | Default |
|---|---|---|
| `width` | `1/1 1/2 1/3 2/3 1/4 3/4 1/5 2/5 3/5 4/5 1/6 5/6` | `1/1` |
| `gap` | `none sm md lg` (0 / 2% / 4% / 6% between columns) | `md` |
| `stack` | `none sm md lg`: the screen size below which columns stack (576 / 768 / 1024px) | `md` |
| `align` | `top center bottom stretch` | (stretch) |
| `padding` | any CSS padding, applied to an inner wrapper | none |

Rows are flexbox, so a row needs no "last" column. To nest divs, use
`[e29_div1]` … `[e29_div5]`, because WordPress can't nest a shortcode inside
itself.

Filters: `e29_columns_load_styles` (return false to skip the grid CSS).

## Legacy tags

The plugin keeps rendering the old tags, so a site can drop the old plugin
without touching its content:

* **Column Shortcodes:** `one_half`, `one_half_last`, … `full_width`.
  Markup and CSS are byte-identical to 1.0.1, and the old `cpsh_prefix`,
  `cpsh_column_shortcodes` and `cpsh_load_styles` filters still work.
* **Easy Columns:** `ezcol_*` / `wpcol_*` columns, dividers and clears,
  `ezdiv`, `ezdiv1`–`5`, `wpdiv`, and the custom CSS from the plugin's
  settings (`easycol_options`). Markup matches 2.1.x, except that
  attributes are now escaped. The old plugin let editors inject script
  through `class`, `id` and `style`.

Each old stylesheet loads only if the site's content uses that plugin's
tags. The plugin checks posts, post meta and options on activation and on
every `scan` and `convert`. If someone adds an old tag later, that page
still gets the CSS and later pages load it normally.

If the original plugin is still active, its tags are left alone and an
admin notice says so. Turn the layer off per site in `wp-config.php`:

```php
define( 'E29_COLUMNS_LEGACY', false );               // both off
define( 'E29_COLUMNS_LEGACY', 'column-shortcodes' );  // only this set
```

## Rolling out to a site

**Step 1, every site: swap the plugin.** Activate 829 Columns, then
deactivate Column Shortcodes or Easy Columns. Pages render the same markup
with the same CSS, so nothing changes visually.

**Step 2, only if the theme allows it: convert the content.** Converted
content renders e29 markup, so any theme CSS written for the old classes
(`.content-column`, `.one_half`, `.last_column`, `.ezcol-*`…) stops
applying. Check first:

```bash
wp e29-columns theme-check                # theme or Customizer CSS that styles the old classes
```

If it finds anything, leave the site on step 1, or update the theme CSS
first. `convert` refuses to run on such a theme unless you pass `--force`.

```bash
wp e29-columns scan                       # what's where, by post / meta / widget
wp e29-columns convert --dry-run --diff   # preview every change
wp e29-columns convert                    # do it
wp e29-columns scan                       # should report nothing left
```

Back up the database first. Post content saves a revision, but post meta
and widgets don't.

`convert` options: `--post_id=<ids>`, `--post_type=<types>`, `--skip-meta`,
`--skip-widgets`, `--force`, `--format=table|csv|json`.

`convert` covers post content, post meta (such as ACF WYSIWYG fields) and
text, custom HTML and block widgets. It doesn't touch anything it can't
convert safely. It reports those items for manual review: nested columns,
mismatched or unclosed tags, and serialized meta. Rows that never got a
`_last`/`_end` tag are closed automatically, with a warning.

Once `scan` is clean, the old stylesheets stop loading on their own. You
can also set `E29_COLUMNS_LEGACY` to `false` to stop registering the old
tags.

## Updates

Sites update themselves from this repo's GitHub releases, through
**Dashboard → Updates** like any other plugin. No setup is needed.

Pick a channel in `wp-config.php` (optional, defaults to `stable`):

```php
define( 'E29_COLUMNS_UPDATE_CHANNEL', 'beta' );
```

| Channel | Site updates to |
| --- | --- |
| `stable` *(default)* | Normal releases only. **Use this on production.** |
| `beta` | Newest pre-release, whichever branch it came from |
| `branch:<slug>` | Pre-releases from one branch only |

GitHub allows 60 anonymous API requests an hour per IP address. If many
sites share one host IP and update checks start failing, give them a
token with no scopes (`define( 'E29_COLUMNS_GITHUB_TOKEN', '…' );`).
It only raises the rate limit.

Composer (Bedrock) installs ship without the plugin's own `vendor/`, so they
skip the self-updater and update through Composer.

## Releases

Same process as wordpress-tools. `main` is the next version in progress.
Merging to it ships nothing; sites only update when a release is published.

1. **Start the cycle** with a PR that bumps `main` right after the previous release:
   `npm run set-version 1.1.0` (updates the plugin header, `E29_COLUMNS_VERSION` and `package.json`).
2. **Merge feature PRs into `main`.** Each adds its CHANGELOG entry under `## [Unreleased]`
   and leaves the version alone.
3. **Test a branch on staging** (optional): **Actions → Publish pre-release → Run workflow**,
   pick the branch, then add the `define()` from the release notes to the staging site.
   Pre-releases are `<version>-beta.<run>.<branch-slug>` and are deleted when the branch
   merges or is deleted.
4. **Release:** rename `## [Unreleased]` to `## [1.1.0] - <date>`, merge that, then tag `main`:
   ```bash
   gh release create 1.1.0 --target main --generate-notes
   ```
   Actions builds the zip and attaches it. The tag must match the plugin version, or the
   build fails. Sites on `stable` pick it up within a day.

**Hotfix while `main` has unreleased work:** branch from the last release tag, release
`1.0.1` from that branch, then merge it into `main`, keeping `main`'s version.

## Development

```bash
composer install && npm install   # npm install also sets up the Husky hooks
composer lint                     # PHPCS (WPCS, PHPCompatibility, VIP sniffs)
npm run lint                      # ESLint on npm-scripts
composer test                     # converter and update-channel unit tests (no WordPress)
```

Husky runs `lint-staged` on commit and the full lint plus unit tests on
push. CI runs the same on every PR, with tests on PHP 7.4, 8.2 and 8.4.

Integration tests render fixtures in WordPress Playground with the ORIGINAL
plugins and with 829 Columns, diff the HTML, then run `scan` / `convert`
on real posts. They need Node 20.18+ and local copies of both old plugins.
Easy Columns has to be a PHP 8-safe fork (for example 829-easy-columns),
because stock 2.1.3 never registers its shortcodes on PHP 8.

```bash
CS_PLUGIN=/path/to/column-shortcodes EC_PLUGIN=/path/to/php8-easy-columns \
  tests/integration/run.sh 8.2
php tests/integration/preview.php tests/integration/output/php-8.2   # side-by-side HTML
```

## Credits

The legacy layer is derived from Column Shortcodes by Codepress and Easy
Columns by Pat Friedl. Both are GPL. This plugin is GPL-2.0-or-later.
