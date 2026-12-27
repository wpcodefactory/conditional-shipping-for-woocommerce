=== Conditional Shipping for WooCommerce: Restrict Shipping Options by Anything ===
Contributors: wpcodefactory, anbinder, karzin, omardabbas
Tags: woocommerce, shipping, woocommerce shipping, conditional shipping, shipping method
Requires at least: 4.4
Tested up to: 7.2
Stable tag: 2.3.2
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Set conditions for WooCommerce shipping methods to show up.

== Description ==

**WPFactory Conditional Shipping for WooCommerce** plugin lets you set conditions for WooCommerce shipping methods to show up.

### &#9989; Shipping Method Conditions ###

You can set these conditions for shipping methods:

* Minimum or Maximum **Order Amount**
* Require or Exclude **Cities**
* Require or Exclude **User Roles**
* Require or Exclude **User IDs**
* Require or Exclude **User Membership Plans**
* Require or Exclude **Payment Gateways**
* Require or Exclude **Products**
* Require or Exclude **Product Categories**
* Require or Exclude **Product Tags**
* Require or Exclude **Product Shipping Classes**
* Require or Exclude **Date/Time**
* Minimum or Maximum **Cart Weight**
* Minimum or Maximum **Cart Quantity**
* Require or Exclude **Countries**, **States** and **Postcodes**
* Require or Exclude **Coupons**

### &#128666; More Options ###

* **Free shipping:** hide other shipping methods when free shipping is available. You can keep local pickup and any other methods you choose.
* **Message:** write your own message for customers who have no shipping method available.
* **Checkout check:** the conditions are checked again when the order is placed, on the classic checkout and on the Checkout block.

### &#127942; Premium Version ###

[WPFactory Conditional Shipping for WooCommerce Pro](https://wpfactory.com/item/conditional-shipping-for-woocommerce/) allows you to set conditions on **per shipping instance** basis. For example, if you want to set different conditions for different "Flat rate" method instances in different or same shipping zones.

With the Pro version you can also:

* **Change shipping prices** by rules: increase, decrease or set the price when your conditions match.
* **Change shipping method titles** by rules.
* Set conditions for the **package volume** and the **longest side** of a product.
* Set conditions for products **in stock** or **on backorder**.
* Set conditions for **new and returning customers**, number of paid orders and **customer emails**.
* Use the **rule tester** to see on your own cart and checkout pages why each shipping method is shown or hidden.

### &#128472; Feedback ###

* We are open to your suggestions and feedback. Thank you for using or trying out one of our plugins!
* [Visit plugin site](https://wpfactory.com/item/conditional-shipping-for-woocommerce/).

### &#8505; More ###

* The plugin is **"High-Performance Order Storage (HPOS)"** compatible.
* The plugin is compatible with the **Cart and Checkout blocks**.

== Installation ==

1. Upload the entire plugin folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the "Plugins" menu in WordPress.
3. Start by visiting plugin settings at "WPFactory > Conditional Shipping".

== Changelog ==

= 2.3.2 - 28/12/2026 =
* Fix - Product Shipping Classes - "No shipping class" is now saved.
* Fix - Pro - Prices and Titles - "No shipping class" is now saved.
* Fix - Additional notices are now shown for all packages of the cart, not only for the last one.
* Fix - Admin - Settings page error in WordPress versions before 5.7.
* Dev - WPFactory Key Manager - Library updated (to v1.1.3).

= 2.3.1 - 24/12/2026 =
* Dev - Admin - Settings page: Sections are grouped into two rows of tabs. The settings are the same.

= 2.3.0 - 24/12/2026 =
* Feature - "Cart Weight", "Cart Quantity", "Countries", "States", "Postcodes" and "Coupons" sections added.
* Feature - "Free Shipping" section added: hide other shipping methods when free shipping is available.
* Feature - General - "No shipping methods message" option added.
* Feature - Pro - "Prices and Titles" section added: change shipping prices and titles by rules.
* Feature - Pro - "Package Size", "Stock", "Customer Orders" and "Customer Emails" sections added.
* Feature - Pro - "Rule tester" option added.
* Fix - Block checkout - Conditions are now checked when the order is placed.
* Fix - Block checkout - "Additional notices" are now shown on the Cart and Checkout blocks.
* Fix - Cities - Billing city is used when "Ship to a different address?" is not ticked.
* Fix - Cities - City lists saved in WordPress 7.2 now work on Windows servers.
* Fix - Shipping methods in open carts are updated after the plugin settings are saved, when a date/time range starts or ends, and when the payment method is changed.
* Fix - Payment Gateways - Shipping rates of all customers are no longer recalculated on every page load.
* Fix - "Use shipping instances" option is no longer reset when settings are saved in the free version.
* Fix - Date/Time - Weekend example corrected.
* Dev - General - "Require all: one match per product", "Check all user roles" and "City names with accents" options added (all disabled by default).
* Dev - Admin - Warnings added for values that cannot work.
* Dev - Users - Customer search is used in stores with more than 500 users.
* Dev - Pro - Shipping instances - Pickup locations of the block checkout added.
* Dev - Admin - Settings page restyled: header with tabs, cards and switches. The settings are the same.
* Dev - Cart and Checkout blocks compatibility declared.
* Dev - WPFactory Cross-Selling - Library updated (to v1.2.4).
* Dev - WPFactory Key Manager - Library updated (to v1.1.2).
* Tested up to: 7.2.

= 2.2.1 - 23/11/2026 =
* WC tested up to: 11.3.
* Dev - WPFactory Admin Menu - Library updated (to v1.1.4).
* Dev - WPFactory Cross-Selling - Library updated (to v1.1.7).

= 2.2.0 - 01/10/2026 =
* Dev - Code refactoring.
* Dev - Coding standards improved.
* Dev - WPFactory Admin Menu - Library updated (to v1.1.2).
* Dev - WPFactory Cross-Selling - Library updated (to v1.1.6).
* Dev - WPFactory Key Manager - Library updated (to v1.1.1).
* WC tested up to: 11.1.
* Tested up to: 7.1.

= 2.1.3 - 24/05/2026 =
* WC tested up to: 10.7.
* Tested up to: 7.0.

= 2.1.2 - 15/10/2025 =
* Fix - Possible `count()` PHP error fixed (in the `Alg_WC_Conditional_Shipping_Settings_General` class).
* Dev - WPFactory Recommendations - Library updated (to v1.0.6).
* WC tested up to: 10.2.

= 2.1.1 - 09/09/2025 =
* WC tested up to: 10.1.

= 2.1.0 - 30/06/2025 =
* Fix - Translation loading fixed.
* Dev - Security - Output escaped.
* Dev - Security - Input sanitized.
* Dev - WPFactory Admin Menu - Library updated.
* Dev - WPFactory Admin Menu - Moved to the `init` hook.
* Dev - WPFactory Admin Menu - Icon added.
* Dev - WPFactory Recommendations - Moved to the `init` hook.
* Dev - WPFactory Key Manager - Library updated.
* Dev - WPFactory Key Manager - Moved to the `init` hook.
* Dev - Code refactoring.
* Dev - Coding standards improved.
* WC tested up to: 9.9.
* Tested up to: 6.8.

= 2.0.0 - 06/11/2024 =
* Dev - Plugin settings moved to the "WPFactory" menu.
* Dev - "Recommendations" added.
* Dev - "Key Manager" added.
* Dev - Code refactoring.
* Plugin name updated.

= 1.9.2 - 18/09/2024 =
* Fix - Possible "Call to a member function is_type() on bool ..." PHP error fixed.
* WC tested up to: 9.3.

= 1.9.1 - 31/07/2024 =
* WC tested up to: 9.1.
* Tested up to: 6.6.

= 1.9.0 - 24/05/2024 =
* Dev - "Additional notice" options added (to all conditions).
* Dev - Products - Admin - Product dropdowns use AJAX now.
* Dev - Date/Time - Admin - Section description updated.
* Dev - General - Admin settings rearranged.
* Dev - Code refactoring.
* WC tested up to: 8.9.
* Tested up to: 6.5.
* `woocommerce` added to the "Requires Plugins" (plugin header).

= 1.8.0 - 15/03/2024 =
* Fix - Cart instead of package - Bug fixed (multiple packages).
* Dev - PHP 8.2 compatibility - "Creation of dynamic property is deprecated" notice fixed.
* WC tested up to: 8.6.
* Readme.txt - Tags updated.

= 1.7.4 - 20/11/2023 =
* Dev – "High-Performance Order Storage (HPOS)" compatibility.
* WC tested up to: 8.3.
* Tested up to: 6.4.

= 1.7.3 - 24/09/2023 =
* WC tested up to: 8.1.
* Tested up to: 6.3.
* Plugin icon, banner updated.

= 1.7.2 - 18/06/2023 =
* WC tested up to: 7.8.

= 1.7.1 - 25/05/2023 =
* Dev - Developers - `alg_wc_cond_shipping_logical_operator` filter added.

= 1.7.0 - 19/05/2023 =
* Dev - General - "Logical operator" option added (defaults to "AND").
* Dev - Code refactoring.
* Tested up to: 6.2.
* WC tested up to: 7.7.

= 1.6.2 - 14/11/2022 =
* Tested up to: 6.1.
* WC tested up to: 7.1.
* Readme.txt updated.
* Deploy script added.

= 1.6.1 - 13/04/2022 =
* Dev - Date/Time - Admin settings notes updated.
* Tested up to: 5.9.
* WC tested up to: 6.4.

= 1.6.0 - 29/12/2021 =
* Fix - Cities - Algorithm for retrieving the current customer city fixed.
* Dev - Cities - Trying to get the current customer city from the session as well now.
* Dev - Cities - Added to the debug.
* Dev - JS - `update_checkout` trigger - "Cities" module added.
* Dev - JS - `update_checkout` trigger - Improved (`input` event added; waiting for `document.ready` now).
* WC tested up to: 6.0.

= 1.5.0 - 08/09/2021 =
* Dev - Admin settings rearranged: sections merged, e.g., "Minimum Order Amount" and "Maximum Order Amount" to "Order Amount", etc.
* Dev - Admin settings descriptions updated.
* Dev - Plugin is initialized on the `plugins_loaded` action now.
* Dev - Code refactoring.
* Tested up to: 5.8.
* WC tested up to: 5.6.

= 1.4.0 - 04/01/2021 =
* Fix - Settings - Pro plugin message fixed.
* Dev - "Require/Exclude Date/Time" sections added.
* Dev - General - "Checkout notice" option added. Re-checking shipping methods on "after checkout validation" now.
* Dev - General - "Debug" option added.
* Dev - Localization - `load_plugin_textdomain` moved to the `init` hook.
* WC tested up to: 4.8.
* Tested up to: 5.6.

= 1.3.0 - 28/08/2020 =
* Dev - General - "Use shipping instances" defaults to `no` now.
* Dev - JS files minified.
* Dev - All input sanitized now.
* Dev - Code refactoring.
* Dev - Free plugin version created.
* Dev - Admin settings descriptions updated.
* Plugin renamed.
* WC tested up to: 4.4.
* Tested up to: 5.5.

= 1.2.0 - 06/02/2020 =
* Dev - "Require/Exclude Payment Gateways" sections added.
* Dev - Admin settings descriptions updated.
* Dev - Code refactoring.
* WC tested up to: 3.9.

= 1.1.0 - 13/11/2019 =
* Fix - Minimum/Maximum Order Amount - Comparing float values properly now (with epsilon).
* Fix - Minimum/Maximum Order Amount - Decimal values are now allowed in settings.
* Dev - Admin settings restyled.
* Dev - Code refactoring.
* Plugin URI updated.
* Tested up to: 5.3.
* WC tested up to: 3.8.

= 1.0.0 - 06/06/2018 =
* Initial Release.

== Upgrade Notice ==

= 1.0.0 =
This is the first release of the plugin.
