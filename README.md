# JuiceLinks – Automatic Internal Links for WordPress

**Free forever. No Pro version, no premium add-ons, no upsells, no ads, no tracking.**

JuiceLinks turns keywords in your content into internal links to your posts, pages,
categories and tags, and links custom keywords to any URL. Links are added when content
is displayed, so your saved content is never changed.

## Install

1. Download **`juicelinks.zip`** from the [latest release](https://github.com/CodeThemCom/juice-links/releases/latest).
   (Or use **Code → Download ZIP** on this page.)
2. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the zip and click **Install Now**.
3. Activate **JuiceLinks** and open **Settings → JuiceLinks**.

Requires WordPress 6.5+ and PHP 8.3+.

The release zip installs into `wp-content/plugins/juicelinks/`. Use it when you can, so later
updates replace the same folder. The "Download ZIP" button names the folder `juice-links-main/`.

## Features

- Automatic links to posts, pages, categories and tags, matched by title or name
- Custom keyword lists that link any word or phrase to any URL
- Keyword groups, plus limits per post, per keyword and per target URL
- Never links inside headings, existing links, code, scripts or shortcodes
- Ignore lists for keywords and for specific posts or pages
- Optional `nofollow` and open-in-new-window (with `noopener`) for external links
- Unicode-aware matching, optionally case-sensitive
- Cached link targets, refreshed automatically when content changes

See [`readme.txt`](readme.txt) for the full description, FAQ and changelog.

## Our promise

JuiceLinks is and will stay **100% free**. Every feature is in this repository, and none will
ever be locked behind a paid version. There is no license key, no "Go Pro" banner and no
phone-home.

## Development

```sh
composer install
composer lint     # php -l on every file
composer phpcs    # WordPress Coding Standards
composer test     # PHPUnit
```

Bug reports and pull requests are welcome in [Issues](https://github.com/CodeThemCom/juice-links/issues).

## License

GPL-2.0-or-later. Originally based on "SEO Internal Links" by Pankaj Jha and "SEO Smart Links"
by freediver. Maintained by [CodeThem](https://codethem.com/).
