# Changelog
All notable changes to 829 Columns are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this
project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `[e29_row]`, `[e29_col]` and `[e29_div]` / `[e29_div1]`–`[e29_div5]` shortcodes on a flexbox grid, with `gap`, `stack`, `align`, `padding`, `class`, `id` and `style` options.
- Compatibility layer that renders Column Shortcodes 1.0.1 and Easy Columns 2.1.x tags with their original markup and CSS, so a site can drop either plugin before its content changes. Steps aside while the original plugin is active. Turn it off with `E29_COLUMNS_LEGACY`.
- `wp e29-columns scan` and `wp e29-columns convert` (`--dry-run`, `--diff`) to rewrite legacy tags in posts, post meta and widgets, with a revision per post.
- `wp e29-columns theme-check` lists theme and Customizer CSS that styles the old column classes. `convert` refuses to run when it finds any, unless you pass `--force`, because converted pages would lose those styles. `scan` and `convert --dry-run` warn about it too.
- Each old plugin's stylesheet loads only when the site's content uses its tags. The check runs on activation and on every `scan` and `convert`. A tag added later still gets its CSS.
- Self-updates from this repository's GitHub releases, with `stable`, `beta` and `branch:<slug>` channels (`E29_COLUMNS_UPDATE_CHANNEL`). An optional `E29_COLUMNS_GITHUB_TOKEN` raises GitHub's API rate limit.

### Security

- Easy Columns tags escape `id`, `class` and `style`. The original plugin printed them raw, so editors could inject script.
- Easy Columns `style` runs through WordPress's CSS filter (`safecss_filter_attr`), like `[e29_col style]`.
- `padding` on Column Shortcodes and `[e29_col]` accepts only one to four lengths. Column Shortcodes 1.0.1 let `padding="0;position:fixed"` add any CSS.
