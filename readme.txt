=== Annual Archive ===
Contributors: twinpictures, baden03
Donate link: https://pluginoven.com/panares-fund/
Tags: archive, archives, decade, decade archives, yearly, monthly, annual, annually, archive by month, archive by year, yearly archive, archives by decade, twinpictures, plugin-oven, pluginoven
Requires at least: 5.0
Tested up to: 7.1
Stable tag: 1.7.0
Requires PHP: 7.4

Display daily, weekly, monthly, yearly, decade, postbypost and alpha archives with a simple shortcode or sidebar widget.

== Description ==
Annual Archive plugin improves on the default WordPress archive shortcode and sidebar widget. Archives can be listed daily, weekly, monthly or annually. Lists can be grouped by decade and filtered by post type. Archive lists can be placed nearly anywhere using the included shortcode or the easy to use sidebar widget. A <a href='https://pluginoven.com/plugins/annual-archive/documentation/'>complete listing of shortcode options and attribute demos</a> are available, as well as <a href='https://wordpress.org/tags/anual-archive'>free community support</a>. Translate Annual Archive into any language using the WordPress community translation tool at: https://translate.wordpress.org/projects/wp-plugins/anual-archive

== Installation ==
1. Old-school: upload the annual-archive folder to the `/wp-content/plugins/` directory via FTP.  Hipster: Ironically add annual-archive via the WordPress Plugins menu.
1. Activate the Plugin
1. Test that the this plugin meets your demanding needs.
1. Rate the plugin and verify if it works at wordpress.org.
1. Leave a comment regarding bugs, feature request, cocktail recipes at https://wordpress.org/tags/anual-archive

== Frequently Asked Questions ==
= What are the shortcode options? =
A <a href='https://pluginoven.com/plugins/annual-archive/documentation/'>complete list of shortcode options</a> has been provided.

= Where might one leave feedback, bug-reports and request features? =
The <a href='https://wordpress.org/support/plugin/anual-archive'>Annual Archive Forum</a> at WordPress.org is one popular choice.

= How can I translate this plugin in to my mother tongue? =
By using our open community translation tool: https://translate.wordpress.org/projects/wp-plugins/anual-archive

= I am a Social Netwookiee, do you have a Facebook page? =
Yes, yes... <a href='https://www.facebook.com/twinpictures'>Twinpictures is on Facebook</a>.

= Does Twinpictures do the Twitter? =
Ah yes! <a href='https://twitter.com/#!/twinpictures/'>@twinpictures</a> does the tweeting around here.

= You know annual is not spelled 'anual' in English, right? =
We do, yes. It was a typo when the plugin was registered. But thank you for noticing.

= Why don't blind people skydive? =
Scares the crap out of the guide dogs.

== Screenshots ==
1. The widget options.  Pretty much self-explainatory.
1. Sidebar Widget - Daily Archives
1. Sidebar Widget - Weekly Archives
1. Sidebar Widget - Monthly Archives
1. Sidebar Widget - Yearly Archives
1. Sidebar Widget - Post-By-Post Archives
1. Sidebar Widget - Alpha Archives

== Changelog ==

= 1.7.0 =
* fixed fatal error caused by duplicate method declarations
* PHP 8.4 and WordPress 7.1 compatibility review
* hardened SQL, output escaping and option sanitization
* widget dropdown now respects the selected post type
* CPT archive links fall back safely when a post type has no archive
* decade title filter no longer escapes unrelated archive titles

= 1.6.0 =
* option to use get_post_type_archive_link for custom post types
* fully tested with WordPress 6.1
* escaped shortcode attributes

= 1.5.5 =
* addressed issue from https://wordpress.org/support/topic/updated-a-bit/
* fully tested with WordPress 5.8.1 and 5.9 alphas
* updated links to new documentation
* escaped plugin option page fields

= 1.5.4 =
* showcount renamed to show_post_count
* added missing select_text field from widget
* added notice about new features in pro version

= 1.5.3 =
* changed the default archive type from monthly to yearly
* cleaned up plugin options page
* widget title can now be left blank
* changed when the plugin text domain is loaded for better integration with translation plugins

= 1.5.2 =
* addressed issue with some themes throwing Call to a member function get() on a non-object error

= 1.5.1 =
* wp_get_archives_advanced function now reference itself to check for cached results
* moved all filters inside class
* fixed issue with alpha order not saving in widget
* jquery order swap now bonded to element so it works after saving widget

= 1.5.0 =
* added new wp_get_archives_advanced function
* adds the ability to order alpha and postbypost Archives
* adds archive by decade
* tested with WordPress 4.9.3

= 1.4.10 =
* tested with WordPress 4.8

= 1.4.9 =
* tested with WordPress 4.7.3
* updated links to https

= 1.4.8 =
* added post_type filter
* tested with WordPress 4.7

= 1.4.7 =
* added backup shortcode ‘arcpromat’ incase of shortcode conflict with ‘archives’
* fully tested with WordPress 4.5
* fully supports WordPress Language Packs, no longer ships with all languages

= 1.4.6 =
* corrected spelling errors
* fully tested with WordPress 4.4
* notice: price increase for 2016 for archive-pro-magic

= 1.4.5 =
* updated widget constructor to php5
* updated language text domain to work with new WordPress language system

= 1.4.4 =
* fixed order attribute when using the dropdown select element

= 1.4.3 =
* updated for WordPress 4.1

= 1.4.2 =
* added WP4.0 Icons

= 1.4.1 =
* added option to change sort order
* added select text to change default initial text of drop-down option

= 1.4 =
* Completely rebuilt the plugin using classes
* Added options page
* Added info about Archive-Pro-Matic that adds category and post-type archives
* updated .pot language translation file
* updated french translation

= 1.3 =
* Added All wp_get_archive Formats
* Added Before and After Text Inputs

= 1.2 =
* Added translation files
* Added EN and DE translations

= 1.1.1 =
* Updated Screenshots
* Moved plugin to it's new home on the Plugin Oven

= 1.1 =
* Added additional types and the shortcode.

= 1.0 =
* The plugin came to be.

== Upgrade Notice ==
* option to use get_post_type_archive_link for custom post types
* fully tested with WordPress 6.1
* escaped shortcode attributes
