=== JuiceLinks – Automatic Internal Links for SEO ===
Contributors: codethem
Tags: internal links, seo, auto links, interlinking, keywords
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 3.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically turn keywords into internal links to your posts, pages, categories and tags. Custom keyword lists, link limits, nofollow and more.

== Description ==

**JuiceLinks** spreads link juice across your whole site, with no manual work. It finds keywords and phrases in your posts, pages and comments and links them to the matching posts, pages, categories and tags on your site. Search engines discover more of your content, and readers stay longer.

Links are added when content is displayed. Your saved content is never modified, so you can switch JuiceLinks off at any time and leave nothing behind.

= Features =

* Automatic links to posts, pages, categories and tags, matched by title or name.
* Custom keyword lists that link any word or phrase to any URL, including affiliate links.
* Keyword groups: link only the first keyword of a group found in a post.
* Limits per post, per keyword and per target URL. Only the first occurrence is linked by default.
* Never links inside headings, existing links, code blocks, scripts or shortcodes.
* Ignore lists for keywords and for specific posts or pages.
* Optional `rel="nofollow"` and open-in-new-window (with `noopener`) for external links.
* Case-sensitive or case-insensitive matching, with full Unicode support.
* Fast: link targets are cached and refreshed automatically when content changes.
* Translation ready, multisite compatible, and built for PHP 8.1+.

JuiceLinks is developed and maintained by [CodeThem](https://codethem.com/).

== Installation ==

1. Upload the `juicelinks` folder to `/wp-content/plugins/`, or install it from **Plugins → Add New**.
2. Activate **JuiceLinks** from the **Plugins** screen.
3. Go to **Settings → JuiceLinks** to configure it.

= Upgrading from SEO Internal Links =

JuiceLinks is the modernized successor of the "SEO Internal Links" plugin.

1. Deactivate and delete **SEO Internal Links**. It does not run on PHP 8.
2. Install and activate JuiceLinks. Your existing settings are imported automatically.

== Frequently Asked Questions ==

= Does JuiceLinks change my posts in the database? =

No. Links are added on the fly when content is displayed.

= Why is a keyword not linked? =

Check the limits: by default only 3 links are added per post, and each keyword is linked once. Keywords inside headings, existing links, code and shortcodes are skipped on purpose, and so are words on the ignore list. Titles and names shorter than 4 characters are not used.

= Can I link to other websites? =

Yes. Use **Custom keywords** with any URL, for example `hosting, web hosting, https://example.com/`.

= Does it work with caching plugins? =

Yes. Page caches store the linked output like any other content.

== Changelog ==

= 3.0.0 =
* Rebranded as JuiceLinks by CodeThem.
* Requires PHP 8.1+ and WordPress 6.5+. Tested up to WordPress 7.1.
* Rewritten with namespaced classes, strict types and the Settings API.
* Fixed: fatal errors on PHP 8 (removed string offset syntax and the PHP 4 constructor).
* Security: all settings are sanitized on save and escaped on output. The settings screen now uses the `manage_options` capability and core nonces.
* Fixed: the link cache was never cleared. It is now stored in transients and refreshed when posts or terms change.
* Fixed: external-link detection now works on HTTPS sites, and existing `rel`/`target` attributes are preserved.
* Fixed: excluding headings no longer strips backslashes from content.
* Improved: never links inside code, `pre`, script, style or shortcode tags, and supports Unicode word boundaries.
* Improved: only posts and pages are processed or used as targets. Menu items and other post types are no longer included.
* Improved: "Open in new window" also adds `rel="noopener"`. The redundant `title` attribute was removed from generated links.
* Settings from SEO Internal Links are imported automatically.

= 2.3.1 =
* SEO Internal Links: compatible with WordPress 4.4.2.

= 2.3 =
* SEO Internal Links: compatible with WordPress 3.8.

= 2.2 =
* SEO Internal Links: compatible with WordPress 3.6.

= 2.1 =
* SEO Internal Links: compatible with WordPress 3.5.1.

= 2.0 =
* SEO Internal Links: custom keyword lists, nofollow and new-window options.

== Upgrade Notice ==

= 3.0.0 =
Major rewrite for PHP 8.1+ and WordPress 6.5+, with security and caching fixes. Settings from SEO Internal Links are imported automatically.

== Credits ==

* JuiceLinks © 2026 [CodeThem](https://codethem.com/).
* Originally released as "SEO Internal Links" © 2011 Pankaj Jha.
* Based on "SEO Smart Links" by [freediver](https://profiles.wordpress.org/freediver/).
