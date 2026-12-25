=== Synantix Checkout Fields for WooCommerce ===
Contributors: synantixlabs
Tags: woocommerce, checkout, checkout fields, custom fields, hpos
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Visual studio to design and customize WooCommerce checkout fields, with live preview, a built-in guide and HPOS compatibility.

== Description ==

Synantix Checkout Fields for WooCommerce lets you reorder, rename, hide, require and add fields on the **classic** WooCommerce checkout from a visual studio inside your dashboard, without writing code.

**What you can do for free**

* Edit the native billing, shipping and order-notes fields: label, placeholder, default value, description, required, width and position.
* Add your own fields: short text, text area, number, email, phone, dropdown, radio buttons, checkbox and hidden field.
* Add headings, dividers and HTML info blocks to organize the form.
* See a live preview while you edit.
* Show the values of your custom fields in the order screen, in the customer emails and on the thank-you / order-details page.
* Export and import your configuration as a JSON file, restore WooCommerce defaults per section, and sync with fields added by other plugins.
* Compatible with High-Performance Order Storage (HPOS).

**Notes**

* Works with the classic (shortcode) checkout. The block-based Checkout is not supported yet; the plugin declares itself incompatible with it so WooCommerce can warn you.
* Pro-only field types appear in the studio as a preview and are disabled in this free version. An optional separate Pro add-on is available from the author's website; this plugin does not contain or download any paid code.
* The administration interface and the examples included in the guide are meant for store administrators with the `manage_woocommerce` capability.

= External services =

This plugin does not connect to any external service, does not track users, and does not load remote scripts, fonts or styles.

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Upload the plugin folder to `/wp-content/plugins/`, or install it from the Plugins screen, and activate it.
3. Go to **WooCommerce → Checkout Fields** to open the studio.
4. Edit your fields and click **Save**. Changes are published to the checkout immediately.

== Frequently Asked Questions ==

= Does it work with the block-based Checkout? =

No. It works with the classic checkout (the `[woocommerce_checkout]` shortcode). The studio shows a warning if your checkout page uses the Checkout block.

= Is it compatible with HPOS? =

Yes. Custom field values are stored through the WooCommerce order API (`WC_Order::update_meta_data`).

= Where are my custom field values stored? =

As order meta on each order, plus a snapshot used to display them on the order screen, in emails and on the thank-you page. Uninstalling the plugin keeps the order data. Your studio configuration is only deleted if you enable "Delete data on uninstall" in the preferences.

= Can a custom field overwrite WooCommerce data? =

No. Field keys that start with an underscore are rejected, and native WooCommerce fields are never saved as custom order meta.

= Is the interface translatable? =

Yes. All strings, including the studio screen, use the `synantix-checkout-fields` text domain.

== Screenshots ==

1. The studio with the field list and live preview.
2. Editing a field in the side drawer.
3. Ready-made templates and quick setups.

== Changelog ==

= 1.0.1 =
* Fix: custom required fields in the Shipping section no longer block checkout when the customer ships to the billing address or the cart has no shippable items.
* Fix: fields that need the Pro add-on can no longer block the checkout when it is not active.
* Fix: removed duplicate "required field" error messages.
* Fix: WooCommerce per-country address rules (e.g. postcode) are kept unless you changed them.
* Security: reject custom field keys that start with an underscore; sanitize stored conditions and fee data; validate dropdown/radio, number and email values on the server; ignore array input on single-value fields.
* Improvement: source strings are now in English and fully translatable, including the studio screen.
* Improvement: faster settings loading (WooCommerce default fields cached per request) and HPOS-aware orders link.
* Improvement: multisite-aware uninstall.
* Removed: legacy settings migration and development-only help text.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.1 =
Fixes cases where a custom required field could block the checkout, and improves sanitization and translations.
