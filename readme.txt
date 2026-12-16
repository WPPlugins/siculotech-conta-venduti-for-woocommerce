=== Siculotech Conta Venduti for WooCommerce ===
Contributors: siculotech
Tags: woocommerce, sales counter, sold count, product sales, wishlist
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later

Displays real WooCommerce product sales counts on single product pages, shop catalog grids, and Wishlist lists.

== Description ==

**Siculotech Conta Venduti for WooCommerce** automatically displays the real sales count (`total_sales`) recorded by WooCommerce for each product.

Main features:
* Automatic synchronization when orders move to processing or completed status.
* Clean display on single product pages (both simple and variable products).
* Compact display on WooCommerce shop and category archive grids.
* Native integration with Siculotech Wishlist shortcodes.
* Compatible with WooCommerce HPOS (High-Performance Order Storage).
* Lightweight inline SVG icon with zero external asset dependencies.

== Installation ==

1. Upload the `siculotech-conta-venduti-for-woocommerce` folder to the `/wp-content/plugins/` directory.
2. Make sure WooCommerce is installed and active.
3. Activate the plugin through the 'Plugins' menu in WordPress.

== Frequently Asked Questions ==

= Where does the sales data come from? =
The plugin exclusively uses real order sales data recorded by WooCommerce (`total_sales`), updating automatically whenever an order is marked as processing or completed.

= What happens if a product has 0 sales? =
If a product has no recorded sales yet, the counter is hidden automatically.

== Changelog ==

= 1.0.1 =
* Updated plugin name and slug to Siculotech Conta Venduti for WooCommerce, removed unconsented metadata deletion during sync, replaced Font Awesome with a lightweight inline SVG icon, cleaned plugin headers, and refined asset loading and WooCommerce checks.

= 1.0.0 =
* Initial public release compatible with WordPress.org and WooCommerce HPOS.