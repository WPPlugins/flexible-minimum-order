=== Flexible Minimum Order ===
Contributors: wpsupporting
Donate link: https://paypal.me/gdimitrovbg
Tags: woocommerce, minimum order, cart, checkout, ecommerce
Requires at least: 6.1
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.3.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Set a custom minimum order amount for WooCommerce with modern admin interface and full HPOS compatibility.

== Description ==

Flexible Minimum Order is a powerful WordPress plugin that allows you to set custom minimum order amounts for your WooCommerce store. This plugin helps increase your average order value by preventing customers from completing orders below a specified threshold.

= Key Features =

* **Custom Minimum Order Amount** - Set any minimum order amount for your store
* **Category-based Rules** - Set different minimum amounts for different product categories
* **Modern Admin Interface** - Clean, professional admin interface with live preview
* **HPOS Compatible** - Full compatibility with WooCommerce High-Performance Order Storage
* **Multi-language Ready** - Fully translated to English with Bulgarian translation included
* **Secure & Safe** - Built with security in mind, all inputs validated and outputs escaped
* **High Performance** - Optimized for speed and performance, compatible with all caching plugins
* **User Friendly** - Simple and intuitive admin interface

= How It Works =

1. **Enable the plugin** and set your minimum order amount
2. **Configure category rules** (optional) for different product types
3. **Customize messages** that customers see when they haven't reached the minimum
4. **Customers see warnings** in their cart and checkout if they're below the minimum
5. **Orders are blocked** at checkout if the minimum amount isn't reached

= Perfect For =

* E-commerce stores wanting to increase average order value
* Stores with high shipping costs that need minimum orders
* Businesses selling products that require minimum quantities
* Any WooCommerce store looking to optimize order values

= Technical Details =

* Compatible with WooCommerce 5.0+
* Requires WordPress 6.1+
* Requires PHP 7.4+
* Fully compatible with HPOS (High-Performance Order Storage)
* No database changes required
* Lightweight and fast

== Installation ==

1. Install and activate WooCommerce (if not already active)
2. Upload the plugin files to `/wp-content/plugins/flexible-minimum-order/` directory, or install the plugin through the WordPress plugins screen directly
3. Activate the plugin through the 'Plugins' screen in WordPress
4. Go to "Flexible Minimum Order" in your WordPress admin to configure
5. Set your minimum order amount and customize the settings as needed

== Frequently Asked Questions ==

= Does it work with HPOS? =
Yes! Flexible Minimum Order is fully compatible with WooCommerce High-Performance Order Storage (HPOS).

= Can I set different minimum amounts for different categories? =
Yes! The plugin supports category-based minimum amounts, allowing you to set different thresholds for different product types.

= Will it work with my theme? =
Yes! The plugin uses standard WooCommerce hooks and should work with any theme that follows WooCommerce standards.

= Is it compatible with caching plugins? =
Yes! The plugin is fully compatible with all major caching plugins including WP Rocket, W3 Total Cache, and WP Super Cache.

= Can I customize the warning messages? =
Yes! You can fully customize the messages that customers see, including using placeholders for dynamic values.

= Does it work with multi-currency plugins? =
Yes! The plugin works with the store's base currency and is compatible with most multi-currency plugins.

= Is it safe and secure? =
Yes! The plugin follows WordPress security best practices with proper nonce verification, input sanitization, and output escaping.

== Screenshots ==

1. Main settings page with modern admin interface
2. Category-based minimum amount configuration
3. Custom message customization with placeholders
4. Order Progress page (Coming Soon feature)
5. About page with plugin information

== Changelog ==

= 1.3.2 =
* Added Woodmart theme integration with full AJAX cart support
* Added mini cart widget message for Woodmart theme
* Added protection against duplicate plugin loading using FLEXIBLE_MINIMUM_ORDER_LOADED constant
* Improved theme detection for Woodmart, Divi, and default themes
* Added dark mode support for Woodmart theme
* Enhanced responsive styles for all integrations

= 1.3.1 =
* Fixed Gutenberg/Blocks integration - HTML tags now display correctly as HTML instead of plain text
* Fixed syntax error in JavaScript code for Blocks integration
* Fixed output escaping issues in all integration files
* Updated "Tested up to" WordPress version to 6.9
* Removed all debug messages (console.log and error_log) for production release
* Improved HTML rendering in Gutenberg Blocks minimum order messages
* Enhanced security with proper output escaping and sanitization

= 1.3.0 =
* Added Auto Add Product feature - Automatically add products to cart when customers reach specified amounts
* Added support for multiple auto-add products with individual configuration per product
* Added discount options for auto-added products (Percentage, Fixed Amount, Set Price)
* Added option to automatically remove products from cart when total falls below threshold
* Added option to hide auto-added products from shop pages (only visible when automatically added)
* Moved "Enable direct checkout links" option to Product Links page for better organization
* Improved admin interface with full-width product configuration table
* Enhanced security with proper input sanitization and validation
* Fixed all security warnings and linter errors
* Improved JavaScript functionality for dynamic product row management

= 1.2.1 =
* Fixed issue where "Enable Minimum Order" checkbox could not be properly disabled
* Improved form submission handling to correctly save checkbox states when unchecked
* Enhanced settings save logic to properly detect Basic Settings form submission

= 1.2 =
* Added Product Links feature - Generate direct checkout links for products
* Added variation selection popup for variable products when copying checkout links
* Added "Copy Checkout Link" action in product list for quick link generation
* Improved admin interface with new "Product Links" submenu page
* Enhanced security with proper input sanitization and validation
* Fixed all linter warnings and security recommendations
* Added phpcs.xml configuration file for code quality
* Improved JavaScript error handling and user feedback
* Added modal popup for variation selection with AJAX support
* Updated menu naming to "Flexible Minimum Order" (restored original name)
* Enhanced copy-to-clipboard functionality with visual feedback
* Added support for variable products in direct checkout links
* Improved code documentation and comments

= 1.0.1 =
* Applied flexmior/fmo_ prefixes across entire codebase for better uniqueness
* Added direct access guards (ABSPATH) to all PHP files
* Implemented robust admin assets enqueue logic for proper page detection
* Fixed all i18n and escaping issues with proper translator comments
* Updated plugin headers with correct URIs and requirements
* Added migration path for old option names to maintain backward compatibility
* Deprecated old shortcode while maintaining backward compatibility
* Removed all debug code and improved code quality
* Enhanced security with proper nonce verification and sanitization
* Updated readme.txt to WordPress.org standards

= 1.0.0 =
* Initial release
* Basic minimum order amount functionality
* Category-based minimum amounts
* Custom message customization
* HPOS compatibility
* Modern admin interface

== Upgrade Notice ==

= 1.3.2 =
New feature release! Added Woodmart theme integration with AJAX cart support, mini cart widget message, and dark mode support. Also includes protection against duplicate plugin loading.

= 1.3.1 =
Bug fix release! Fixed critical issue with Gutenberg/Blocks integration where HTML tags were displaying as plain text. Also fixed syntax errors and improved security. All existing settings remain unchanged.

= 1.3.0 =
Major feature release! Added Auto Add Product functionality with support for multiple products, discount options, and automatic product management. The "Enable direct checkout links" option has been moved to the Product Links page. All existing settings remain unchanged.

= 1.2 =
New feature release! Added Product Links functionality for generating direct checkout links, variation selection popup, and improved admin interface. All existing settings remain unchanged.

= 1.0.1 =
Major update with improved security, better code organization, and WordPress.org compliance. All existing settings will be automatically migrated.

== Support ==

For support, feature requests, or bug reports, please visit our support page at https://wpsupporting.com/support/

== Privacy Policy ==

This plugin does not collect, store, or transmit any personal data. It only uses WordPress and WooCommerce standard functionality to enforce minimum order amounts.

== Credits ==

Developed by wpsupporting - https://wpsupporting.com

Special thanks to the WordPress and WooCommerce communities for their excellent documentation and support.