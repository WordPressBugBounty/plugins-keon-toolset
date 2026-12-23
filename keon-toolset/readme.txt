=== Bosa Starter Sites ===
Contributors: bosathemes
Tags: starter sites, demo import, one click demo import, starter templates, elementor
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.6.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Import 200+ ready-made starter sites for Bosa themes in one click: pages, content, menus, widgets, and settings.

== Description ==

Bosa Starter Sites (formerly Keon Toolset) lets you import a complete, ready-made website for your Bosa theme in one click, straight from your dashboard. Pick a starter site, import it, and replace the content with your own.

= What it does =

Bosa Starter Sites imports a **full site** at once: pages, posts, menus, widgets, and theme settings. You run the import from Appearance > Demo Import in your WordPress dashboard. It is meant for setting up a new site.

= Features =

* 200+ full starter sites, free and Pro, with a filter to browse each
* One-click import of pages, posts, menus, widgets, and theme settings
* Elementor layouts, where the starter site is built with Elementor
* WooCommerce sample products for store starter sites

= Need only part of a starter site? =

Bosa Starter Sites imports a complete website. If you only want one page or one section, use [BEW](https://wordpress.org/plugins/bosa-elementor-for-woocommerce/), a free companion plugin on WordPress.org.

BEW brings Bosa designs into the Elementor editor as individual pieces:

* **Kits:** a full design set, inserted one page at a time
* **Page templates:** a complete page, such as Home, About, or Shop
* **Section templates:** a single block, such as a hero, pricing table, or testimonials

That means you can add a new page to an existing site, or swap one section, without importing a whole demo. BEW includes 3,000+ templates (some are Pro), plus WooCommerce widgets and AI content generation. [Browse the BEW template library](https://bew.bosathemes.com/#templates).

**Which one should I use?**

* **Bosa Starter Sites:** you're starting a new site and want everything set up at once (Appearance > Demo Import).
* **BEW:** you already have a site and want to add or redesign a single page or section inside Elementor.

= Formerly Keon Toolset =

This plugin was previously named Keon Toolset. Existing installs keep working and update as usual.

= Images License =

Banner images included in this plugin use images from pxhere.com, licensed under CC0: https://pxhere.com/en/license

= Demo Content =

Images and other content in the starter sites are for preview only and are not licensed for use on your website. Replace them with your own before publishing.

== Installation ==

= From your WordPress dashboard =

1. Go to Plugins > Add New.
2. Search for "Bosa Starter Sites".
3. Install and activate the plugin.
4. Go to Appearance > Demo Import.

== Frequently Asked Questions ==

= Where can I find the starter sites? =

Go to Appearance > Demo Import after activating the plugin.

= Is this the same plugin as Keon Toolset? =

Yes. It was renamed to Bosa Starter Sites. Nothing changes for existing users.

= Is the plugin free? =

Yes, the plugin is completely free. Pro starter sites are marked in the list and are included with Bosa Pro.

== Changelog ==

= 2.6.4 =
* Fixed backslashes being removed from imported page content, which broke some block settings and Font Library fonts in starter sites.

= 2.6.3 =
* Simplified Bosa and Shoppable theme detection for base-theme installation and attachment ID replacement so new child themes work automatically without per-theme registration.

= 2.6.2 =
* Starter site lists and demo files now load from a static copy on Cloudflare Pages first, with GitLab as a fallback. Fixes starter sites failing to load on shared hosting because of GitLab rate limits.
* A failed or empty starter site list is no longer cached, and loading it no longer retries in a loop.
* Fixed the Gutener template library, which pointed at a GitLab project that no longer exists.
* Security hardening: locked Pro starter sites are matched however their file URL is written, the import check verifies the nonce and capability itself, the demo source host is allowlisted, and the base theme install checks the theme install and switch capabilities.
* The Elementor image repair now runs only during a starter site import, never on later Elementor saves.

= 2.6.1 =
* Clarified the images license: the CC0 license applies to banner images included in the plugin.
* Added a note that starter site demo content is for preview only and should be replaced before publishing.

= 2.6.0 =
* Renamed from Keon Toolset to Bosa Starter Sites. Existing sites keep working as before.
* New dashboard with Getting Started, System Status, Help, and Change Log tabs.
* The import popup now lists only the plugins that still need to be installed.
* Added a Bosa theme recommendation for sites not using a Bosa theme.

= 2.5.8 =
* Theme compatibility updated. 

= 2.5.7 =
* Theme compatibility updated.

= 2.5.6 =
* Theme compatibility updated.
* WordPress 7.1 compatibility update.

= 2.5.5 =
* Theme compatibility updated.

= 2.5.4 =
* Theme compatibility updated.

= 2.5.3 =
* Theme compatibility updated.

= 2.5.2 =
* Plugins pro admin notice removed.
* Style update.

= 2.5.1 =
* WordPress 7.0 compatibility update.
* Kirki compatibility notice removed.

= 2.5.0 =
* Theme compatibility updated.

= 2.4.9 =
* Kirki compatibility notice updated.

= 2.4.8 =
* Kirki compatibility notice added.

= 2.4.7 =
* Elementor image import issue fixed
* Style issue fixed

= 2.4.6 =
* Import style issue fixed

= 2.4.5 =
* Theme compatibility updated

= 2.4.4 =
* Theme compatibility updated

= 2.4.3 =
* Theme compatibility updated

= 2.4.2 =
* Theme compatibility updated

= 2.4.1 =
* Theme compatibility updated

= 2.4.0 =
* Theme compatibility updated
* Wordpress compatibility updated

= 2.3.9 =
* Theme compatibility updated

= 2.3.8 =
* Theme compatibility updated

= 2.3.7 =
* Theme compatibility updated

= 2.3.6 =
* Theme compatibility updated

= 2.3.5 =
* Theme compatibility updated

= 2.3.4 =
* Theme compatibility updated

= 2.3.3 =
* Theme compatibility updated

= 2.3.2 =
* Theme compatibility updated

= 2.3.1 =
* Theme compatibility updated

= 2.3.0 =
* Theme compatibility updated

= 2.2.9 =
* Theme compatibility updated

= 2.2.8 =
* Theme compatibility updated

= 2.2.7 =
* Theme compatibility updated

= 2.2.6 =
* Theme compatibility updated

= 2.2.5 =
* Theme compatibility updated

= 2.2.4 =
* Theme compatibility updated

= 2.2.3 =
* Theme compatibility updated

= 2.2.2 =
* Theme compatibility updated

= 2.2.1 =
* Theme compatibility updated

= 2.2.0 =
* Theme compatibility updated

= 2.1.9 =
* Demolist update.
* Escaping added.

= 2.1.8 =
* Theme compatibility updated.
* Elementskit Mega Menu compatibility added.

= 2.1.7 =
* Theme compatibility updated.

= 2.1.6 =
* Style updated.

= 2.1.5 =
* Theme compatibility updated

= 2.1.4 =
* Child theme compatibility updated.

= 2.1.3 =
* Theme compatibility updated.

= 2.1.2 =
* Theme compatibility updated.

= 2.1.1 =
* Theme compatibility updated.

= 2.1.0 =
* Theme compatibility updated.

= 2.0.9 =
* Demos list update.

= 2.0.8 =
* Theme compatibility updated.
* Plugin description updated.
* Demo importer style update.

= 2.0.7 =
* Child theme compatibility updated.

= 2.0.6 =
* Theme compatibility updated.

= 2.0.5 =
* Theme compatibility updated.

= 2.0.4 =
* Theme compatibility updated.

= 2.0.3 =
* Theme compatibility updated.

= 2.0.2 =
* Theme compatibility updated.

= 2.0.1 =
* Theme compatibility updated.

= 2.0.0 =
* Child theme compatibility updated.

= 1.9.9 =
* Theme compatibility updated.

= 1.9.8 =
* Theme compatibility updated.

= 1.9.7 =
* Theme compatibility updated.

= 1.9.6 =
* Theme compatibility updated.

= 1.9.5 =
* Theme compatibility updated.

= 1.9.4 =
* Theme compatibility updated.

= 1.9.3 =
* Theme compatibility updated.

= 1.9.2 =
* Theme compatibility updated.

= 1.9.1 =
* Theme compatibility updated.

= 1.9.0 =
* Theme compatibility updated.

= 1.8.9 =
* Theme compatibility updated.

= 1.8.8 =
* Theme compatibility updated.

= 1.8.7 =
* Demo importer update.

= 1.8.6 =
* Minor functional update.

= 1.8.5 =
* Child theme compatibility updated.

= 1.8.4 =
* Child theme compatibility updated.

= 1.8.3 =
* Child theme compatibility updated.

= 1.8.2 =
* Child theme compatibility updated.

= 1.8.1 =
* Child theme compatibility updated.

= 1.8.0 =
* Child theme compatibility updated.

= 1.7.9 =
* Child theme compatibility updated.

= 1.7.8 =
* Child theme compatibility updated.

= 1.7.7 =
* Child theme compatibility updated.

= 1.7.6 =
* Child theme compatibility updated.

= 1.7.5 =
* Child theme compatibility updated.

= 1.7.4 =
* Child theme compatibility updated.

= 1.7.3 =
* Child theme compatibility updated.

= 1.7.2 =
* Child theme compatibility updated.

= 1.7.1 =
* Child theme compatibility updated.

= 1.7.0 =
* Child theme compatibility updated.

= 1.6.9 =
* Child theme compatibility updated.

= 1.6.8 =
* Child theme compatibility updated.

= 1.6.7 =
* Child theme compatibility updated.

= 1.6.6 =
* Child theme compatibility updated.

= 1.6.5 =
* Child theme compatibility updated.

= 1.6.4 =
* Child theme compatibility updated.

= 1.6.3 =
* Child theme compatibility updated.

= 1.6.2 =
* Child theme compatibility updated.

= 1.6.1 =
* Child theme compatibility updated.

= 1.6.0 =
* Child theme compatibility updated.

= 1.5.9 =
* Child theme compatibility updated.

= 1.5.8 =
* Child theme compatibility updated.

= 1.5.7 =
* Child theme compatibility updated.

= 1.5.6 =
* Child theme compatibility updated.

= 1.5.5 =
* Child theme compatibility updated.

= 1.5.4 =
* Child theme compatibility updated.

= 1.5.3 =
* Child theme compatibility updated.

= 1.5.2 =
* Child theme compatibility updated.

= 1.5.1 =
* Child theme compatibility updated.

= 1.5.0 =
* Child theme compatibility updated.
* Style updated.

= 1.4.9 =
* Child theme compatibility updated.

= 1.4.8 =
* Child theme compatibility updated.

= 1.4.7 =
* Child theme compatibility updated.

= 1.4.6 =
* Child theme compatibility updated.

= 1.4.5 =
* Child theme compatibility updated.

= 1.4.4 =
* Child theme compatibility updated.

= 1.4.3 =
* Child theme compatibility updated.

= 1.4.2 =
* Child theme compatibility updated.

= 1.4.1 =
* Child theme compatibility updated.

= 1.4.0 =
* Demo files updated.

= 1.3.9 =
* Demo files updated.

= 1.3.8 =
* Style updated.

= 1.3.7 =
* Minor functional update.

= 1.3.6 =
* Style updated.

= 1.3.5 =
* Child theme compatibility updated.

= 1.3.4 =
* Child theme compatibility updated.

= 1.3.3 =
* Child theme compatibility updated.

= 1.3.2 =
* Child theme compatibility updated.

= 1.3.1 =
* Child theme compatibility updated.

= 1.3.0 =
* Child theme compatibility updated.

= 1.2.9 =
* Child theme compatibility updated.

= 1.2.8 =
* Child theme compatibility updated.

= 1.2.7 =
* Child theme compatibility updated.

= 1.2.6 =
* Child theme compatibility updated.

= 1.2.5 =
* Child theme compatibility updated.

= 1.2.4 =
* Child theme compatibility updated.

= 1.2.3 =
* Child theme compatibility updated.

= 1.2.2 =
* Child theme compatibility updated.

= 1.2.1 =
* Child theme compatibility updated.

= 1.2.0 =
* Child theme compatibility updated.

= 1.1.9 =
* Demo files updated.

= 1.1.8 =
* Child theme compatibility updated.

= 1.1.7 =
* Child theme compatibility updated.

= 1.1.6 =
* Child theme compatibility updated.

= 1.1.5 =
* Child theme compatibility updated.

= 1.1.4 =
* More Templates Added.

= 1.1.3 =
* Demo files updated.

= 1.1.2 =
* Demo files updated.

= 1.1.1 =
* More starter demo files added and demo files updated.

= 1.1.0 =
* More starter demo files added.

= 1.0.9 =
* More starter demo files added.

= 1.0.8 =
* More starter demo files added.

= 1.0.7 =
* More starter demo files added.

= 1.0.6 =
* More starter demo files added.

= 1.0.5 =
* More starter demo files added.

= 1.0.4 =
* More starter demo files added.

= 1.0.3 =
* More starter demo files added.

= 1.0.2 =
* More starter demo files added.

= 1.0.1 =
* Child theme compatibility updated.

= 1.0.0 =
* Initial Release.