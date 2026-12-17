=== XML Feed for Skroutz & BestPrice for WooCommerce ===
Contributors: dichagr, theogk
Tags: skroutz, bestprice, xml, feed, marketplace
Version: 1.3.0
Stable tag: 1.3.0
Requires at least: 6.0
Tested up to: 7.2
WC requires at least: 6.5.0
WC tested up to: 11.3.2
Requires PHP: 7.4
License: GPL-2.0+
License URI: http://www.gnu.org/licenses/gpl-2.0.txt

This plugin helps you create an XML feed for Skroutz and BestPrice marketplaces.

== Description ==

XML Feed for Skroutz & BestPrice for WooCommerce is the ultimate tool for WooCommerce store owners looking to maximize their exposure on Greece's leading product marketplaces, Skroutz.gr and BestPrice.gr.

This plugin generates a fully compliant XML product feed, ensuring your store’s products are displayed accurately on these marketplaces.

With automatic updates for product additions, deletions, and modifications, this plugin removes the hassle of manually managing feeds, saving you time and effort.

The plugin provides many settings in the admin panel to create the product feed tailored to your needs. In addition, it provides developer-friendly ways to furtherly customize the feed to match specific advanced requirements.

This plugin will help you to easily pass the strict and challenging Skroutz XML validation process.

= Key Features =

- Fully compliant with Skroutz and BestPrice specifications.
- Full support for product variations with the new format required for Skroutz marketplace. Variations are grouped by size attributes. "Non-size" variations like color etc. appear in the feed as separate products, as per Skroutz requirements.
- Exclude or include products in the feed based on category, and/or tag from the plugin settings. If you need more control, there is a developer-friendly way to include/exclude products programmatically.
- Hide out of stock products from the feed, or products on backorder.
- NEW: Private feed URL. The feed file name gets a random part, so nobody can guess its URL and copy your products and prices. It is on from the start on new installs; existing shops switch to it with one checkbox, and the old URL keeps working until you remove it. A "Copy URL" button copies the URL to give to Skroutz and BestPrice.
- NEW: Skroutz Specifications. Choose up to 10 product attributes (e.g. Material) to send to Skroutz as specifications, with their names and values. Where an attribute creates variations, each feed entry gets the values of its own variations.
- NEW: Outlet and Expiration Date. Mark products as outlet from a product tag, a custom field or a new field on the product and variation page. Send an expiration date (food, cosmetics, supplements) from a custom field or a new date field on the product page.
- NEW: Season, Size Fit, Author and Country of Origin, from a product attribute or a custom field. Country of Origin can also be a fixed text, for all products or only for those without their own value.
- NEW: AI assistant support (WordPress Abilities API, over MCP). Off until you allow it. An AI assistant can explain why a product is or is not in the feed, show its XML entry without generating the feed, list the products that lack an EAN, image, category or price, check values against the Skroutz rules, and report the duration and memory of the last generations. With your permission, and after your yes to each change, it can also change the plugin settings and mark products as outlet or set their expiration date.
- Set a global price increase that will modify all product prices in the XML feed.
- Set a custom "Skroutz price" per product or variation that will be used instead of the regular price in the XML feed.
- Choose between long and short descriptions for product display. If one description is empty, the other is used as fallback.
- Use the new native WooCommerce v9.2+ field for EAN/Barcode, or let this plugin create a new custom field for you.
- Select multiple attributes for manufacturer, color, and size fields.
- Select a Manufacturer from a product attribute, or native "WooCommerce Brands", or even 3rd-party plugins like "Perfect Brands for WooCommerce" (by quadlayers). If no manufacturer info exists on a product, a default value "OEM" will be used to comply with Skroutz requirements.
- Skroutz availability management at global level, and at the product/variation level.
- Select the attributes to include in the product name from the plugin settings.
- Add a fixed shipping rate.
- Developer-friendly ways to customize **ALL** feed data fields, like ID, product title, SKU, availability, images, description, category, price, quantity, weight etc.
- Schedule automatic XML generation using WP Cron or server cron jobs from Plesk/cPanel/SiteGround/GoDaddy or whatever platform you use.
- Email notification in case XML generation fails.
- ZIP format available for huge product feeds.
- WP CLI support for generating the XML file.

= Really Fast & Lightweight =
- Optimized for speed, as it generates the XML way **faster** than any other "Skroutz feed" plugin, and also using far **less memory**, minimizing the stress on the server during the XML creation process.
- Optimized to run on servers with low resources. The minimum PHP memory officially required is 256MB, but it can run with even lower memory for small-sized eshops. The recommended memory for optimal performance is 512MB-1024MB+.

= Documentation =
[Video Setup Guide](https://youtu.be/Ssr_-QH-7zc)
[Documentation for Users/Shop managers](https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58675)
[Documentation for Developers](https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58695)

= Minimum Requirements =

* WooCommerce 6.5.0 or later
* WordPress 6.0 or later
* Minimum server PHP memory limit: 256MB (Recommended: 512MB)

== Screenshots ==

1. Plugin settings.

== Frequently Asked Questions ==

 = The automatic XML generation is not working. What am I doing wrong? =
 If you've enabled WP_Cron functionality from the plugin settings, please note that this method can be unreliable for automatic XML generation, especially for larger eshops. The way WordPress works, WP_Cron depends on website traffic to trigger scheduled tasks and may not run consistently on busy or low-traffic sites. It is generally recommended only for stores with a small number of products.
 If your store has thousands of products, we highly recommend setting up a real server cron job via your hosting control panel (such as Plesk, cPanel, or similar platforms). Server cron jobs provide reliable and timely execution regardless of site traffic and are much better suited for handling large XML feed generation tasks.
 Please refer to the [Documentation for Developers](https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58695) for details on configuring a server cron job.

 = I found a bug or something doesn't work. How can I get support? =
You can post your problem in the [official support forum](https://wordpress.org/support/plugin/xml-feed-for-skroutz-for-woocommerce/), describing your problem with as much details as possible. Please include some error logs, or screenshots of the problem to make the process faster.
Please wait patiently until you receive our free support for this free plugin. We try to reply as soon as possible, but it can take some days in some occasions.

 = If it's so good, why it's free? =
We use this plugin for years in our customers eshops with great results and 100% success rate in XML validation and approval from Skroutz and BestPrice.
We just want to give something for free to the greek ecommerce community. If you insist on giving us money, you can buy some of our [premium plugins & addons](https://www.dicha.gr/plugins/).

 = I use a similar plugin for generating the Skroutz/BestPrice XML, but I have problems. Can I switch easily to this plugin? =
Yes, you can switch to this plugin, but please follow carefully the [migration guide](https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58775) that corresponds to your previous plugin.
If there is no guide available, please contact us to help you with the switch.

 = Is the XML feed fully compliant with Skroutz.gr and BestPrice.gr specifications? =
Yes, the plugin adheres to all requirements and specifications of Skroutz.gr and BestPrice.gr, and it can help you to easily pass the strict and challenging Skroutz XML validation process.

 = Does the plugin support product variations? =
Yes, the plugin supports variations! Variations are grouped by size attributes. "Non-size" variations like color etc. appear in the feed as separate products, as per Skroutz requirements.

 = What is the private feed URL, and how do I switch to it? =
The feed is a public file. If its name is always `skroutz.xml`, anyone who guesses the URL can download your products and prices. The private feed URL adds a random part to the file name (e.g. `skroutz-1a2b3c4d5e6f7a8b.xml`), so only Skroutz, BestPrice and whoever you give the URL to can read it.
New installs use a private URL from the start: there is nothing to do. On existing shops the feed keeps its old URL after the update, until you switch:
1. Go to Digital Challenge > Skroutz/BestPrice XML, tick "Use a private feed URL" in the "Feed URL" section and press "Save Changes". This cannot be undone from the settings page.
2. In the "XML Feed Tools" section, press "Update XML feed" if the page says that the file at the new URL is created at the next generation. Then copy the new URL with the "Copy URL" button. This is the only place that shows it.
3. Change the feed URL in your Skroutz and BestPrice merchant accounts, and in every other marketplace or service that reads your feed. If a service reads the zip file, give it the same URL ending in `.xml.zip`.
4. Until you remove the old URL, every generation also writes the feed to the old URL, so no marketplace gets an error or an outdated file while you switch.
5. When all of them read the new URL, press "Remove the old URL". The old URL stops working at once, so the plugin asks you to confirm first.
If the private URL ever leaks, press "Change the private URL" to get a new one. The current URL stops working at once, so give the new one to every marketplace again.

 = Can I send Outlet and Expiration Date to Skroutz? =
Yes. In the "Optional product data" section of the settings, choose where each value comes from. Outlet can come from a product tag (handy for many products at once), a custom field, or a new "Skroutz outlet" field on each product and variation. Expiration Date can come from a custom field or a new date field on the product page; it is written as YYYY-MM-DD and applies to all variations of a product.

 = Can I send product attributes like Material as Skroutz Specifications? =
Yes. In "Optional product data" > "Specifications", choose up to 10 product attributes. Each one is written with the attribute name and the product's values. Attributes that already go to their own field (Manufacturer, Color, Size, Season etc.) are not repeated as specifications for the products where that field has a value.

 = Can I send Season, Size Fit, Author or Country of Origin? =
Yes, from a product attribute or a custom field of the product (for variable products, of the parent product). Country of Origin can also be a fixed text, e.g. "Greece", for all products or only for those without their own value. If you choose nothing, the feed stays as it was.

 = Can an AI assistant work with the plugin? Is it safe? =
Yes, if you allow it in Digital Challenge > AI assistant. It is off by default. With "Read only", an assistant connected to your site (over MCP, with the free MCP Adapter plugin and WordPress 6.9 or newer) can answer questions such as why a product is not in the feed, how it will look in the XML, or which products lack an EAN or image. It changes nothing. With "Read and change settings" (for 24 hours, or permanently if you confirm it), it can also change the plugin settings and mark products as outlet or set their expiration date, but only after it shows you the change and you say yes. Every settings change is kept in the plugin's change log. The assistant cannot generate the feed, change its own access level, or delete data.

 = Can I set a custom price in the XML feed that will be different from the price in my eshop? =
Yes, you have two options. You can set a global price increase (percentage) that will modify all product prices in the XML feed.
Or you can set a custom "Skroutz price" per product or variation that will be used instead of the regular price in the XML feed.

 = Can I exclude specific products or categories from the feed? =
Absolutely. You can exclude or include products based on their categories and tags using the plugin settings. If you need more control, there is a developer-friendly way to include/exclude products programmatically.
Please read the [documentation for developers](https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58695) to find out how.

 = Can I customize the product IDs in the XML feed? =
Yes, you can use custom product IDs and SKUs which is particularly helpful if you are migrating from another e-commerce CMS, or an old WooCommerce installation.
Please read the [documentation for developers](https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58695) to find out how.

 = How often is the XML feed updated? =
The plugin allows you to schedule automatic updates using the native WP Cron, or server cron jobs from Plesk/cPanel/SiteGround/GoDaddy or whatever platform you use. You can customize the update frequency to meet your needs.

 = Can I use WP CLI or a server script to generate the XML? =
Yes, you can use the WP CLI or a server script to generate the XML.
Please read the [documentation for developers](https://doc.clickup.com/2582906/p/h/2eubu-58615/d0b94a4b2c5331e/2eubu-58695) to find out how.

 = Is there a way to know if XML generation failed? =
Yes, you can enable the XML monitor and enter your email in the appropriate field in plugin settings and you will get notified if the XML has not updated for over 4 hours (also customizable).

 = What are the system requirements for using this plugin? =
The plugin requires WooCommerce 6.5.0 or later and WordPress 6.0 or later.
The recommended available PHP memory for optimal performance is 512MB-1024MB+.
It is optimized to run on servers with low resources and the minimum PHP memory officially required is 256MB, but it can run with even lower memory for small-sized eshops.

== Installation ==

= Installation via the WordPress interface =
1. Download the plugin from [Official WP Plugin Repository](https://wordpress.org/plugins/xml-feed-for-skroutz-for-woocommerce/).
2. Upload Plugin from your WP Dashboard ( Plugins>Add New>Upload Plugin ) the xml-feed-for-skroutz-for-woocommerce.zip file.
3. Activate the plugin through the 'Plugins' menu in WordPress Dashboard.
4. Setup the plugin settings navigating through the left main menu: Digital Challenge > Skroutz/BestPrice XML

== Changelog ==

= 1.3.0 =
*Release Date - 17 Dec 2026*
* Feature: The feed can include Skroutz Specifications: the product attributes chosen in the settings, each with its name and values.
* Feature: The feed can include Outlet and Expiration Date, from a custom field or a new field on the product page (Outlet also on each variation, and from a product tag).
* Feature: The feed can include Season, Size Fit, Author and Country of Origin, from a product attribute or a custom field; Country of Origin also from a fixed text.
* Feature: AI assistants, off until you allow them in Digital Challenge → AI assistant, can read the feed status, errors, settings and their change log; explain why a product or variation is or is not in the feed, with its price and availability, and show its XML entry without generating the feed; list the products that lack an EAN, image, category or price and the values that break a Skroutz rule; read the Skroutz XML rules, the duration, memory and product counts of the last 10 generations, and the names of the categories, tags and attributes. With your permission, and after your yes to each change, they can change the plugin's settings and mark products outlet or set their Expiration Date.
* Feature: A "Copy URL" button next to the feed URL to submit to Skroutz and BestPrice.
* Improvement: Basic logging writes all feed runs of a day into one WooCommerce log file; full logging keeps one file per run.
* Improvement: Password-protected products are no longer included in the feed.
* Security: The feed file name gets a random part so nobody can guess its URL: on new installs always, on existing shops after "Use a private feed URL" (the old URL keeps working until you remove it). The feed folder gets an index.php so servers do not list it.
* Performance: Building the feed uses less peak memory in the XML stage.
* Fix: "View XML" opens the latest feed, not a copy cached by the browser.
* Fix: Multiple minor fixes.
* Compatibility: Requires WordPress 6.0 and WooCommerce 6.5.0 or newer; checked with WordPress 7.2 and WooCommerce 11.3.2.

= 1.2.4 =
*Release Date - 22 Apr 2026*
* Compatibility: Add compatibility with the "Yith WooCommerce Brands Add-On" plugin for the manufacturer field.
* Compatibility: Checked with the latest WordPress (v7.0-RC2) and WooCommerce versions (v10.7).

= 1.2.3 =
*Release Date - 1 Feb 2026*
* Improvement: Protection against illegal characters that may break an XML file.
* Compatibility: Checked with the latest WordPress and WooCommerce versions.

= 1.2.2 =
*Release Date - 11 Nov 2025*
* Improvement: Improve the calculation of MPN in edge cases of non-size variations.
* Improvement: Improve the calculation of quantity in edge cases of variations with enabled parent-level stock management.
* Improvement: Always create a zipped XML file. Previously, code customization was needed to enable the functionality.

= 1.2.1 =
*Release Date - 10 Oct 2025*
* Fix: Fix a filter not firing when attribute inputs are empty in plugin settings.

= 1.2.0 =
*Release Date - 1 Oct 2025*
* Feature: New settings field to set a global price increase to all products.
* Feature: New product field to set a custom product "Skroutz Price" just for your feeds.
* Improvement: Better handling of huge XML files.
* Compatibility: Checked with the latest WordPress and WooCommerce versions.

= 1.1.2 =
*Release Date - 23 May 2025*
* Feature: Add option to add "One Size" to Skroutz <size> field, if product has no size information.
* Compatibility: Add compatibility with Perfect Brands for WooCommerce plugin for the manufacturer field.
* Improvement: Improve settings labels and instructions.
* Improvement: Improve the calculation of ean/barcode field.

= 1.1.1 =
*Release Date - 15 Apr 2025*
* Improvement: Filter only main query in admin product list.
* Compatibility: Add compatibility with all multilingual plugins for xml availability product field.
* Compatibility: Add compatibility with WPML to use greek translations (if exist) in Skroutz XML text fields.

= 1.1.0 =
*Release Date - 31 Mar 2025*
* Feature: Send an email alert in case of an error in XML generation.
* Feature: Add ability to remove size variations for specific categories that Skroutz does not support them.
* Improvement: Make XML generation cron more stable and reschedule in case of permanent failure.
* Improvement: Better calculation of mpn for variable products with size.
* Compatibility: Checked with the latest WordPress and WooCommerce versions.

= 1.0.4 =
*Release Date - 25 Feb 2025*
* Compatibility: Checked with the latest WordPress and WooCommerce versions.
* Fix: Fix a bug in quick edit field with missing selected option.

= 1.0.3 =
*Release Date - 07 Feb 2025*
* Feature: Add support for native WooCommerce Brands (added recently in WooCommerce core v9.6.0).
* Feature: Add missing support for native Woo EAN/Barcode field.
* Improvement: Easier XML generation via cron. More details on the Doc for developers.
* Improvement: Better instructions for the checkbox that enables the extra EAN/Barcode field.
* Fix: Fix availability column width in admin product list, caused by a deprecated class name.
* Compatibility: Checked with the latest WordPress and WooCommerce versions.

= 1.0.1 =
*Release Date - 26 Dec 2024*
* Feature: Support for XML generation via WP-CLI.

= 1.0.0 =
*Release Date - 20 Dec 2024*
* Initial public release.