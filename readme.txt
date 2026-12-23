=== DeveloperMap ===
Contributors: stevedesigncompl
Tags: image map, real estate, floor plan, interactive image, property
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn JPG images into interactive property plans with polygon areas, availability statuses and tooltips. No map APIs or subscriptions required.

== Description ==

DeveloperMap is an image plan editor for real estate developments, houses, apartments and plots. Upload a JPG, PNG or WebP image, draw polygon areas by clicking the corners, and add details for each area.

The source interface is English. WordPress installs available language packs from translate.wordpress.org. The plugin does not require geographic maps, SVG uploads, an API key or an external service.

Free features:

* Upload an image from the WordPress media library.
* Draw polygon areas and drag, add or remove their vertices.
* Add a title, identifier, description, price, floor area, garden area and garage details.
* Choose from four predefined availability statuses with built-in colors.
* Show property tooltips on hover and a details panel on touch devices.
* Display a status legend or hide it for an individual plan.
* Insert published plans using [developermap_plan id="123"].
* Undo and redo changes while editing.
* Search the property list and change statuses from the table.

Free works without a time limit, account, subscription or license key. It is not a time-limited trial. Technical limits protect editing performance: 500 areas, 500 vertices per area, 15,000 vertices in total and 2 MB of editor data per plan.

= Separate Pro edition =

Stevedesign also offers DeveloperMap Pro as a separate plugin distributed outside WordPress.org. Pro adds PDF card links, custom status colors, appearance colors, typography, a custom link label and Custom CSS. The premium implementation is not included in this Free package.

Learn more at the [DeveloperMap product page](https://stevedesign.com.pl/developermap/).

DeveloperMap Pro 1.3.2 and later use the same saved plans and shortcodes. If both plugins are active, the standalone Pro edition takes precedence.

= Privacy and services =

The plugin does not track visitors, send telemetry or contact a third-party service. Images and plan data are stored in your WordPress installation. The publisher link in the settings page is an ordinary optional link; no request is sent until you visit it.

== Installation ==

1. Upload the developermap folder to wp-content/plugins, or upload the Free ZIP using Plugins > Add New > Upload Plugin.
2. Activate DeveloperMap.
3. Open DeveloperMap Free > Add New Plan.
4. Add a title and image, draw the areas and fill in the details.
5. Publish the plan and copy its shortcode into a page or Shortcode block.

== Frequently Asked Questions ==

= Do I need MapSVG, an SVG file or a map API? =

No. DeveloperMap is a standalone plugin and uses the image you upload.

= Which shortcode should I use? =

Use [developermap_plan id="123"] and replace 123 with your plan ID. Existing [plan_lokali id="123"] shortcodes continue to display the same plans.

= Can I customize colors, add a PDF link or enter Custom CSS in Free? =

Free provides predefined status colors and property details. Those additional customization and PDF features are provided by the separate Pro edition.

= Will deactivation or uninstall delete my plans? =

Your plans and media remain in WordPress. You can delete them from the dashboard.

= Who can edit plans? =

Administrators with the manage_options capability.

= Can I use this on the free WordPress.com hosting plan? =

The plugin is free software, but WordPress.com hosting has its own plan requirements for installing plugins. Consult the current WordPress.com plugin installation documentation. Self-hosted WordPress can install this plugin normally.

== Screenshots ==

1. A published property plan with availability colors and a tooltip for the selected home.
2. The WordPress plan editor with editable polygon vertices and property details.
3. The property plan on a phone, with details opened by tapping a home.

== Changelog ==

= 1.3.3 =
* Added unique prefixes for plan storage, scripts and the new shortcode.
* Updated existing plans in place with their original IDs and shortcode support.
* Uses WordPress.org language packs and limits save errors to the plan editor.

= 1.3.2 =
* Registered bundled translations for on-demand loading by WordPress.
* Validated and sanitized submitted plan data through a single JSON input filter.

= 1.3.1 =
* Updated the product link to point to the dedicated DeveloperMap page.

= 1.3.0 =
* English source strings and complete Polish translations for PHP and JavaScript.
* Poedit POT templates, PO/MO/JSON files and an offline translation compiler.
* Localized default statuses and PDF labels with custom user text preserved.

= 1.2.0 =
* First standalone Free edition.
* Image plan editor, polygon editing, property data, fixed statuses and responsive tooltips.
* Kept existing plan IDs and the plan_lokali shortcode compatible with DeveloperMap Pro.
* Preserved existing extension data when editing a Pro plan in Free.

== Upgrade Notice ==

= 1.3.3 =
Existing plans keep their IDs and shortcodes. To switch between Free and Pro, use DeveloperMap Pro 1.3.2 or later.

= 1.2.0 =
Standalone Free release. Pro functionality is distributed separately; saved plans and shortcode remain compatible.
