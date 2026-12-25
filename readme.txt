=== Jwoncompany Account Pricing and Quote Requests for WooCommerce ===
Contributors: jwoncompany
Tags: woocommerce, quote, request a quote, b2b, wholesale pricing
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 7.0
WC tested up to: 11.3.2
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Per-account discount pricing and product quote requests for small B2B WooCommerce stores. No tracking; notification emails use your mail setup.

== Description ==

Jwoncompany Account Pricing and Quotes covers two common small-B2B needs:

* **Per-account prices.** Set a discount percentage (0-90%) on each customer account. That account sees its own prices on products and variations sold in this store (external/affiliate products keep their listed price, since they are bought on another site), with the public price shown struck through next to the account price on simple products and variations without a sale price; guests and other accounts see regular prices. Variation price ranges are cached per discount, and account-priced pages are marked non-cacheable, so one customer's price is not served to another from a page cache.
* **Quote requests.** A "Request a quote" form on standard WooCommerce product pages (plus a `[jwonaq_quote_form]` shortcode for any page). For variable products, the customer selects a variation in the form and the chosen variation is recorded with the request. Requests are stored in your database, listed under Jwoncompany Account Pricing and Quotes in wp-admin with New / Replied / Closed status, and emailed to you and to the requester.

Also included:

* Quote-only mode: hide product prices (shown as "Price on request" where WooCommerce renders product price HTML) and disable purchasing (including external/affiliate buy buttons, which WooCommerce would otherwise link straight off-site), so customers request a quote instead. Prices already in a customer's cart or at checkout, and prices rendered by themes or blocks outside WooCommerce's product price HTML, are not hidden by this mode. Numeric prices are also blanked in WooCommerce Store API product and saved-item (shopper list) responses (including block hydration preloads of those responses) (including collection-data price ranges) and in UCP catalog responses, removed from structured-data (JSON-LD) product offers and Open Graph product price tags, blanked in variation JSON on product pages, the sale badge's discount amount/percentage is replaced with a plain "Sale" label, and the classic price-filter widget and the Product Filters price block are hidden so their slider bounds do not reveal the catalog price range, and price-range filtering and price sorting are disabled on catalog pages, in Product Collection blocks, in Store API product requests and in UCP catalog requests so hidden prices cannot be probed or ranked, but quote-only mode is still not a price-confidentiality feature: prices can remain visible in carts, checkout, emails, feeds or other plugins, so do not rely on it to keep catalog prices secret.
* Spam basics: nonce, honeypot field and a submission interval limit.
* Privacy tools: quote requests are included in WordPress personal-data export and erasure.
* Apart from the notification emails sent through your site's own mail setup (which may use a mail service you configured), no external calls, no tracking and no account required. Your data is stored in your database.

Jwoncompany Account Pricing and Quotes is deliberately small. It does not do role-based pricing tiers, minimum order quantities, PDF quotes or quote-to-order conversion.

This free plugin is complete on its own: every feature described above works without any paid add-on, account, license key or external service. Nothing in this plugin is locked, time-limited or trialware.

== Installation ==

1. Install and activate WooCommerce.
2. Upload this plugin (Plugins > Add New > Upload Plugin) or install it from WordPress.org, then activate it.
3. Go to Jwoncompany Account Pricing and Quotes > Settings to choose the button position, notification email and quote-only mode.
4. To give a customer their own prices, go to Jwoncompany Account Pricing and Quotes > Discounts and enter their user ID or email address with a discount percentage, or edit their user profile and set "Jwoncompany Account Pricing and Quotes discount (%)".

Email delivery depends on your site's mail setup. If notifications do not arrive, install an SMTP plugin and check your host's mail configuration; accepted requests are stored under Jwoncompany Account Pricing and Quotes in wp-admin whether or not the email arrives.

== Frequently Asked Questions ==

= How do account prices interact with page caching? =

When a logged-in account has a discount, Jwoncompany Account Pricing and Quotes defines DONOTCACHEPAGE and sends no-cache headers, and WooCommerce's variation price cache is keyed by discount percentage. Full-page caches that ignore DONOTCACHEPAGE and serve logged-in pages to guests can still leak prices; test your cache with two accounts before relying on it.

= Does the discount apply in the cart and at checkout? =

Yes. The discount filters the product price WooCommerce uses for display, cart and checkout. It also applies to sale prices (the discount is taken off the current price).

= What happens to my data if I uninstall? =

Quote requests and settings are kept by default, because they are business records. Enable "Delete quote requests and settings when the plugin is uninstalled" in Jwoncompany Account Pricing and Quotes settings if you want them removed on uninstall; that also removes the per-account discount values stored on user accounts and purges WooCommerce's cached variation prices, which can contain discounted ranges.

= What personal data does Jwoncompany Account Pricing and Quotes store? =

Name, email, quantity, message, product, account ID (if logged in), status and date for each quote request, in your own database. If you set a per-account discount, the discount percentage is stored on that user account. A copy of each request is emailed to the store administrator and to the requester through your site's email system, which may route mail through a mail service you have configured (for example an SMTP service); apart from that email, nothing is sent to any external service. A short-lived rate-limit transient stores a salted hash of the visitor IP address; the address itself is not stored.

Quote requests are kept as business records until they are removed through a WordPress personal-data erasure request, or by uninstalling the plugin with its delete-data option enabled; the stored discount percentage is removed the same way, or when you set it back to 0. Personal-data export and erasure include requests submitted while logged in even if a different email address was entered on the form, plus the stored discount percentage.

== Screenshots ==

1. Quote request form on the product page, with required fields marked.
2. Quote requests list in the WordPress admin, showing product type and request status.
3. Account-specific price for a logged-in customer, with the public price struck through.

== Changelog ==

= 0.1.1 =
* Renamed to Jwoncompany Account Pricing and Quote Requests for WooCommerce (slug jwoncompany-account-pricing-quotes) and moved all internal identifiers to the jwonaq_ prefix following WordPress.org review feedback; existing quote requests, settings and account discounts are migrated automatically. The shortcode is now [jwonaq_quote_form].
* Added an Jwoncompany Account Pricing and Quotes > Discounts screen for setting per-account discount percentages by user ID or email address, with the current discounts listed. The profile-screen field still works; the new screen also works where shop managers cannot edit customer profiles.
* Account discounts no longer apply to external/affiliate products, which are bought on another site and keep their listed price for every account.
* Quote requests for variable products now include a variation selector in the form, and the chosen variation is recorded with the request. Variation options show the price that applies to the signed-in account, unless quote-only mode hides prices.
* Review-readiness fixes: settings capability aligned with the menu capability, quote requests only accepted for published products, server-side name/email length limits, rate limit applied only after a successful submission, malformed (non-scalar) form input rejected instead of causing a PHP error, suggested privacy-policy text provided via wp_add_privacy_policy_content().
* Account prices show the public price struck through next to the account price (simple products and variations without a sale price). Privacy export now includes the product name and ID, account ID and request status, and export/erasure also cover requests submitted while logged in under a different email address; the privacy FAQ and suggested privacy-policy text now describe discount storage, email routing and retention, and the quote-only mode description is narrowed to product price display.
* The quote requests list and the admin notification email now show the product type (for example grouped, external or product variation), and quotes for a variation show the chosen attributes in the product name.
* Accessibility improvements: required fields are marked with an asterisk and a "* Required fields" legend, form errors are associated with their fields for assistive technology, and admin list and settings controls gained clearer labels.
* Personal-data export and erasure now also include and remove the per-account discount percentage stored on the user account.
* Saving an account discount now also requires permission to edit that user account.
* The quote-request table is checked and created after a plugin update, without needing to deactivate and reactivate the plugin.
* Added a database index on the quote-request account ID, so personal-data export and erasure stay efficient on stores with many requests. The index is added automatically when the plugin updates; no reactivation is needed.
* Uninstalling always removes the temporary rate-limit entries, even when quote data is kept. With the delete-data option enabled, uninstalling also purges WooCommerce's cached variation prices so discounted ranges do not linger there.
* The 5,000-character message limit is now counted in characters instead of bytes, so multibyte text is no longer cut short.

= 0.1.0 =
* First release: per-account discount pricing, quote request form and shortcode, admin request list with status, email notifications, quote-only mode, privacy export/erasure.
