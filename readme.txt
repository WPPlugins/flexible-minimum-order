=== ShopBoost – WooCommerce Toolkit ===
Contributors: wpsupporting
Donate link: https://paypal.me/gdimitrovbg
Tags: woocommerce, minimum order, bulk edit, redirect, woocommerce checkout
Requires at least: 6.1
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.9.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

20+ WooCommerce tools in one plugin: minimum order, bulk edit, promotions, price history, EUR/BGN, checkout fields, withdrawal, photo uploads.

== Description ==

**ShopBoost** is an all-in-one WooCommerce toolkit — **20+ tools in a single plugin** that replaces a drawer full of single-purpose add-ons. Every feature has its own settings page and its own on/off switch, and a disabled feature registers **zero** hooks, so you only ever run the code you actually use.

Grow average order value, streamline checkout, stay compliant with EU rules, watch your server load, and keep your catalogue tidy — all from one clean, fast admin.

**Turn features on from a single screen:** the General Functions page saves the moment you flip a switch (no Save button), with a search box and Enabled / Disabled / Coming-soon filters to navigate the list at a glance.

= 🛒 Minimum Order Amount =
Require a minimum cart total before checkout. A customisable notice in the cart and/or at checkout with dynamic placeholders (`{minimum_amount}`, `{current_amount}`, `{remaining_amount}`), multiple display locations, and full visual control (colours, font, size) with live preview.

= 🔗 Direct Checkout Links (Product Links) =
Generate direct-to-checkout links for any product. One click adds the product and takes the customer straight to checkout — perfect for promotions, email campaigns and social media. Full variable-product support with a variation popup.

= ➕ Auto Add Product =
Automatically add a free gift, sample or promo product when the cart reaches a set amount. Multiple products with individual thresholds, discount options (percentage, fixed, or set price), and automatic removal when the cart drops back below the threshold.

= 🎁 Buy X Get Y Free =
Run "buy X, get Y free" promotions, targeting whole categories or individual products.

= ⚡ Quick Order =
Add a one-step quick-order form to any product via shortcode or a modal — name, phone and your own custom fields. Submissions are stored and emailed, so customers can order without going through the full checkout.

= 📸 Product Photo Upload =
Let customers attach a photo to a product — for printing, engraving or photo gifts. Turn it on per product (optionally required); the image is validated, saved with the order with a download link, and shown in the order email. Choose the accepted formats, size limit and accent colour, reword every customer-facing text, and set different wording per language. Uploads go through WordPress's own upload API, stored under a random name in a folder that refuses script execution, size-capped and rate-limited.

= ↩️ Right of Withdrawal =
A compliant tool for the 14-day EU / Bulgarian distance-selling right of withdrawal. The customer looks an order up by its number and the email used at checkout (works for guests), chooses which items and quantities to return, and confirms in a separate step. The declaration is recorded on the order (banner, per-line column and a status badge), both sides are emailed, and nothing is refunded automatically — returning money stays a deliberate action in WooCommerce. The public lookup is deliberately unhelpful to strangers (one identical message for every failure, per-IP rate limiting). Works via the `[flexmior_withdrawal]` shortcode, a My Account button and a link in order emails.

= 🏷️ Mass Discount =
Run named promotions: pick the products, set a percentage and optional start/end dates, and the discount applies as a real WooCommerce sale price. A live panel lists every campaign with a product count; original prices are backed up automatically, so a promotion (or a whole category) can be rolled back in one click. A product can only be in one promotion at a time, so an existing discount is never silently replaced.

= 🛍️ Bulk Edit Products =
Edit prices and stock across your whole catalogue from one table. Change names, slugs and SKUs inline, and apply permanent price/stock changes to selected products at once. Full variable-product support. (Promotions with a sale badge live in Mass Discount.)

= 📊 Price Variation Display =
Show all variation prices in a structured table or visual layout on the product page — no clicking through dropdowns. Five templates (Table, Cards, Badges, Pills, Checkbox) with customisable colours, sizes and highlights.

= 📉 Price Tracking + EU Omnibus =
Record every price change and show the history on the product page (a tab and the `[flexmior_price_history]` shortcode) with an inline chart and current / lowest / highest / average stats. Displays the EU **Omnibus** "lowest price in the last 30 days" badge on sale items (legally required in the EU), and lets customers subscribe to a **price-drop email alert**. Target all products, categories or specific products.

= 💱 Secondary Currency (EUR / BGN and more) =
Show one or more secondary currencies next to every price — listings, variable ranges, cart, mini-cart, order totals, My Account and emails. Works with any store currency at your own rate. The **BGN ↔ EUR** pair is locked to the official fixed rate (1 EUR = 1.95583 лв.) set by EU law for Bulgaria's eurozone accession. Configurable format (brackets or slash) and position.

= 📏 Size Chart (Beta) =
Add a size guide to any product — as a product tab, a shortcode or a popup. A fully visual editor (add/remove rows and columns, enter measurements). Assign per product, per category or globally.

= 📝 Checkout Field Editor =
Add custom checkout fields (text, number, checkbox, select, textarea), show or hide default WooCommerce fields, and reorder by drag-and-drop. Field data is saved to the order and shown in the admin and in transactional emails.

= 🚚 Conditional Free Shipping =
Automatically hide specific shipping methods when certain products are in the cart — for example, hide "Free Shipping" when a heavy item is added. ANY and ALL matching modes.

= 🔤 URL Transliteration =
Automatically convert Cyrillic characters in product, category and post slugs to Latin on save — essential SEO for Bulgarian-language stores — plus a manual tool for converting any text.

= 🔄 Redirect Manager =
Create and manage 301, 302 and 410 redirects from the admin — no `.htaccess` editing. A clean table to create, edit, enable/disable and delete rules; ideal for product URL changes, seasonal campaigns and broken links without losing SEO value.

= 📈 Header & Footer Scripts =
Paste analytics and advertising code — Google Analytics, Google Tag Manager, the Meta pixel, Clarity, a search-engine verification tag — into the `<head>`, straight after the opening `<body>` tag or just before the page ends. No theme file to edit, so nothing is lost when the theme updates, and an option keeps the code off your own pages while you are logged in as an administrator so your visits stay out of the statistics. Only users WordPress already trusts with raw HTML (`unfiltered_html`) can change what is stored.

= 📧 Email Capture =
Collect email addresses from the `[flexmior_subscribe]` form, price-drop alerts, Quick Order and the Advent Calendar, and forward them to **Mailchimp, Brevo, MailerLite or Klaviyo** — with a one-click link to each service's API-key screen. Every address is stored locally first and synced on a schedule, so a slow or failing provider never delays the customer and nothing is lost in an outage. Each source has its own opt-in.

= 🎄 Advent Calendar (Beta) =
A countdown calendar of daily surprises via the `[flexmior_advent_calendar]` shortcode — put a coupon, a featured product or a message behind each door. Optional streak bonuses and an email gate.

= 🩺 Health & Load Guard =
A built-in server-load monitor. See what every request costs — time, peak memory, database queries and external calls — and, where it can be measured safely, which plugin is responsible. A live toolbar indicator and a 24-hour dashboard, thresholds that warn you before a "503 – maximum processes reached" outage, and an optional safety net that can disable and quarantine a sustained culprit automatically, with a recovery must-use plugin that stops a crashing plugin from loading on the next request.

= 🧪 Product Generator =
Generate test products in bulk — categories, tags, prices and descriptions — for staging and theme testing.

= ⚡ Performance First =
Every feature is fully gated behind its toggle: a disabled feature registers zero hooks, so WordPress never even loops through them. Admin assets load only on plugin pages; front-end CSS loads only on WooCommerce pages.

= 🔒 Security =
Built to WordPress standards: nonce verification on every form and AJAX request, capability checks, prepared SQL, sanitised inputs and escaped outputs throughout. Customer file uploads are validated by extension, real MIME and image decode, stored under random names in a non-executable folder, size-capped and rate-limited.

= Theme Compatibility =
Works with any theme that follows WooCommerce standards, and declares compatibility with WooCommerce **HPOS**. Includes dedicated integration layers for **Woodmart** (AJAX cart + dark mode), **Divi**, and **WooCommerce Blocks** (Gutenberg checkout).

= Translations =
Ships with English, Bulgarian (bg_BG), German (de_DE), Spanish (es_ES) and Greek (el_GR); customer-facing strings are fully translatable.

== Installation ==

1. Make sure WooCommerce is installed and activated.
2. Install ShopBoost from the WordPress plugin directory, or upload the ZIP via **Plugins → Add New → Upload Plugin**.
3. Activate the plugin.
4. Go to **ShopBoost** in your WordPress admin menu.
5. Enable the features you need from the **General Functions** page and configure each one from its own settings page.

== Frequently Asked Questions ==

= Do I need to enable all features? =
No. Every feature has its own toggle on the General Functions page. Enable only what you need — disabled features register zero code and have no performance impact.

= Is it compatible with WooCommerce HPOS? =
Yes. ShopBoost fully supports WooCommerce High-Performance Order Storage (HPOS). Custom checkout fields use the Order CRUD API.

= Will it work with my theme? =
Yes. ShopBoost uses standard WooCommerce hooks and works with any properly coded theme. Dedicated integration layers are included for Woodmart, Divi, and Gutenberg Blocks.

= Is the BGN/EUR conversion rate configurable? =
No — and intentionally so. The rate of 1 EUR = 1.95583 лв. is fixed by EU law for Bulgaria's eurozone accession and cannot legally be changed. ShopBoost uses this rate exclusively.

= Can I customise the minimum order notice appearance? =
Yes. The Minimum Order settings page provides full visual control: text colour, background colour, border colour, highlight colours for each placeholder, font family, size, and weight — all with a live preview.

= Does the right-of-withdrawal tool refund customers automatically? =
No. It records the customer's declaration and notifies both sides; issuing the refund stays a deliberate action you take in WooCommerce. The public lookup never reveals other customers' orders — a wrong email, a non-existent order and an expired window all return the same message, and attempts are rate-limited per IP.

= Are customer photo uploads safe? =
Yes. Every upload is validated three ways (extension allow-list, real MIME type, and an image decode), handled through WordPress's own upload API, stored under a random filename in a folder that blocks directory listing and script execution, size-capped, and rate-limited. Only JPG, PNG, GIF and WebP are accepted (no SVG). You choose which formats and the size limit.

= Does it work with caching plugins? =
Yes. ShopBoost is compatible with all major caching plugins including WP Rocket, W3 Total Cache, LiteSpeed Cache, and WP Super Cache.

= Where can I get support? =
Visit [wpsupporting.com/support](https://wpsupporting.com/support) to open a support ticket. Free registration is required.

== Screenshots ==

1. General Functions – overview of all available features with enable/disable toggles for each module (Minimum Order, Product Links, Auto Add Product, URL Transliteration, Redirect, Checkout Field Editor, Price Variation, Size Chart, Conditional Free Shipping, BGN ↔ EUR and more).
2. Bulk Edit Products – manage prices and stock across all products in a table view. Apply mass discounts (percentage, fixed amount, or set price) with automatic backup and one-click restore of original prices. Supports variable products with SKU and stock columns.
3. Redirect Manager – create and manage 301/302/410 redirects directly from the admin panel without touching .htaccess. Includes SEO benefits overview (preserve link equity, fix broken links, manage product URL changes).
4. BGN ↔ EUR Dual Currency – configure where the secondary currency is displayed (product prices, cart, order totals, mini-cart, emails) and choose the display format (brackets or slash) with live preview. Uses the official fixed ECB rate (1 EUR = 1.95583 лв.).

== Changelog ==

= 1.9.5 =
A new feature for tracking code, and a fix for the plugin's admin language picker.

* **New: Header & Footer Scripts.** Paste the code your analytics or advertising account gives you — Google Analytics, Google Tag Manager, the Meta pixel, Clarity, a search-engine verification tag — and it goes out on every page of the storefront. Three places to choose from: inside the head, right after the opening body tag (where the second half of a Tag Manager container belongs) and just before the page ends. No theme file to edit, so it survives a theme update, and a checkbox keeps the code off your own pages while you are logged in as an administrator, so your visits stay out of the statistics. If your theme never reaches wp_body_open, the screen says so instead of dropping that block silently. Switch it on under General Functions.
* **Picking a language now takes effect straight away.** Choosing Bulgarian (or German, Greek, Spanish) on the General Functions screen saved the choice, but the page that came back was still in English, so it looked as though nothing had happened. The language is now applied before the page is drawn, so the menu, the page title and the cards all switch together.

= 1.9.4 =
Bulk Edit Products now covers the shipping fields, not just the weight.

* **Length, width and height are editable** — three new columns next to Weight, each showing the value with your store's dimension unit and editable with a click, plus "Set length", "Set width" and "Set height" bulk actions. On a variable product a bulk action writes every variation, the same way the weight one does.
* The three columns can be hidden like any other from the Columns button if you do not ship by dimensions.

= 1.9.3 =
Bulk Edit Products got a working-over: product weight is now editable, you choose which columns you see, and the screen itself was redesigned.

* **Weight is editable.** There is a Weight column showing each product's weight with your store's unit, editable with a click like every other cell, plus a "Set weight" bulk action that reaches every variation of a variable product.
* **Choose your columns.** A Columns button lets you hide the ones you do not use — image, ID, slug, SKU, price, sale price, stock, weight, category. The choice is remembered in your browser. The product name always stays.
* **Redesigned screen.** The filters, bulk actions and table are now one panel instead of boxes inside boxes: a search field with a magnifier, controls of one height, a clearer table with aligned figures, and a count of what you have selected.
* **Fixed: an edited cell remembered what you typed, not what was saved.** Enter 1.2.5 as a price and the cell would re-open with that instead of the value WooCommerce actually stored. It now reads back the saved value.
* The table no longer collapses into an unreadable stack on a phone — it scrolls sideways instead.

= 1.9.2 =
A performance release. Nothing looks different; the plugin just stops doing work it does not need to.

* **A store with the features switched off now loads almost nothing.** Seven features were keeping their code in memory on every single page view purely so their shortcodes stayed registered — roughly 4,600 lines parsed on every request, whether or not you used any of them. The shortcodes are still always registered (a page containing one never prints the raw tag), but the feature behind one is only loaded if it is actually switched on. Measured on a front-end request with every feature off: 13 plugin files loaded before, 3 now.
* **The theme integrations no longer load unless Minimum Order is on.** They exist only to place that feature's warning, so with it off they were three more files and a dozen hooks that could never render anything.
* Turning a feature off is now genuinely free: with it disabled, none of its code is read at all.

= 1.9.1 =
A tidy-up release with no change to how anything behaves.

* **Faster product pages with variation tables.** The Price Variation styles and script were being rebuilt as a ~670-line string in PHP on every product page view; they are now ordinary files the browser caches, with your configured colours and sizes passed in as CSS variables. The output is identical.
* **Quick Order now loads like every other feature.** With it switched off, nothing of it loads at all (it used to load on every admin page regardless), and a page still containing the `[flexmior_quick_order]` shortcode no longer prints the raw tag — it simply shows nothing.
* **Fixed: the minimum-order error appeared twice at checkout.** It was both added to the validation errors and queued as a separate notice, so WooCommerce rendered the same message twice.
* Internal: removed six copies of the same sanitisation routine and three byte-identical copies of the checkout-warning styles shared by the theme integrations.

= 1.9.0 =
A full audit of every module: a much lighter download, real performance work, and a long list of quiet bugs fixed.

* **About 2.5 MB smaller download** — translator-only files and unused sample images are no longer shipped.
* **Redirects no longer query the database on a normal page view** (it used to be two queries, on every request).
* **Styles and scripts load only where they are used** — the shared stylesheet, Quick Order, the price chart and Size Chart all stop loading on pages that cannot use them.
* **Size Chart (beta) works on phones now** — the table scrolls in its own box with the size column pinned, and the popup is centred, full-screen and closes with Escape.
* **Fixed: category minimums were ignored for variable products** — shoppers could check out below the minimum.
* **Fixed: a conditional checkout field could block checkout permanently** — it never rendered, then demanded a value.
* **Fixed: clicking a variation in the price table did nothing** but log a console error.
* **Fixed: URL transliteration broke existing links** — renames now leave a 301 behind, the scan is capped, and it stops when you switch the feature off.
* **Fixed: price-drop alerts past the first 500 sign-ups were never sent.**
* **Fixed: the Quick Order rate limit could be bypassed** with a forged proxy header.
* **Fixed: "allow guests" for photo uploads was not enforced**, and photos outlived their deleted orders.
* **Fixed: a withdrawal could be confirmed to the customer without being saved.**
* **Fixed: "double opt-in" only worked with Mailchimp** — Brevo, MailerLite and Klaviyo honour it now.
* **Fixed: stores on Astra, OceanWP, Flatsome and similar themes got no checkout warning at all.**
* **Fixed: plugin updates skipped database migrations**, so new columns never reached an updated site.
* Plus: the block cart/checkout warning now follows live cart changes, the Advent Calendar works behind a page cache, the custom "shipping not calculated" text works in any language, and submitted quantities and bulk-edit batches are capped.

For the full list, see changelog.txt.

== Upgrade Notice ==

= 1.9.5 =
Adds Header & Footer Scripts — analytics, Tag Manager and pixel code without touching a theme file — and fixes the plugin's admin language picker.

= 1.9.4 =
Bulk Edit Products: length, width and height are now editable per product and as bulk actions, alongside the weight. Nothing else changes.

= 1.9.3 =
Bulk Edit Products: product weight is now editable (per product and as a bulk action), you can pick which columns to show, and the screen was redesigned. Nothing else changes.

= 1.9.2 =
Performance: features that are switched off no longer load any of their code on front-end requests, and the theme integrations load only when Minimum Order is on. Nothing changes visually.

= 1.9.1 =
Internal tidy-up: variation-table styles are now cacheable files, Quick Order loads only when enabled, and the minimum-order error no longer shows twice at checkout. Nothing else changes.

= 1.9.0 =
Smaller, faster download and a long list of fixes: category minimums now apply to variable products, a conditional checkout field can no longer block checkout, Size Chart works on phones, and URL transliteration leaves redirects behind. Settings are preserved.

= 1.8.9 =
Adds a language picker for the plugin's admin screens and full Bulgarian, German, Greek and Spanish translations. All existing settings and behaviour are preserved.

= 1.8.8 =
Performance and maintenance release: the plugin now loads only the code each page needs, and several features moved into their own modules. All existing settings and behaviour are preserved.

= 1.8.7 =
Adds a right-of-withdrawal tool, customer photo uploads on products, and releases the Advent Calendar as Beta. The General Functions page now auto-saves and has search and filters. All existing settings are preserved.

= 1.8.1 =
Fixes admin screens overflowing the right edge. Promotions now live only in Mass Discount, with protection against double-discounting and one-click removal of a whole promotion or category. Also fixes unrounded percentage prices and several Price Tracking issues. Existing settings are preserved.

= 1.8.0 =
New Price Tracking feature: price-history chart (tab + shortcode), EU Omnibus 30-day lowest-price badge, and price-drop email alerts for customers. All existing settings are preserved.

= 1.7.6 =
Buy X Get Y Free can now target individual products, not just whole categories. All existing settings are preserved.

= 1.7.5 =
New Buy X Get Y Free feature and a redesigned Secondary Currency module (multiple currencies + custom rates, any store currency). Internal per-feature refactor and a Bulk Edit price-cache fix. All existing settings are preserved.

= 1.5.2 =
New Conditional Free Shipping custom checkout text option for uncalculated shipping labels, plus minor bug fixes for better stability.

= 1.5.1 =
Bulk Edit: product images, per-page filter, admin bar menu, mass discount with save/restore, full variation support. File cleanup for WordPress compliance.

= 1.5.0 =
Major update! Added Size Chart (Beta) and Bulk Edit Products features. Performance optimizations: frontend CSS loads only where needed, faster admin loading. Plugin tested with WordPress 6.9.

= 1.4 =
Major improvements release! Enhanced Checkout Field Editor and Redirect features with improved interfaces, fixed drag and drop functionality, and strengthened security. All existing settings remain unchanged.

= 1.3.3 =
Design update release! Redesigned General Functions page with modern card-based interface, added feature toggle system, and introduced 6 new "Coming Soon" features. Updated plugin icons and improved overall admin experience. All existing settings remain unchanged.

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