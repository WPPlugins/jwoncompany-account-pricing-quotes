<?php
/**
 * Plugin Name:       Jwoncompany Account Pricing and Quote Requests for WooCommerce
 * Description:       Per-account discount pricing and product quote requests for small B2B WooCommerce stores. No tracking; notification emails use your site's own mail setup.
 * Version:           0.1.1
 * Author:            JWON Company
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       jwoncompany-account-pricing-quotes
 * Domain Path:       /languages
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   11.3.2
 *
 * @package JwoncompanyAccountPricingQuotes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JWONAQ_VERSION', '0.1.1' );
// Bump whenever the quote-request table schema changes; the upgrade check
// below compares it against the stored jwonaq_db_version option.
define( 'JWONAQ_DB_VERSION', '0.1.2' );
define( 'JWONAQ_PLUGIN_FILE', __FILE__ );

/**
 * Table name for quote requests.
 *
 * @return string
 */
function jwonaq_table_name() {
	global $wpdb;
	return $wpdb->prefix . 'jwonaq_quote_requests';
}

/**
 * Normalise a caller-supplied ID. absint( array() ) is 1 in PHP, so a
 * non-scalar ID would silently point at record 1; collapse it to 0,
 * which every caller already treats as "none / general request".
 *
 * @param mixed $id Raw ID.
 * @return int
 */
function jwonaq_id( $id ) {
	return is_scalar( $id ) ? absint( $id ) : 0;
}

/**
 * Admin URL as a string. The 'admin_url' filter can return a non-string,
 * which would fatal in esc_url()/add_query_arg()/wp_safe_redirect().
 */
function jwonaq_admin_url( $path = '' ) {
	$url = admin_url( $path );
	return is_string( $url ) ? $url : '';
}

/**
 * Escaped URL as a string. esc_url() ends in the 'clean_url' filter, so
 * a third-party filter can return a non-string that prints the literal
 * "Array" (with a PHP warning) in an href; a non-scalar input (e.g. an
 * 'esc_html' filter breaking wp_nonce_url()) would fatal inside
 * esc_url() itself. Both collapse to '', a dead link instead of a
 * broken page.
 */
function jwonaq_esc_url( $url ) {
	if ( ! is_scalar( $url ) ) { return ''; }
	$escaped = esc_url( (string) $url );
	return is_scalar( $escaped ) ? (string) $escaped : '';
}

/**
 * Escaped HTML as a string. esc_html() ends in the 'esc_html' filter, so
 * a third-party filter can return a non-string; echoing that only prints
 * "Array", but wp_die() receives it as its message and the die handler
 * then concatenates/prints the array. Non-scalar input and non-scalar
 * filter returns both collapse to ''.
 */
function jwonaq_esc_html( $text ) {
	if ( ! is_scalar( $text ) ) { return ''; }
	$escaped = esc_html( (string) $text );
	return is_scalar( $escaped ) ? (string) $escaped : '';
}

/**
 * Escaped attribute as a string. esc_attr() ends in the
 * 'attribute_escape' filter, so a third-party filter can return a
 * non-string that echoes as the literal "Array" (with a PHP warning)
 * inside the attribute. Non-scalar input and non-scalar filter returns
 * both collapse to ''.
 */
/**
 * Post-safe HTML as a string. wp_kses() runs the 'pre_kses' filter, so a
 * third-party filter can return a non-string that survives preg_replace
 * as an array and later echoes as "Array" in the privacy policy screen.
 * Non-scalar input and non-scalar filter returns both collapse to ''.
 */
function jwonaq_kses_post( $text ) {
	if ( ! is_scalar( $text ) ) { return ''; }
	$filtered = wp_kses_post( (string) $text );
	return is_scalar( $filtered ) ? (string) $filtered : '';
}

function jwonaq_esc_attr( $text ) {
	if ( ! is_scalar( $text ) ) { return ''; }
	$escaped = esc_attr( (string) $text );
	return is_scalar( $escaped ) ? (string) $escaped : '';
}

/**
 * Formatted price HTML as a string. wc_price() ends in the 'wc_price'
 * filter, so a third-party filter can return a non-string that echoes
 * as the literal "Array" in the strikethrough price and fatals in
 * wp_strip_all_tags() on the variation label. Non-finite input and
 * non-scalar filter returns both collapse to ''.
 */
function jwonaq_wc_price( $price ) {
	if ( ! function_exists( 'wc_price' ) || ! is_scalar( $price ) || is_bool( $price )
		|| ! is_numeric( $price ) || ! is_finite( (float) $price ) ) { return ''; }
	$formatted = wc_price( (float) $price );
	return is_scalar( $formatted ) ? (string) $formatted : '';
}

/**
 * Locale-formatted number as a string. The 'number_format_i18n' filter
 * can return a non-string, which prints the literal "Array" (with a
 * PHP warning) in esc_html()/sprintf()/concatenation; fall back to a
 * plain unlocalised format so the value itself is never lost.
 */
function jwonaq_format_number( $number, $decimals = 0 ) {
	$formatted = number_format_i18n( $number, $decimals );
	return is_scalar( $formatted ) ? (string) $formatted
		: number_format( (float) $number, absint( $decimals ), '.', '' );
}

/**
 * Sanitised string via the WP sanitizers. Each of jwonaq_sanitize_text(),
 * jwonaq_sanitize_textarea(), jwonaq_sanitize_email() and jwonaq_sanitize_key() ends in
 * a same-named filter, so a third-party filter can return a non-string
 * that would fatal downstream (mb_strlen()/is_email()/wp_hash()/
 * wp_verify_nonce() on an array) or be stored as-is. Non-scalar input
 * and non-scalar filter returns both collapse to '' (or $fallback where
 * '' carries a meaning of its own), which every caller already rejects
 * or treats as absent.
 */
function jwonaq_sanitize_text( $value, $fallback = '' ) {
	if ( ! is_scalar( $value ) ) { return $fallback; }
	$sanitized = sanitize_text_field( (string) $value );
	return is_scalar( $sanitized ) ? (string) $sanitized : $fallback;
}
function jwonaq_sanitize_textarea( $value, $fallback = '' ) {
	if ( ! is_scalar( $value ) ) { return $fallback; }
	$sanitized = sanitize_textarea_field( (string) $value );
	return is_scalar( $sanitized ) ? (string) $sanitized : $fallback;
}
function jwonaq_sanitize_email( $value, $fallback = '' ) {
	if ( ! is_scalar( $value ) ) { return $fallback; }
	$sanitized = sanitize_email( (string) $value );
	return is_scalar( $sanitized ) ? (string) $sanitized : $fallback;
}
function jwonaq_sanitize_key( $value, $fallback = '' ) {
	if ( ! is_scalar( $value ) ) { return $fallback; }
	$sanitized = sanitize_key( (string) $value );
	return is_scalar( $sanitized ) ? (string) $sanitized : $fallback;
}

/**
 * Plugin settings with defaults.
 *
 * @return array
 */
function jwonaq_get_settings() {
	$defaults = array(
		'button_position'        => 'after_add_to_cart',
		'notify_email'           => '',
		'hide_price'             => 0,
		'delete_data_on_uninstall' => 0,
	);
	$settings = get_option( 'jwonaq_settings', array() );
	if ( ! is_array( $settings ) ) {
		$settings = array();
	}
	$settings = array_merge( $defaults, $settings );
	// The save path sanitises, but the stored option can still be
	// corrupted or replaced by an import/migration/filter. Normalise on
	// read so a non-scalar notify_email cannot fatal is_email()/esc_attr()
	// and a truthy string like 'false' cannot hide prices or enable
	// delete-on-uninstall. Flags are only ever written as 0/1.
	if ( ! in_array( $settings['button_position'], array( 'before_add_to_cart', 'after_add_to_cart', 'after_summary' ), true ) ) {
		$settings['button_position'] = 'after_add_to_cart';
	}
	$settings['notify_email'] = is_string( $settings['notify_email'] ) && is_email( $settings['notify_email'] )
		? $settings['notify_email'] : '';
	foreach ( array( 'hide_price', 'delete_data_on_uninstall' ) as $flag ) {
		$settings[ $flag ] = in_array( $settings[ $flag ], array( 1, '1', true ), true ) ? 1 : 0;
	}
	return $settings;
}

/**
 * Whether a table exists. Used to confirm a migration actually landed
 * before recording the new DB version (see jwonaq_create_table()).
 *
 * @param string $table Full table name including prefix.
 * @return bool
 */
function jwonaq_table_exists( $table ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- schema check, prepared value.
	return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
}

/**
 * One-time migration from the pre-release qd_ prefix (renamed to
 * jwonaq_ for the WordPress.org review: prefixes must be at least
 * four characters and distinctive). Existing quote requests,
 * settings and per-account discounts are preserved: the table is
 * renamed, options and discount user meta are copied where the new
 * name has no value yet. Legacy rows are left in place (uninstall
 * with delete-data removes them) so a failed copy can be retried;
 * the flag option stops the checks once migration has landed.
 */
function jwonaq_migrate_legacy_prefix() {
	global $wpdb;
	if ( get_option( 'jwonaq_legacy_prefix_migrated', false ) ) {
		return;
	}
	static $running = false;
	if ( $running ) {
		return;
	}
	$running      = true;
	$legacy_table = $wpdb->prefix . 'qd_quote_requests';
	$table        = jwonaq_table_name();
	if ( jwonaq_table_exists( $legacy_table ) ) {
		// Copy rows instead of RENAME TABLE: the SQLite database
		// integration does not support table renames. INSERT IGNORE
		// keeps IDs and is safe to retry or merge.
		jwonaq_create_table();
		if ( ! jwonaq_table_exists( $table ) ) {
			$running = false;
			return; // Retry on next load; do not record migration.
		}
		$cols = 'id, product_id, user_id, customer_name, customer_email, quantity, message, status, created_at';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table/column names.
		$wpdb->query( "INSERT IGNORE INTO $table ($cols) SELECT $cols FROM $legacy_table" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table names.
		$legacy_rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $legacy_table" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table names.
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ) < $legacy_rows ) {
			$running = false;
			return;
		}
	}
	foreach ( array( 'settings', 'db_version' ) as $suffix ) {
		if ( false === get_option( 'jwonaq_' . $suffix, false ) ) {
			$legacy = get_option( 'qd_' . $suffix, false );
			if ( false !== $legacy ) {
				update_option( 'jwonaq_' . $suffix, $legacy );
			}
		}
	}
	$meta_pairs = array( array( 'qd_discount_percent', 'jwonaq_discount_percent' ) );
	if ( is_multisite() ) {
		$meta_pairs[] = array( $wpdb->prefix . 'qd_discount_percent', $wpdb->prefix . 'jwonaq_discount_percent' );
	}
	foreach ( $meta_pairs as $pair ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time migration scan of this plugin's own meta key.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_value FROM $wpdb->usermeta WHERE meta_key = %s", $pair[0] ) );
		foreach ( (array) $rows as $row ) {
			if ( ! metadata_exists( 'user', (int) $row->user_id, $pair[1] ) ) {
				update_user_meta( (int) $row->user_id, $pair[1], maybe_unserialize( $row->meta_value ) );
			}
		}
	}
	update_option( 'jwonaq_legacy_prefix_migrated', 1 );
	$running = false;
}
add_action( 'plugins_loaded', 'jwonaq_migrate_legacy_prefix', 5 );

/**
 * Create the quote-request table. Existing rows are preserved (dbDelta).
 */
function jwonaq_create_table() {
	global $wpdb;
	jwonaq_migrate_legacy_prefix();
	$table   = jwonaq_table_name();
	$charset = $wpdb->get_charset_collate();
	$sql     = "CREATE TABLE $table (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
		customer_name VARCHAR(190) NOT NULL DEFAULT '',
		customer_email VARCHAR(190) NOT NULL DEFAULT '',
		quantity INT NOT NULL DEFAULT 1,
		message TEXT NULL,
		status VARCHAR(32) NOT NULL DEFAULT 'new',
		created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY status_created (status, created_at),
		KEY customer_email (customer_email),
		KEY user_id (user_id)
	) $charset;";
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
	// Only record the new DB version once the table is really there.
	// If creation failed (e.g. missing CREATE privilege or a transient
	// DB error), leaving the stored version behind makes the upgrade
	// check below retry on the next load instead of silently skipping
	// the migration until the next schema bump.
	if ( jwonaq_table_exists( $table )
		&& ! update_option( 'jwonaq_db_version', JWONAQ_DB_VERSION )
		&& JWONAQ_DB_VERSION !== (string) get_option( 'jwonaq_db_version', '' ) ) {
		// update_option() also returns false for a same-value no-op,
		// hence the stored-value check: only a real write failure is
		// retried once, so one transient failure does not leave the
		// version behind and rerun dbDelta on every load.
		update_option( 'jwonaq_db_version', JWONAQ_DB_VERSION );
	}
}
register_activation_hook( __FILE__, 'jwonaq_create_table' );

/**
 * Apply schema changes after a plugin update, without needing
 * reactivation. Runs on every load but is a no-op (one autoloaded
 * option lookup) while the stored version matches JWONAQ_DB_VERSION.
 * A missing option (e.g. deleted, or a site where activation never
 * ran) also triggers table creation, so the table self-heals.
 */
function jwonaq_maybe_upgrade_db() {
	$stored = get_option( 'jwonaq_db_version', '' );
	// A corrupted non-scalar value must not warn/fatal on cast; it
	// self-heals through table creation, which rewrites the option.
	if ( ! is_scalar( $stored ) || (string) $stored !== JWONAQ_DB_VERSION ) {
		jwonaq_create_table();
	}
}
add_action( 'plugins_loaded', 'jwonaq_maybe_upgrade_db' );

/**
 * Drop this plugin's table when a multisite subsite is deleted.
 * WordPress only drops its own per-site tables; without this filter the
 * quote-request table (names, emails, messages) would outlive the site
 * it belongs to. The prefix comes from the site being deleted, not the
 * current site, so this is correct from network admin too.
 *
 * @param string[] $tables  Tables WordPress is about to drop.
 * @param int      $blog_id Site being deleted.
 * @return string[]
 */
function jwonaq_drop_tables_on_site_delete( $tables, $blog_id ) {
	global $wpdb;
	// A lower-priority filter may have returned a non-array; appending
	// to a string is a PHP 8 fatal ("Cannot use string offset as array").
	$tables   = is_array( $tables ) ? $tables : array();
	$tables[] = $wpdb->get_blog_prefix( $blog_id ) . 'jwonaq_quote_requests';
	return $tables;
}
add_filter( 'wpmu_drop_tables', 'jwonaq_drop_tables_on_site_delete', 10, 2 );

/**
 * Declare WooCommerce feature compatibility (HPOS / cart-checkout blocks).
 * Jwoncompany Account Pricing and Quotes stores no order data of its own.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/* -------------------------------------------------------------------------
 * Per-account pricing
 * ---------------------------------------------------------------------- */

/**
 * User-meta key holding the per-account discount percent for this site.
 *
 * Single site: the historical unprefixed key, so existing values keep
 * working with no migration. Multisite: prefixed with the site's table
 * prefix (the same convention WordPress uses for per-site role/capability
 * user meta), because unprefixed user meta is network-global -- a discount
 * granted by one store's admin would otherwise apply in every other store
 * on the network, including stores run by different operators.
 *
 * @return string
 */
function jwonaq_discount_meta_key() {
	global $wpdb;
	return is_multisite() ? $wpdb->prefix . 'jwonaq_discount_percent' : 'jwonaq_discount_percent';
}

/**
 * Raw stored discount percent for an account on this site ('' when unset).
 *
 * Migration policy for pre-existing network-global values on multisite:
 * the legacy unprefixed value is inherited by the main site only (read as
 * a fallback while the main site has no site-scoped value of its own);
 * every other site starts from no discount. Copying the legacy value into
 * whichever site reads it first would re-allow the cross-store price leak
 * this split exists to close, since there is no way to know which store
 * originally granted it. Writing or erasing the discount on the main site
 * removes the legacy key so a cleared discount cannot resurrect from it.
 *
 * @param int $user_id Account ID.
 * @return mixed Raw meta value, '' when unset.
 */
function jwonaq_get_account_discount_meta( $user_id ) {
	$key = jwonaq_discount_meta_key();
	if ( is_multisite() && is_main_site() && ! metadata_exists( 'user', $user_id, $key ) ) {
		return get_user_meta( $user_id, 'jwonaq_discount_percent', true );
	}
	return get_user_meta( $user_id, $key, true );
}

/**
 * Delete the legacy network-global discount key, verified by read-back.
 *
 * delete_user_meta() also returns false when no row exists, so success
 * is judged by the value being gone afterwards (same read-back rule as
 * the discount write paths): a blocked or failed delete must not read
 * as success, or a cleared main-site discount would resurrect through
 * the legacy read fallback in jwonaq_get_account_discount_meta().
 *
 * @param int $user_id Account ID.
 * @return bool True when no legacy value remains.
 */
function jwonaq_delete_legacy_discount_meta( $user_id ) {
	delete_user_meta( $user_id, 'jwonaq_discount_percent' );
	$left = get_user_meta( $user_id, 'jwonaq_discount_percent', true );
	return '' === $left || null === $left;
}

/**
 * Validated discount percent from a raw stored value; 0 when invalid.
 *
 * A plain (float) cast is not validation: an array meta value casts to
 * 1.0 (a 1% discount nobody granted), '50abc' casts to 50, and a stored
 * NAN passes both range comparisons and poisons every price it touches.
 *
 * @param mixed $raw Raw meta value.
 * @return float Percent in (0, 90], or 0.0 when unset/invalid.
 */
function jwonaq_valid_discount_percent( $raw ) {
	if ( ! is_scalar( $raw ) || is_bool( $raw ) || ! is_numeric( trim( (string) $raw ) ) ) {
		return 0.0;
	}
	$pct = (float) trim( (string) $raw );
	if ( ! is_finite( $pct ) || $pct <= 0 || $pct > 90 ) {
		return 0.0;
	}
	return $pct;
}

/**
 * Discount percent (0-90) for the current user; 0 for guests / unset.
 *
 * @return float
 */
function jwonaq_current_discount_percent() {
	if ( ! is_user_logged_in() ) {
		return 0.0;
	}
	return jwonaq_valid_discount_percent( jwonaq_get_account_discount_meta( get_current_user_id() ) );
}

/**
 * Store price decimals, clamped to a sane range. WooCommerce already
 * absint()s the setting/filter, but nothing caps it: a filter or a
 * corrupted option returning e.g. 1000000 would make round()/
 * wc_format_decimal() build a megabyte-long price string on every
 * storefront price. Real currencies need at most 3; 10 leaves ample
 * headroom for crypto-denominated stores.
 *
 * @return int
 */
function jwonaq_price_decimals() {
	$decimals = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;
	return max( 0, min( 10, (int) $decimals ) );
}

/**
 * Apply the current account's discount to a price string.
 *
 * External/affiliate products are excluded: they are bought on another
 * site, so showing this store's account-discounted price for them would
 * promise a price the customer cannot get here or there. Grouped and
 * variable parents keep the discount because their displayed range is
 * built from child/variation prices that are purchasable in this store.
 *
 * @param string|float    $price   Raw price.
 * @param WC_Product|null $product Product (or variation) the price belongs to.
 * @return string|float
 */
function jwonaq_apply_account_price( $price, $product = null ) {
	// A price arriving from an earlier filter is not guaranteed numeric:
	// is_numeric() throws a TypeError on arrays under PHP 8, and it
	// accepts INF/NAN/'1e999', which would discount into an INF/NAN
	// storefront price. Pass anything non-finite through untouched,
	// exactly like a non-numeric price.
	if ( '' === $price || null === $price || ! is_scalar( $price ) || is_bool( $price )
		|| ! is_numeric( $price ) || ! is_finite( (float) $price ) ) {
		return $price;
	}
	if ( $product && is_object( $product ) && method_exists( $product, 'is_type' ) && $product->is_type( 'external' ) ) {
		return $price;
	}
	$pct = jwonaq_current_discount_percent();
	if ( $pct <= 0 ) {
		return $price;
	}
	$decimals = jwonaq_price_decimals();
	$result   = round( ( (float) $price ) * ( 1 - $pct / 100 ), $decimals );
	return function_exists( 'wc_format_decimal' ) ? wc_format_decimal( $result, $decimals ) : (string) $result;
}
add_filter( 'woocommerce_product_get_price', 'jwonaq_apply_account_price', 20, 2);
add_filter( 'woocommerce_product_get_regular_price', 'jwonaq_apply_account_price', 20, 2);
add_filter( 'woocommerce_product_get_sale_price', 'jwonaq_apply_account_price', 20, 2);
add_filter( 'woocommerce_product_variation_get_price', 'jwonaq_apply_account_price', 20, 2);
add_filter( 'woocommerce_product_variation_get_regular_price', 'jwonaq_apply_account_price', 20, 2);
add_filter( 'woocommerce_product_variation_get_sale_price', 'jwonaq_apply_account_price', 20, 2);
// Variable-product price ranges are built from raw ('edit' context) prices,
// so they need their own filters. See the hash filter below: without it,
// WooCommerce would cache one account's range and serve it to everyone.
add_filter( 'woocommerce_variation_prices_price', 'jwonaq_apply_account_price', 20, 2);
add_filter( 'woocommerce_variation_prices_regular_price', 'jwonaq_apply_account_price', 20, 2);
add_filter( 'woocommerce_variation_prices_sale_price', 'jwonaq_apply_account_price', 20, 2);

/**
 * Include the discount in WooCommerce's variation-price cache hash, so a
 * discounted range is never cached under the same key as the public range.
 *
 * @param array $price_hash Existing hash parts.
 * @return array
 */
function jwonaq_variation_prices_hash( $price_hash ) {
	$price_hash   = is_array( $price_hash ) ? $price_hash : array();
	$price_hash[] = 'jwonaq_discount_' . jwonaq_current_discount_percent();
	return $price_hash;
}
add_filter( 'woocommerce_get_variation_prices_hash', 'jwonaq_variation_prices_hash', 20 );

/**
 * Account-specific prices must never enter a shared page cache.
 */
add_action(
	'template_redirect',
	function () {
		if ( jwonaq_current_discount_percent() > 0 ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
	}
);

/* Quote-only mode: hide prices and block purchasing. */
add_filter(
	'woocommerce_get_price_html',
	function ( $html ) {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) ) {
			return '<span class="jwonaq-price-on-request">' . jwonaq_esc_html( __( 'Price on request', 'jwoncompany-account-pricing-quotes' ) ) . '</span>';
		}
		return $html;
	},
	20
);
add_filter(
	'woocommerce_is_purchasable',
	function ( $purchasable ) {
		$settings = jwonaq_get_settings();
		return ! empty( $settings['hide_price'] ) ? false : $purchasable;
	},
	20
);

/*
 * Quote-only mode: external/affiliate products bypass purchasability —
 * WooCommerce renders their single-product buy form (posting straight to
 * the external URL) and loop button without checking is_purchasable(),
 * so "disable purchasing" would still send customers off-site to buy.
 * Point the loop button at the product page (where the quote form is)
 * with a plain "Read more" label, and drop the external buy form.
 */
add_filter(
	'woocommerce_product_add_to_cart_url',
	function ( $url, $product ) {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) && $product instanceof WC_Product && $product->is_type( 'external' ) ) {
			return $product->get_permalink();
		}
		return $url;
	},
	20,
	2
);
add_filter(
	'woocommerce_product_add_to_cart_text',
	function ( $text, $product ) {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) && $product instanceof WC_Product && $product->is_type( 'external' ) ) {
			// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own "Read more" string, reused for localization.
			return __( 'Read more', 'woocommerce' );
		}
		return $text;
	},
	20,
	2
);
add_action(
	'woocommerce_external_add_to_cart',
	function () {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) ) {
			remove_action( 'woocommerce_external_add_to_cart', 'woocommerce_external_add_to_cart', 30 );
		} elseif ( ! has_action( 'woocommerce_external_add_to_cart', 'woocommerce_external_add_to_cart' ) ) {
			add_action( 'woocommerce_external_add_to_cart', 'woocommerce_external_add_to_cart', 30 );
		}
	},
	1
);

/*
 * Quote-only mode: also strip prices from WooCommerce's product structured
 * data (JSON-LD offers), which is generated from get_price() and would
 * otherwise publish the hidden price in the page source.
 */
add_filter(
	'woocommerce_structured_data_product_offer',
	function ( $markup_offer ) {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) && is_array( $markup_offer ) ) {
			unset( $markup_offer['price'], $markup_offer['priceCurrency'], $markup_offer['lowPrice'], $markup_offer['highPrice'], $markup_offer['priceSpecification'] );
		}
		return $markup_offer;
	},
	20
);

/*
 * Quote-only mode: WooCommerce 11.4+ also publishes simple/external
 * product prices in Open Graph product price tags on the product page.
 * Remove only those price properties; title, image, availability and
 * other sharing metadata stay intact. The filter also runs on shop,
 * taxonomy and search pages with a WP_Post/WP_Term/null context: price
 * properties are stripped regardless of context (a hidden price must
 * not leak from any page type), while non-price groups pass through
 * unchanged, so no WC_Product type guard is wanted here.
 */
add_filter(
	'woocommerce_open_graph_tags',
	function ( $tags, $context = null ) {
		$settings = jwonaq_get_settings();
		if ( empty( $settings['hide_price'] ) || ! is_array( $tags ) ) {
			return $tags;
		}
		$price_properties = array(
			'product:price:amount',
			'product:price:currency',
			'product:sale_price:amount',
			'product:sale_price:currency',
			'product:sale_price_dates:start',
			'product:sale_price_dates:end',
			'og:price:amount',
			'og:price:currency',
			'og:price:standard_amount',
			'og:price:start_date',
			'og:price:end_date',
		);
		$filtered = array();
		foreach ( $tags as $group ) {
			if ( is_array( $group ) ) {
				foreach ( $price_properties as $property ) {
					unset( $group[ $property ] );
				}
				if ( ! $group ) {
					continue;
				}
			}
			$filtered[] = $group;
		}
		return $filtered;
	},
	20,
	2
);

/*
 * Quote-only mode: WooCommerce's Product Sale Badge block can show the
 * discount amount or percentage, computed from get_price() and
 * get_regular_price(), which would reveal the hidden prices' discount
 * even though price HTML is replaced. The badge renders regardless of
 * purchasability, so replace its text with a plain "Sale" label (the
 * classic sale flash already shows text only). WooCommerce's own
 * translation is reused so the label stays localized.
 */
add_filter(
	'woocommerce_sale_badge_text',
	function ( $sale_text ) {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) ) {
			// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own "Sale" string, reused for localization.
			return __( 'Sale', 'woocommerce' );
		}
		return $sale_text;
	},
	20
);

/*
 * Quote-only mode: the classic Filter Products by Price widget prints the
 * catalog's minimum and maximum prices (rounded to the widget step) as
 * slider bounds on shop and taxonomy pages, revealing the hidden price
 * range even though every product price is replaced. Returning the same
 * bound for both ends makes WooCommerce skip the widget entirely (it
 * renders nothing when min and max are equal). The older block-based
 * price filter reads the Store API collection price range, which is
 * already blanked above, but WooCommerce's newer Product Filters price
 * block (woocommerce/product-filter-price) renders server-side from
 * FilterData::get_filtered_price(), which queries the product lookup
 * table directly. Short-circuit that data source for the price filter
 * type only: a 0/0 range makes the block render hidden (its is_empty
 * check) and keeps the real bounds out of its wrapper context and
 * interactivity state. Other filter types pass through untouched.
 */
$jwonaq_hide_price_filter_bounds = function ( $amount ) {
	$settings = jwonaq_get_settings();
	return ! empty( $settings['hide_price'] ) ? 0 : $amount;
};
add_filter( 'woocommerce_price_filter_widget_min_amount', $jwonaq_hide_price_filter_bounds, 20 );
add_filter( 'woocommerce_price_filter_widget_max_amount', $jwonaq_hide_price_filter_bounds, 20 );
add_filter(
	'woocommerce_pre_product_filter_data',
	function ( $results, $filter_type ) {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) && 'price' === $filter_type ) {
			return array(
				'min_price' => 0,
				'max_price' => 0,
			);
		}
		return $results;
	},
	20,
	2
);

/*
 * Quote-only mode: hiding the price widgets is not enough while the
 * catalog still answers price questions. A visitor can binary-search a
 * hidden price with ?min_price=/&max_price= on shop pages (WC_Query
 * reads them from $_GET and filters on the lookup table) or read the
 * catalog's relative price ranking from ?orderby=price, and the Store
 * API product routes accept the same min_price/max_price/orderby=price
 * parameters, and UCP catalog search accepts a filters.price range.
 * Drop the price bounds before the catalog query runs,
 * remove the price options from the ordering dropdown, neutralize any
 * price ordering that still arrives (URL, shortcode or block), and
 * blank the Store API parameters. Admin screens keep their filters.
 */
function jwonaq_block_price_filter_probing() {
	$settings = jwonaq_get_settings();
	if ( empty( $settings['hide_price'] ) || is_admin() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Removing public catalog filter params, not processing a form.
	unset( $_GET['min_price'], $_GET['max_price'] );
	/*
	 * WooCommerce 11.4's Product Filters read their selections from
	 * $_SERVER['REQUEST_URI'] directly (Params::get_filter_params()),
	 * including per-collection wcp-<queryId>-min_price/max_price
	 * parameters, so unsetting $_GET alone leaves block catalog pages
	 * probeable. Scrub the same parameters from the request URI's
	 * query string, keeping every other parameter untouched.
	 */
	if ( ! empty( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ) {
		$jwonaq_uri_parts = explode( '?', $_SERVER['REQUEST_URI'], 2 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only removing named query parameters.
		if ( isset( $jwonaq_uri_parts[1] ) && '' !== $jwonaq_uri_parts[1] ) {
			$jwonaq_kept_params = array();
			foreach ( explode( '&', $jwonaq_uri_parts[1] ) as $jwonaq_param ) {
				$jwonaq_param_name = urldecode( explode( '=', $jwonaq_param, 2 )[0] );
				if ( preg_match( '/^(wcp-\d+-)?(min_price|max_price)$/', $jwonaq_param_name ) ) {
					continue;
				}
				$jwonaq_kept_params[] = $jwonaq_param;
			}
			$_SERVER['REQUEST_URI'] = $jwonaq_uri_parts[0] . ( $jwonaq_kept_params ? '?' . implode( '&', $jwonaq_kept_params ) : '' );
		}
	}
}
add_action( 'init', 'jwonaq_block_price_filter_probing', 20 );
add_filter(
	'woocommerce_catalog_orderby',
	function ( $options ) {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) && is_array( $options ) ) {
			unset( $options['price'], $options['price-desc'] );
		}
		return $options;
	},
	20
);
add_filter(
	'woocommerce_get_catalog_ordering_args',
	function ( $args, $orderby ) {
		$settings = jwonaq_get_settings();
		if ( empty( $settings['hide_price'] ) || 'price' !== $orderby ) {
			return $args;
		}
		// get_catalog_ordering_args() already queued its price
		// posts_clauses callback before this filter runs; remove it
		// (this also clears popularity/rating clauses, which the same
		// call did not queue) and fall back to menu order.
		if ( function_exists( 'WC' ) && WC() && isset( WC()->query ) && is_object( WC()->query ) ) {
			WC()->query->remove_ordering_args();
		}
		return array(
			'orderby'  => 'menu_order title',
			'order'    => 'ASC',
			'meta_key' => '',
		);
	},
	20,
	2
);
/*
 * The Product Collection block does not go through
 * get_catalog_ordering_args(): its QueryBuilder queues its own
 * posts_clauses callback (priority 10) that sorts by the lookup table's
 * min/max price when the block (or the default catalog order) is set to
 * price sorting. Replace that ordering after it runs so a collection
 * cannot rank hidden prices either; other queries pass through.
 */
add_filter(
	'posts_clauses',
	function ( $clauses, $query ) {
		$settings = jwonaq_get_settings();
		if ( empty( $settings['hide_price'] ) || ! $query instanceof WP_Query ) {
			return $clauses;
		}
		if ( empty( $query->query_vars['isProductCollection'] ) || 'price' !== ( $query->query_vars['orderby'] ?? '' ) ) {
			return $clauses;
		}
		global $wpdb;
		$clauses['orderby'] = $wpdb->posts . '.menu_order ASC, ' . $wpdb->posts . '.post_title ASC';
		return $clauses;
	},
	20,
	2
);
add_filter(
	'rest_pre_dispatch',
	function ( $result, $server, $request ) {
		$settings = jwonaq_get_settings();
		if ( empty( $settings['hide_price'] ) || ! $request instanceof WP_REST_Request ) {
			return $result;
		}
		$route = (string) $request->get_route();
		if ( false !== strpos( $route, '/wc/ucp/' ) && false !== strpos( $route, '/catalog/' ) ) {
			// Every UCP catalog route (search, lookup and product,
			// WooCommerce 11.3+) accepts a filters.price min/max
			// range in its JSON body, which binary-searches hidden
			// prices the same way. Ordering is fixed to date, so
			// only the price filter needs dropping; other filters
			// stay. A price-only search then fails UCP validation
			// instead of probing. UCP reads the JSON document alone
			// (Utils::json_param() -> get_json_params()), so rewrite
			// the body itself, not just the merged parameter.
			$json = $request->get_json_params();
			if ( is_array( $json ) && isset( $json['filters'] ) && is_array( $json['filters'] ) && isset( $json['filters']['price'] ) ) {
				unset( $json['filters']['price'] );
				$request->set_body( (string) wp_json_encode( $json ) );
			}
			$filters = $request->get_param( 'filters' );
			if ( is_array( $filters ) && isset( $filters['price'] ) ) {
				unset( $filters['price'] );
				$request->set_param( 'filters', $filters );
			}
			return $result;
		}
		if ( false === strpos( $route, '/wc/store/' ) || false === strpos( $route, '/products' ) ) {
			return $result;
		}
		$request->set_param( 'min_price', '' );
		$request->set_param( 'max_price', '' );
		if ( 'price' === $request->get_param( 'orderby' ) ) {
			$request->set_param( 'orderby', 'menu_order' );
		}
		return $result;
	},
	20,
	3
);

/*
 * Quote-only mode: variable-product pages embed every variation as JSON
 * (data-product_variations) with numeric display_price and
 * display_regular_price, which would publish the hidden prices in the
 * page source even though price_html is replaced. Blank the numeric
 * fields; keys stay present so WooCommerce's variation script is
 * unaffected.
 */
add_filter(
	'woocommerce_available_variation',
	function ( $variation_data ) {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) && is_array( $variation_data ) ) {
			$variation_data['display_price']         = '';
			$variation_data['display_regular_price'] = '';
		}
		return $variation_data;
	},
	20
);

/*
 * Quote-only mode: WooCommerce's Store API product responses include
 * numeric prices (prices.price, price_range bounds, collection-data
 * min/max) even though price_html is replaced, so any visitor could read
 * the hidden catalog price from /wp-json/wc/store/v1/products. Blank the
 * numeric price fields in product and shopper-list responses; keys and currency fields
 * stay so block clients keep their expected shape. The UCP catalog routes
 * (/wc/ucp/v1/catalog/*, WooCommerce 11.3+) are unauthenticated and publish
 * the same prices as price_range/list_price_range/variant price amounts,
 * so they are scrubbed too. Cart and checkout
 * responses are untouched: quote-only mode does not hide prices already
 * in a customer's cart (see readme).
 */
function jwonaq_scrub_store_api_price_fields( $data ) {
	$price_keys = array( 'price', 'regular_price', 'sale_price', 'min_amount', 'max_amount', 'min_price', 'max_price', 'amount' );
	if ( is_array( $data ) ) {
		foreach ( $data as $key => $value ) {
			if ( in_array( $key, $price_keys, true ) && ! is_array( $value ) && ! is_object( $value ) ) {
				$data[ $key ] = '';
			} elseif ( is_array( $value ) || is_object( $value ) ) {
				$data[ $key ] = jwonaq_scrub_store_api_price_fields( $value );
			}
		}
	} elseif ( is_object( $data ) ) {
		foreach ( get_object_vars( $data ) as $key => $value ) {
			if ( in_array( $key, $price_keys, true ) && ! is_array( $value ) && ! is_object( $value ) ) {
				$data->$key = '';
			} elseif ( is_array( $value ) || is_object( $value ) ) {
				$data->$key = jwonaq_scrub_store_api_price_fields( $value );
			}
		}
	}
	return $data;
}
function jwonaq_scrub_store_api_product_prices( $data ) {
	if ( is_array( $data ) ) {
		foreach ( $data as $key => $value ) {
			if ( ( 'prices' === $key || 'price_range' === $key || 'list_price_range' === $key || 'price' === $key || 'list_price' === $key ) && ( is_array( $value ) || is_object( $value ) ) ) {
				$data[ $key ] = jwonaq_scrub_store_api_price_fields( $value );
			} elseif ( is_array( $value ) || is_object( $value ) ) {
				$data[ $key ] = jwonaq_scrub_store_api_product_prices( $value );
			}
		}
	} elseif ( is_object( $data ) ) {
		foreach ( get_object_vars( $data ) as $key => $value ) {
			if ( ( 'prices' === $key || 'price_range' === $key || 'list_price_range' === $key || 'price' === $key || 'list_price' === $key ) && ( is_array( $value ) || is_object( $value ) ) ) {
				$data->$key = jwonaq_scrub_store_api_price_fields( $value );
			} elseif ( is_array( $value ) || is_object( $value ) ) {
				$data->$key = jwonaq_scrub_store_api_product_prices( $value );
			}
		}
	}
	return $data;
}
function jwonaq_scrub_catalog_rest_response( $response, $handler, $request ) {
	$settings = jwonaq_get_settings();
	if ( empty( $settings['hide_price'] ) || ! $response instanceof WP_REST_Response
		|| ! $request instanceof WP_REST_Request ) {
		return $response;
	}
	$route = (string) $request->get_route();
	// Product responses and shopper-list (saved items) responses both
	// carry live numeric product prices, as do the unauthenticated UCP
	// catalog routes; cart/checkout stay untouched.
	$is_store_catalog = false !== strpos( $route, '/wc/store/' )
		&& ( false !== strpos( $route, '/products' ) || false !== strpos( $route, '/shopper-lists' ) );
	$is_ucp_catalog   = false !== strpos( $route, '/wc/ucp/' )
		&& false !== strpos( $route, '/catalog/' );
	if ( ! $is_store_catalog && ! $is_ucp_catalog ) {
		return $response;
	}
	$response->set_data( jwonaq_scrub_store_api_product_prices( $response->get_data() ) );
	return $response;
}
add_filter( 'rest_request_after_callbacks', 'jwonaq_scrub_catalog_rest_response', 20, 3 );
/*
 * Block hydration preloads the same Store API product responses into the
 * page (e.g. the interactive sale badge recomputes discounts from
 * variation prices client-side) through its own filter instead of
 * rest_request_after_callbacks, so register the same scrub there.
 */
add_filter( 'woocommerce_hydration_request_after_callbacks', 'jwonaq_scrub_catalog_rest_response', 20, 3 );

/*
 * Show the public price struck through next to the account price, so a
 * discounted customer can see the before/after comparison (QA-001).
 * Simple products and variations without a sale price only: WooCommerce
 * already renders a struck-through regular price for sale products, and
 * variable-product ranges would be ambiguous. The struck-through value
 * is the undiscounted regular price ('edit' context bypasses the
 * account-price filters above), displayed with the same tax basis as
 * the price HTML WooCommerce generated.
 */
add_filter(
	'woocommerce_get_price_html',
	function ( $html, $product ) {
		$settings = jwonaq_get_settings();
		if ( ! empty( $settings['hide_price'] ) || jwonaq_current_discount_percent() <= 0 ) {
			return $html;
		}
		if ( ! $product || ! $product->is_type( array( 'simple', 'variation' ) ) ) {
			return $html;
		}
		$regular = $product->get_regular_price( 'edit' );
		$sale    = $product->get_sale_price( 'edit' );
		// Corrupted price meta can be an array ((float) cast = 1, a struck
		// "1.00" nobody set) or INF/NAN (NAN passes a plain <= 0 check).
		// Only a finite positive regular price with no sale price renders.
		if ( ! is_scalar( $regular ) || is_bool( $regular ) || ! is_numeric( $regular )
			|| ! is_finite( (float) $regular ) || (float) $regular <= 0
			|| ( '' !== $sale && null !== $sale ) ) {
			return $html;
		}
		$display_regular = function_exists( 'wc_get_price_to_display' )
			? wc_get_price_to_display( $product, array( 'price' => (float) $regular ) )
			: (float) $regular;
		// Tax-display filters can return a non-numeric value; wc_price()
		// would cast an array to a struck-through "1.00" nobody set.
		if ( ! is_scalar( $display_regular ) || is_bool( $display_regular )
			|| ! is_numeric( $display_regular ) || ! is_finite( (float) $display_regular ) ) {
			$display_regular = (float) $regular;
		}
		$regular_html = jwonaq_wc_price( $display_regular );
		return '' !== $regular_html ? '<del>' . $regular_html . '</del> ' . $html : $html;
	},
	21,
	2
);

/* -------------------------------------------------------------------------
 * Quote requests: storage, validation, notification
 * ---------------------------------------------------------------------- */

/**
 * Display name for a quoted product. A quote for a variable product stores
 * the chosen variation's ID in product_id (no separate column), so the name
 * must come from the product object: WC_Product_Variation::get_name()
 * includes the chosen attributes ("Shirt - Large"), while the variation
 * post title alone is not guaranteed to. Falls back to the post title when
 * WooCommerce cannot load the product (e.g. it was deleted).
 *
 * @param int          $product_id Product or variation ID.
 * @param mixed        $product    Preloaded product object, false when the
 *                                 caller already tried to load it and could
 *                                 not, or null to load it here.
 * @return string
 */
function jwonaq_product_display_name( $product_id, $product = null ) {
	$product_id = jwonaq_id( $product_id );
	if ( $product_id <= 0 ) {
		return '';
	}
	if ( null === $product && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( $product_id );
	}
	if ( $product && method_exists( $product, 'get_name' ) ) {
		$name = $product->get_name();
		return is_scalar( $name ) ? (string) $name : '';
	}
	// the_title filter returns are not guaranteed strings.
	$title = get_the_title( $product_id );
	return is_scalar( $title ) ? (string) $title : '';
}

/**
 * Product type slug as a string. WC_Product::get_type() returns the
 * product_type property verbatim; a custom product class can leave a
 * non-string there, and the label lookup below would then fatal on
 * isset( $types[ $type ] ) with an illegal offset type. Non-scalar
 * collapses to '' (no label), matching the deleted-product path.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function jwonaq_product_type( $product ) {
	$type = $product->get_type();
	return is_scalar( $type ) ? (string) $type : '';
}

/**
 * Human-readable product type label for a quoted product, for the admin
 * requests list and the admin notification email. The label itself comes
 * from WooCommerce (wc_get_product_types()) so it follows the site locale
 * through WooCommerce's own translations; only the variation label is ours,
 * because wc_get_product_types() does not list variations. Returns '' for
 * a general request (0), a deleted product, or when WooCommerce is not
 * loaded: callers omit the type line entirely instead of guessing.
 *
 * Note the list shows the product's current type at render time, while the
 * email shows the type at submission time. No submission-time snapshot is
 * stored (that would need a schema change), so if a product's type changes
 * after submission the two can differ; the email is the snapshot.
 *
 * @param int          $product_id Product or variation ID.
 * @param mixed        $product    Preloaded product object, false when the
 *                                 caller already tried to load it and could
 *                                 not, or null to load it here.
 * @param array|null   $types      Preloaded wc_get_product_types() list, or
 *                                 null to fetch it here.
 * @return string Type label, or '' when there is nothing to show.
 */
function jwonaq_product_type_label( $product_id, $product = null, $types = null ) {
	$product_id = jwonaq_id( $product_id );
	if ( $product_id <= 0 ) {
		return '';
	}
	if ( null === $product ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$product = wc_get_product( $product_id );
	}
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return ''; // Deleted product etc.: do not guess a type.
	}
	$type = jwonaq_product_type( $product );
	if ( 'variation' === $type ) {
		return __( 'Product variation', 'jwoncompany-account-pricing-quotes' );
	}
	if ( null === $types && function_exists( 'wc_get_product_types' ) ) {
		$types = wc_get_product_types();
	}
	if ( is_array( $types ) && isset( $types[ $type ] ) && is_scalar( $types[ $type ] ) ) {
		return (string) $types[ $type ];
	}
	return $type; // Custom type: slug as-is.
}

/**
 * Published variations of a variable product that a customer can quote.
 * Purchasability is deliberately not required: quote-only mode makes every
 * product unpurchasable, and a quote request is exactly how those customers
 * ask about a variation.
 *
 * @param mixed $product Product object or null.
 * @return array List of WC_Product_Variation.
 */
function jwonaq_quoteable_variations( $product ) {
	if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
		return array();
	}
	// get_children() is filterable (woocommerce_get_children): a
	// non-array return must not warn/iterate characters, and a
	// non-scalar child ID must not resolve to product 1.
	$children = $product->get_children();
	if ( ! is_array( $children ) ) {
		return array();
	}
	$variations = array();
	foreach ( $children as $child_id ) {
		$child_id = jwonaq_id( $child_id );
		if ( $child_id <= 0 ) {
			continue;
		}
		$variation = wc_get_product( $child_id );
		if ( $variation && $variation->is_type( 'variation' ) && 'publish' === $variation->get_status() ) {
			$variations[] = $variation;
		}
	}
	return $variations;
}

/**
 * Validate and store a quote request, then send notifications.
 *
 * @param int    $product_id Product or variation ID, or 0 for a general request.
 *                           For a variable product the chosen variation's ID is
 *                           stored here, so downstream consumers (admin list,
 *                           notifications, Pro quote-to-order conversion) see
 *                           exactly which variation was quoted.
 * @param string $name       Requester name.
 * @param string $email      Requester email.
 * @param mixed  $quantity   Requested quantity.
 * @param string $message    Free-text message.
 * @return int|WP_Error Insert ID on success.
 */
function jwonaq_store_quote_request( $product_id, $name, $email, $quantity, $message ) {
	global $wpdb;

	$product_id = jwonaq_id( $product_id );
	// Non-scalar input (e.g. jwonaq_email[]=x) must not reach jwonaq_sanitize_email(),
	// which fatals on arrays under PHP 8.
	$name     = is_scalar( $name ) ? jwonaq_sanitize_text( (string) $name ) : '';
	$email    = is_scalar( $email ) ? jwonaq_sanitize_email( (string) $email ) : '';
	// absint() silently rewrites malformed quantities (-5 -> 5, 2.9 -> 2,
	// '5abc' -> 5, '1e3' -> 1), recording a quantity the customer never
	// asked for. Accept only a plain non-negative integer (form string,
	// int, or integral float from API callers); anything else is rejected
	// by the range check below.
	if ( is_int( $quantity ) ) {
		$quantity = $quantity;
	} elseif ( is_float( $quantity ) && is_finite( $quantity ) && floor( $quantity ) === $quantity ) {
		$quantity = (int) $quantity;
	} elseif ( is_string( $quantity ) && 1 === preg_match( '/^\d+$/', trim( $quantity ) ) ) {
		$quantity = (int) trim( $quantity );
	} else {
		$quantity = 0;
	}
	$message  = is_scalar( $message ) ? jwonaq_sanitize_textarea( (string) $message ) : '';

	if ( '' === $name ) {
		return new WP_Error( 'jwonaq_bad_name', __( 'Please enter your name.', 'jwoncompany-account-pricing-quotes' ) );
	}
	if ( mb_strlen( $name ) > 190 || mb_strlen( $email ) > 190 ) {
		return new WP_Error( 'jwonaq_too_long', __( 'Your name or email is too long.', 'jwoncompany-account-pricing-quotes' ) );
	}
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'jwonaq_bad_email', __( 'Please enter a valid email address.', 'jwoncompany-account-pricing-quotes' ) );
	}
	if ( $quantity < 1 || $quantity > 100000 ) {
		return new WP_Error( 'jwonaq_bad_quantity', __( 'Please enter a quantity between 1 and 100,000.', 'jwoncompany-account-pricing-quotes' ) );
	}
	if ( mb_strlen( $message ) > 5000 ) {
		return new WP_Error( 'jwonaq_message_too_long', __( 'Your message is too long (5,000 characters maximum).', 'jwoncompany-account-pricing-quotes' ) );
	}
	if ( $product_id > 0 ) {
		$post_type = get_post_type( $product_id );
		$quotable  = 'publish' === get_post_status( $product_id )
			&& ( 'product' === $post_type
				// A variation is quotable when it and its parent product are
				// both published; the variation ID is what gets stored.
				|| ( 'product_variation' === $post_type
					&& 'product' === get_post_type( (int) wp_get_post_parent_id( $product_id ) )
					&& 'publish' === get_post_status( (int) wp_get_post_parent_id( $product_id ) ) ) );
		if ( ! $quotable ) {
			return new WP_Error( 'jwonaq_bad_product', __( 'The selected product could not be found.', 'jwoncompany-account-pricing-quotes' ) );
		}
	}

	$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom table.
		jwonaq_table_name(),
		array(
			'product_id'     => $product_id,
			'user_id'        => get_current_user_id(),
			'customer_name'  => $name,
			'customer_email' => $email,
			'quantity'       => $quantity,
			'message'        => $message,
			'status'         => 'new',
			'created_at'     => current_time( 'mysql' ),
		),
		array( '%d', '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
	);
	if ( ! $inserted ) {
		return new WP_Error( 'jwonaq_db', __( 'Your request could not be saved. Please try again.', 'jwoncompany-account-pricing-quotes' ) );
	}

	$request_id = (int) $wpdb->insert_id;
	jwonaq_send_notifications( $request_id, $product_id, $name, $email, $quantity, $message );
	return $request_id;
}

/**
 * Queue a request ID whose notification email failed, for the one-time
 * admin notice in jwonaq_admin_mail_failed_notice(). Queue every failed ID:
 * overwriting a single value would hide earlier failures when several
 * arrive before an admin visits. Both copies failing for one request
 * still yields a single notice (deduplicated).
 *
 * @param int $request_id Stored request ID.
 */
function jwonaq_flag_mail_failure( $request_id ) {
	$failed   = get_transient( 'jwonaq_admin_mail_failed' );
	$failed   = is_array( $failed ) ? $failed : ( false === $failed ? array() : array( $failed ) );
	$failed[] = jwonaq_id( $request_id );
	$failed   = array_values( array_unique( array_map( 'jwonaq_id', $failed ) ) );
	if ( count( $failed ) > 20 ) {
		// The queue keeps the newest 20; count what it drops so the
		// notice can say earlier failures existed instead of hiding them.
		$overflow = get_transient( 'jwonaq_admin_mail_failed_overflow' );
		$overflow = is_numeric( $overflow ) ? (int) $overflow : 0;
		if ( ! set_transient( 'jwonaq_admin_mail_failed_overflow', $overflow + count( $failed ) - 20, WEEK_IN_SECONDS ) ) {
			set_transient( 'jwonaq_admin_mail_failed_overflow', $overflow + count( $failed ) - 20, WEEK_IN_SECONDS );
		}
		$failed = array_slice( $failed, -20 );
	}
	// The queue is the only surface for a failed notification email, so
	// a one-time transient write failure must not lose the flag behind
	// a stored request: retry the write once.
	if ( ! set_transient( 'jwonaq_admin_mail_failed', $failed, WEEK_IN_SECONDS ) ) {
		set_transient( 'jwonaq_admin_mail_failed', $failed, WEEK_IN_SECONDS );
	}
}

/**
 * Email the store and the requester. Delivery depends on the site's mail
 * setup (see readme); the request is already stored before this runs.
 *
 * @param int    $request_id Stored request ID.
 * @param int    $product_id Product ID or 0.
 * @param string $name       Requester name.
 * @param string $email      Requester email.
 * @param int    $quantity   Quantity.
 * @param string $message    Message.
 */
function jwonaq_send_notifications( $request_id, $product_id, $name, $email, $quantity, $message ) {
	$settings    = jwonaq_get_settings();
	$admin_email = get_option( 'admin_email' );
	// wp_mail() accepts an array of recipients, so a corrupted
	// non-string admin_email must never be passed through as-is;
	// an invalid value skips the admin copy, not the customer's.
	$admin_to = ! empty( $settings['notify_email'] ) && is_email( $settings['notify_email'] )
		? $settings['notify_email']
		: ( is_string( $admin_email ) && is_email( $admin_email ) ? $admin_email : '' );
	$product    = $product_id > 0 ? jwonaq_product_display_name( $product_id ) : __( 'General request', 'jwoncompany-account-pricing-quotes' );
	$blog_name  = get_bloginfo( 'name' );
	$site       = wp_specialchars_decode( is_scalar( $blog_name ) ? (string) $blog_name : '', ENT_QUOTES );
	// Admin-only context: the product type (grouped/external/variable etc.)
	// tells the store whether this is a manual follow-up case. Empty for a
	// general request or a deleted product, so no type line is printed.
	// The customer email below deliberately does not include it.
	$type_label = $product_id > 0 ? jwonaq_product_type_label( $product_id ) : '';
	/* translators: %s: product type label */
	$type_line = '' !== $type_label ? sprintf( __( 'Product type: %s', 'jwoncompany-account-pricing-quotes' ), $type_label ) . "\n" : '';

	/* translators: 1: site name, 2: request ID */
	$admin_subject = sprintf( __( '[%1$s] New quote request #%2$d', 'jwoncompany-account-pricing-quotes' ), $site, $request_id );
	$admin_body    = sprintf(
		/* translators: 1: product, 2: product type line (may be empty), 3: name, 4: email, 5: quantity, 6: message */
		__( "Product: %1\$s\n%2\$sName: %3\$s\nEmail: %4\$s\nQuantity: %5\$d\n\n%6\$s", 'jwoncompany-account-pricing-quotes' ),
		$product,
		$type_line,
		$name,
		$email,
		$quantity,
		$message
	);
	// A failed (or unaddressable) admin notification must not vanish
	// silently: the request is stored, but the store would never know
	// to look. Flag it for a one-time admin notice (see below).
	if ( '' === $admin_to || ! wp_mail( $admin_to, $admin_subject, $admin_body, array( 'Reply-To: ' . $email ) ) ) {
		jwonaq_flag_mail_failure( $request_id );
	}

	/* translators: 1: site name, 2: request ID */
	$customer_subject = sprintf( __( '[%1$s] Your quote request #%2$d was received', 'jwoncompany-account-pricing-quotes' ), $site, $request_id );
	$customer_body    = sprintf(
		/* translators: 1: name, 2: product, 3: quantity */
		__( "Hello %1\$s,\n\nThank you. We received your quote request for %2\$s (quantity %3\$d) and will reply by email.", 'jwoncompany-account-pricing-quotes' ),
		$name,
		$product,
		$quantity
	);
	// Same for the customer's confirmation copy: if it fails, the store
	// should learn the requester never got an acknowledgement.
	if ( ! wp_mail( $email, $customer_subject, $customer_body ) ) {
		jwonaq_flag_mail_failure( $request_id );
	}
}

/**
 * Submission interval in seconds from the jwonaq_rate_limit_seconds filter.
 * A malformed filter return (array, non-numeric string, INF/NAN) falls
 * back to the 30-second default instead of silently disabling the limit
 * ((int) 'abc' is 0) or shrinking it to 1 second ((int) array is 1).
 * An explicit 0/false still disables it; values are capped at one day
 * so a huge return cannot lock visitors out indefinitely or overflow
 * the transient timeout.
 *
 * @return int Seconds, 0 when disabled.
 */
function jwonaq_rate_limit_seconds() {
	$raw = apply_filters( 'jwonaq_rate_limit_seconds', 30 );
	if ( false === $raw ) {
		return 0;
	}
	if ( ! is_numeric( $raw ) ) {
		return 30;
	}
	$value = (float) $raw;
	if ( ! is_finite( $value ) ) {
		return 30;
	}
	if ( $value <= 0 ) {
		return 0;
	}
	return $value >= DAY_IN_SECONDS ? DAY_IN_SECONDS : (int) $value;
}

/**
 * Handle a form submission (shared by the product form and the shortcode).
 * Checks nonce, honeypot and a per-visitor submission interval.
 *
 * @param int $product_id Product the form was rendered for.
 * @return int|WP_Error|null Null when this is not an Jwoncompany Account Pricing and Quotes submission.
 */
function jwonaq_handle_submission( $product_id ) {
	if ( ! isset( $_POST['jwonaq_submit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked below.
		return null;
	}
	$nonce = isset( $_POST['jwonaq_nonce'] ) ? jwonaq_sanitize_text( wp_unslash( $_POST['jwonaq_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'jwonaq_quote_' . jwonaq_id( $product_id ) ) ) {
		return new WP_Error( 'jwonaq_bad_nonce', __( 'Your session expired. Please reload the page and try again.', 'jwoncompany-account-pricing-quotes' ) );
	}
	// Honeypot: humans never see or fill this field.
	if ( ! empty( $_POST['jwonaq_website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked above.
		return new WP_Error( 'jwonaq_spam', __( 'Your request could not be sent.', 'jwoncompany-account-pricing-quotes' ) );
	}
	$interval = jwonaq_rate_limit_seconds();
	if ( $interval > 0 ) {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? jwonaq_sanitize_text( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'jwonaq_rl_' . md5( wp_hash( $ip ) );
		if ( get_transient( $key ) ) {
			return new WP_Error( 'jwonaq_rate_limited', __( 'Please wait a moment before sending another request.', 'jwoncompany-account-pricing-quotes' ) );
		}
	}
	// Variable products: the customer picks a variation in the quote form
	// and the variation ID is stored as the quote's product_id. A variation
	// that does not belong to this form's product is rejected, so a quote
	// can never silently point at a different product's variation.
	$variation_id = isset( $_POST['jwonaq_variation_id'] ) && is_scalar( $_POST['jwonaq_variation_id'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked above.
		? absint( wp_unslash( $_POST['jwonaq_variation_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$store_product_id = jwonaq_id( $product_id );
	$form_product     = ( $store_product_id > 0 && function_exists( 'wc_get_product' ) ) ? wc_get_product( $store_product_id ) : null;
	$variations       = jwonaq_quoteable_variations( $form_product );
	if ( ! empty( $variations ) ) {
		$valid_ids = array();
		foreach ( $variations as $variation ) {
			$valid_ids[] = $variation->get_id();
		}
		if ( ! in_array( $variation_id, $valid_ids, true ) ) {
			return new WP_Error( 'jwonaq_bad_variation', __( 'Please select a variation.', 'jwoncompany-account-pricing-quotes' ) );
		}
		$store_product_id = $variation_id;
	} elseif ( $variation_id > 0 ) {
		return new WP_Error( 'jwonaq_bad_variation', __( 'Please select a variation.', 'jwoncompany-account-pricing-quotes' ) );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce checked above.
	$result = jwonaq_store_quote_request(
		$store_product_id,
		isset( $_POST['jwonaq_name'] ) ? wp_unslash( $_POST['jwonaq_name'] ) : '',
		isset( $_POST['jwonaq_email'] ) ? wp_unslash( $_POST['jwonaq_email'] ) : '',
		isset( $_POST['jwonaq_qty'] ) ? wp_unslash( $_POST['jwonaq_qty'] ) : 1,
		isset( $_POST['jwonaq_message'] ) ? wp_unslash( $_POST['jwonaq_message'] ) : ''
	);
	// phpcs:enable
	if ( is_int( $result ) && $interval > 0 ) {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? jwonaq_sanitize_text( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$jwonaq_rl_key = 'jwonaq_rl_' . md5( wp_hash( $ip ) );
		if ( ! set_transient( $jwonaq_rl_key, 1, $interval ) ) {
			// A one-time transient write failure must not silently drop
			// the rate limit for this visitor; retry once.
			set_transient( $jwonaq_rl_key, 1, $interval );
		}
	}
	return $result;
}

/**
 * Render the quote form for a product (0 = general request).
 *
 * @param int $product_id Product ID or 0.
 * @return string HTML.
 */
function jwonaq_render_quote_form( $product_id ) {
	$product_id = jwonaq_id( $product_id );
	// A page can render several quote forms (product form plus a
	// shortcode, or the same shortcode twice). Only the form that was
	// actually submitted may process the POST: another product's form
	// would fail its nonce check and show a spurious "session expired"
	// error, and a second copy of the same form would store a duplicate
	// request (and duplicate emails) whenever the rate limit is off.
	// The submitted form identifies itself via jwonaq_form_product_id;
	// forms rendered before that field existed (stale page cache) fall
	// back to the previous behaviour. The nonce is part of the
	// once-only key so a genuinely different submission in the same
	// request is never swallowed.
	static $jwonaq_handled_submissions = array();
	$result = null;
	if ( isset( $_POST['jwonaq_submit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in jwonaq_handle_submission().
		$submitted_for = isset( $_POST['jwonaq_form_product_id'] ) && is_scalar( $_POST['jwonaq_form_product_id'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? jwonaq_id( wp_unslash( $_POST['jwonaq_form_product_id'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$submission_key = md5( ( isset( $_POST['jwonaq_nonce'] ) && is_scalar( $_POST['jwonaq_nonce'] ) ? (string) wp_unslash( $_POST['jwonaq_nonce'] ) : '' ) . '|' . $product_id ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ( null === $submitted_for || $submitted_for === $product_id ) && ! isset( $jwonaq_handled_submissions[ $submission_key ] ) ) {
			$jwonaq_handled_submissions[ $submission_key ] = true;
			$result = jwonaq_handle_submission( $product_id );
		}
	}
	$user       = wp_get_current_user();
	$name       = $user->exists() ? $user->display_name : '';
	$email      = $user->exists() ? $user->user_email : '';
	$qty        = '1';
	$message    = '';
	if ( is_wp_error( $result ) ) {
		// This form was submitted and rejected: give the visitor their
		// own input back instead of resetting the form, so a typo in
		// one field does not lose a long message. Values are only
		// ever echoed back escaped below; a successful submission
		// keeps the defaults (cleared form).
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- repopulation only; submission nonce checked in jwonaq_handle_submission().
		if ( isset( $_POST['jwonaq_name'] ) && is_scalar( $_POST['jwonaq_name'] ) ) {
			$name = jwonaq_sanitize_text( wp_unslash( $_POST['jwonaq_name'] ) );
		}
		if ( isset( $_POST['jwonaq_email'] ) && is_scalar( $_POST['jwonaq_email'] ) ) {
			$email = jwonaq_sanitize_text( wp_unslash( $_POST['jwonaq_email'] ) );
		}
		if ( isset( $_POST['jwonaq_qty'] ) && is_scalar( $_POST['jwonaq_qty'] ) && is_numeric( wp_unslash( $_POST['jwonaq_qty'] ) ) ) {
			$qty = (string) (int) wp_unslash( $_POST['jwonaq_qty'] );
		}
		if ( isset( $_POST['jwonaq_message'] ) && is_scalar( $_POST['jwonaq_message'] ) ) {
			$message = jwonaq_sanitize_textarea( wp_unslash( $_POST['jwonaq_message'] ) );
		}
		// phpcs:enable
	}
	$uid        = wp_unique_id( 'jwonaq-' );
	// Associate a field-specific error with its input (aria-invalid /
	// aria-describedby) so assistive tech announces it in context.
	$error_fields = array(
		'jwonaq_bad_name'         => 'name',
		'jwonaq_bad_email'        => 'email',
		'jwonaq_bad_quantity'     => 'qty',
		'jwonaq_bad_variation'    => 'variation',
		'jwonaq_message_too_long' => 'message',
	);
	$error_field  = ( is_wp_error( $result ) && isset( $error_fields[ $result->get_error_code() ] ) )
		? $error_fields[ $result->get_error_code() ] : '';
	// Variable products get a required variation picker (both the shortcode
	// form and the product-page form render through here). The submitted
	// choice is re-selected after a validation error; it is only ever
	// matched against this product's own variation IDs below.
	$form_product       = ( $product_id > 0 && function_exists( 'wc_get_product' ) ) ? wc_get_product( $product_id ) : null;
	$variations         = jwonaq_quoteable_variations( $form_product );
	$selected_variation = isset( $_POST['jwonaq_variation_id'] ) && is_scalar( $_POST['jwonaq_variation_id'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- preselect only; submission nonce is checked in jwonaq_handle_submission().
		? absint( wp_unslash( $_POST['jwonaq_variation_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$hide_price         = ! empty( jwonaq_get_settings()['hide_price'] );

	ob_start();
	if ( is_wp_error( $result ) ) {
		echo '<p class="jwonaq-error" role="alert" id="' . jwonaq_esc_attr( $uid ) . '-error">' . jwonaq_esc_html( $result->get_error_message() ) . '</p>';
	} elseif ( is_int( $result ) ) {
		/* translators: %d: request ID */
		echo '<p class="jwonaq-ok" role="status">' . jwonaq_esc_html( sprintf( __( 'Quote request #%d received. We will reply by email.', 'jwoncompany-account-pricing-quotes' ), $result ) ) . '</p>';
	}
	?>
	<form method="post" class="jwonaq-quote-form">
		<?php wp_nonce_field( 'jwonaq_quote_' . $product_id, 'jwonaq_nonce' ); ?>
		<input type="hidden" name="jwonaq_form_product_id" value="<?php echo jwonaq_esc_attr( $product_id ); ?>">
		<p class="jwonaq-required-legend"><?php echo jwonaq_esc_html( __( '* Required fields', 'jwoncompany-account-pricing-quotes' ) ); ?></p>
		<p>
			<label for="<?php echo jwonaq_esc_attr( $uid ); ?>-name"><?php echo jwonaq_esc_html( __( 'Name', 'jwoncompany-account-pricing-quotes' ) ); ?> <span class="required" aria-hidden="true">*</span></label><br>
			<input id="<?php echo jwonaq_esc_attr( $uid ); ?>-name" name="jwonaq_name" type="text" required maxlength="190" value="<?php echo jwonaq_esc_attr( $name ); ?>" autocomplete="name"<?php echo 'name' === $error_field ? ' aria-invalid="true" aria-describedby="' . jwonaq_esc_attr( $uid ) . '-error"' : ''; ?>>
		</p>
		<p>
			<label for="<?php echo jwonaq_esc_attr( $uid ); ?>-email"><?php echo jwonaq_esc_html( __( 'Email', 'jwoncompany-account-pricing-quotes' ) ); ?> <span class="required" aria-hidden="true">*</span></label><br>
			<input id="<?php echo jwonaq_esc_attr( $uid ); ?>-email" name="jwonaq_email" type="email" required maxlength="190" value="<?php echo jwonaq_esc_attr( $email ); ?>" autocomplete="email"<?php echo 'email' === $error_field ? ' aria-invalid="true" aria-describedby="' . jwonaq_esc_attr( $uid ) . '-error"' : ''; ?>>
		</p>
		<?php if ( ! empty( $variations ) ) : ?>
		<p>
			<label for="<?php echo jwonaq_esc_attr( $uid ); ?>-variation"><?php echo jwonaq_esc_html( __( 'Variation', 'jwoncompany-account-pricing-quotes' ) ); ?> <span class="required" aria-hidden="true">*</span></label><br>
			<select id="<?php echo jwonaq_esc_attr( $uid ); ?>-variation" name="jwonaq_variation_id" required<?php echo 'variation' === $error_field ? ' aria-invalid="true" aria-describedby="' . jwonaq_esc_attr( $uid ) . '-error"' : ''; ?>>
				<option value=""><?php echo jwonaq_esc_html( __( 'Select a variation', 'jwoncompany-account-pricing-quotes' ) ); ?></option>
				<?php foreach ( $variations as $variation ) : ?>
					<?php
					// WooCommerce's formatter is wc_get_formatted_variation();
					// there is no *_attributes() function, so the old call
					// always fell back to the full variation name. The name
					// itself is filterable (woocommerce_product_get_name)
					// and must be scalar before it reaches jwonaq_esc_html().
					$variation_label = function_exists( 'wc_get_formatted_variation' )
						? wc_get_formatted_variation( $variation, true ) : '';
					if ( ! is_scalar( $variation_label ) || '' === (string) $variation_label ) {
						$variation_name  = $variation->get_name();
						$variation_label = is_scalar( $variation_name ) ? (string) $variation_name : '';
					} else {
						$variation_label = (string) $variation_label;
					}
					// Show the price this account would pay (account discount
					// and any fixed price already apply via the price filters),
					// unless quote-only mode hides prices.
					$variation_price = $variation->get_price();
					if ( ! $hide_price ) {
						$variation_price_html = jwonaq_wc_price( $variation_price );
						if ( '' !== $variation_price_html ) {
							$variation_label .= ' — ' . html_entity_decode( wp_strip_all_tags( $variation_price_html ), ENT_QUOTES, 'UTF-8' );
						}
					}
					?>
					<option value="<?php echo jwonaq_esc_attr( $variation->get_id() ); ?>" <?php selected( $selected_variation, $variation->get_id() ); ?>><?php echo jwonaq_esc_html( $variation_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php endif; ?>
		<p>
			<label for="<?php echo jwonaq_esc_attr( $uid ); ?>-qty"><?php echo jwonaq_esc_html( __( 'Quantity', 'jwoncompany-account-pricing-quotes' ) ); ?> <span class="required" aria-hidden="true">*</span></label><br>
			<input id="<?php echo jwonaq_esc_attr( $uid ); ?>-qty" name="jwonaq_qty" type="number" min="1" max="100000" value="<?php echo jwonaq_esc_attr( $qty ); ?>" required<?php echo 'qty' === $error_field ? ' aria-invalid="true" aria-describedby="' . jwonaq_esc_attr( $uid ) . '-error"' : ''; ?>>
		</p>
		<p>
			<label for="<?php echo jwonaq_esc_attr( $uid ); ?>-message"><?php echo jwonaq_esc_html( __( 'Message', 'jwoncompany-account-pricing-quotes' ) ); ?></label><br>
			<textarea id="<?php echo jwonaq_esc_attr( $uid ); ?>-message" name="jwonaq_message" rows="4" maxlength="5000"<?php echo 'message' === $error_field ? ' aria-invalid="true" aria-describedby="' . jwonaq_esc_attr( $uid ) . '-error"' : ''; ?>><?php echo jwonaq_esc_html( $message ); ?></textarea>
		</p>
		<p class="jwonaq-honeypot" aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;">
			<label><?php echo jwonaq_esc_html( __( 'Leave this field empty', 'jwoncompany-account-pricing-quotes' ) ); ?>
				<input name="jwonaq_website" type="text" tabindex="-1" autocomplete="off">
			</label>
		</p>
		<p><button type="submit" name="jwonaq_submit" value="1" class="button alt jwonaq-submit"><?php echo jwonaq_esc_html( __( 'Request a quote', 'jwoncompany-account-pricing-quotes' ) ); ?></button></p>
	</form>
	<?php
	return ob_get_clean();
}

/** Shortcode: [jwonaq_quote_form] or [jwonaq_quote_form product_id="123"] */
add_shortcode(
	'jwonaq_quote_form',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'product_id' => 0 ), $atts, 'jwonaq_quote_form' );
		// The shortcode_atts_jwonaq_quote_form filter can return a non-array;
		// indexing it would warn/fatal instead of rendering the form.
		$atts = is_array( $atts ) ? $atts : array();
		return jwonaq_render_quote_form( jwonaq_id( isset( $atts['product_id'] ) ? $atts['product_id'] : 0 ) );
	}
);

/** Product-page button + form, at the configured position. */
add_action(
	'wp',
	function () {
		$settings = jwonaq_get_settings();
		$hooks    = array(
			'before_add_to_cart' => array( 'woocommerce_before_add_to_cart_form', 20 ),
			'after_add_to_cart'  => array( 'woocommerce_after_add_to_cart_form', 20 ),
			'after_summary'      => array( 'woocommerce_after_single_product_summary', 5 ),
		);
		$position = isset( $hooks[ $settings['button_position'] ] ) ? $settings['button_position'] : 'after_add_to_cart';
		$rendered = false;
		$render   = function () use ( &$rendered ) {
			global $product;
			if ( $rendered || ! $product || ! is_a( $product, 'WC_Product' ) ) {
				return;
			}
			$rendered = true;
			echo '<details class="jwonaq-quote-box"><summary class="button jwonaq-quote-button">'
				. jwonaq_esc_html( __( 'Request a quote', 'jwoncompany-account-pricing-quotes' ) )
				. '</summary>'
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- form HTML is escaped inside jwonaq_render_quote_form().
				. jwonaq_render_quote_form( $product->get_id() )
				. '</details>';
		};
		add_action( $hooks[ $position ][0], $render, $hooks[ $position ][1] );
		if ( 'after_summary' !== $position ) {
			// WooCommerce add-to-cart templates return early for products that
			// are not purchasable (quote-only mode, out of stock), so the
			// before/after form hooks may never fire. Fall back to after the
			// summary; the guard above prevents a duplicate when they do.
			add_action( 'woocommerce_after_single_product_summary', $render, 5 );
		}
	}
);

/* -------------------------------------------------------------------------
 * Admin: requests list, settings, per-user discount field
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_menu_page(
			__( 'Jwoncompany Account Pricing and Quotes', 'jwoncompany-account-pricing-quotes' ),
			__( 'Jwoncompany Account Pricing and Quotes', 'jwoncompany-account-pricing-quotes' ),
			'manage_woocommerce',
			'jwonaq-quotes',
			'jwonaq_render_requests_page',
			'dashicons-email-alt',
			56
		);
		add_submenu_page(
			'jwonaq-quotes',
			__( 'Account discounts', 'jwoncompany-account-pricing-quotes' ),
			__( 'Discounts', 'jwoncompany-account-pricing-quotes' ),
			'manage_woocommerce',
			'jwonaq-discounts',
			'jwonaq_render_discounts_page'
		);
		add_submenu_page(
			'jwonaq-quotes',
			__( 'Jwoncompany Account Pricing and Quotes Settings', 'jwoncompany-account-pricing-quotes' ),
			__( 'Settings', 'jwoncompany-account-pricing-quotes' ),
			'manage_woocommerce',
			'jwonaq-settings',
			'jwonaq_render_settings_page'
		);
	}
);

/*
 * Settings save capability: options.php requires manage_options by
 * default and does not honour register_setting()'s 'capability' arg,
 * so without this filter a shop manager (manage_woocommerce, no
 * manage_options) could open the Settings screen but every save died
 * with a 403 in options.php (endpoint audit 2026-12-18). The group
 * whitelist still limits the save to jwonaq_settings, and the sanitize
 * callback below still runs.
 */
/**
 * Whether a status change actually succeeded.
 *
 * @param string    $status  Requested status.
 * @param int|false $updated $wpdb->update() result (rows changed).
 * @return bool
 */
function jwonaq_status_update_succeeded( $status, $updated ) {
	return in_array( $status, array( 'new', 'replied', 'closed' ), true ) && false !== $updated;
}

/**
 * Change a request's status, reporting whether it really happened.
 * $wpdb->update() returns 0 both for a same-status no-op and when no
 * row matches the ID at all (stale list, already-deleted request),
 * so the current status is read first: a missing request is a
 * failure, never a "Status updated" success notice. A request in a
 * status outside the core set (e.g. a Pro-managed accepted/expired
 * quote sharing this table) is also refused here: the core screen
 * must not bypass the checked transitions that govern those states,
 * so accepted/expired can never be forced back to new/replied/closed
 * from the free list. The write is compare-and-swap on the status
 * just read, so a concurrent change is a failure, not an overwrite.
 *
 * @param int    $request_id Request ID.
 * @param string $status     New status.
 * @return bool
 */
function jwonaq_update_request_status( $request_id, $status ) {
	global $wpdb;
	$request_id = jwonaq_id( $request_id );
	if ( $request_id < 1 || ! in_array( $status, array( 'new', 'replied', 'closed' ), true ) ) {
		return false;
	}
	$table = jwonaq_table_name();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom table, prepared value.
	$current = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM $table WHERE id = %d", $request_id ) );
	if ( ! in_array( $current, array( 'new', 'replied', 'closed' ), true ) ) {
		return false;
	}
	$updated = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		$table,
		array( 'status' => $status ),
		array(
			'id'     => $request_id,
			'status' => $current,
		),
		array( '%s' ),
		array( '%d', '%s' )
	);
	if ( 0 === $updated && $status !== $current ) {
		// The row changed (or vanished) between the read and the
		// write; only a same-status no-op may report success on 0.
		return false;
	}
	return jwonaq_status_update_succeeded( $status, $updated );
}

add_filter(
	'option_page_capability_jwonaq_settings_group',
	function () {
		return 'manage_woocommerce';
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'jwonaq_settings_group',
			'jwonaq_settings',
			array(
				'sanitize_callback' => 'jwonaq_sanitize_settings',
				'capability'        => 'manage_woocommerce',
			)
		);
		// Status changes from the requests list.
		if ( isset( $_POST['jwonaq_update_status'], $_POST['jwonaq_request_id'], $_POST['jwonaq_status'] ) ) {
			if ( ! current_user_can( 'manage_woocommerce' ) ) {
				wp_die( jwonaq_esc_html( __( 'You do not have permission to do this.', 'jwoncompany-account-pricing-quotes' ) ) );
			}
			check_admin_referer( 'jwonaq_update_status' );
			$status = is_scalar( $_POST['jwonaq_status'] ) ? jwonaq_sanitize_key( wp_unslash( $_POST['jwonaq_status'] ) ) : '';
			// Never claim success for an invalid status, a failed write,
			// or a request ID that no longer exists.
			$done   = jwonaq_update_request_status( is_scalar( $_POST['jwonaq_request_id'] ) ? absint( wp_unslash( $_POST['jwonaq_request_id'] ) ) : 0, $status );
			$notice = $done ? 'jwonaq_updated=1' : 'jwonaq_update_failed=1';
			wp_safe_redirect( jwonaq_admin_url( 'admin.php?page=jwonaq-quotes&' . $notice ) );
			exit;
		}
	}
);

/**
 * Sanitize settings.
 *
 * @param mixed $input Raw settings.
 * @return array
 */
function jwonaq_sanitize_settings( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$position = isset( $input['button_position'] ) && is_scalar( $input['button_position'] ) ? jwonaq_sanitize_key( $input['button_position'] ) : 'after_add_to_cart';
	if ( ! in_array( $position, array( 'before_add_to_cart', 'after_add_to_cart', 'after_summary' ), true ) ) {
		$position = 'after_add_to_cart';
	}
	$email = isset( $input['notify_email'] ) && is_scalar( $input['notify_email'] ) ? jwonaq_sanitize_email( (string) $input['notify_email'] ) : '';
	return array(
		'button_position'          => $position,
		'notify_email'             => is_email( $email ) ? $email : '',
		'hide_price'               => empty( $input['hide_price'] ) ? 0 : 1,
		'delete_data_on_uninstall' => empty( $input['delete_data_on_uninstall'] ) ? 0 : 1,
	);
}

/** Requests list page. */
function jwonaq_render_requests_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( jwonaq_esc_html( __( 'You do not have permission to view this page.', 'jwoncompany-account-pricing-quotes' ) ) );
	}
	global $wpdb;
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filter.
	$filter = isset( $_GET['jwonaq_status_filter'] ) && is_scalar( $_GET['jwonaq_status_filter'] ) ? jwonaq_sanitize_key( wp_unslash( $_GET['jwonaq_status_filter'] ) ) : '';
	// phpcs:enable
	$table = jwonaq_table_name();
	$wpdb->last_error = '';
	if ( in_array( $filter, array( 'new', 'replied', 'closed' ), true ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom table, prepared value.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE status = %s ORDER BY id DESC LIMIT 101", $filter ) );
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom table.
		$rows = $wpdb->get_results( "SELECT * FROM $table ORDER BY id DESC LIMIT 101" );
	}
	// On a database error get_results() returns null (MySQL) or an empty
	// array with last_error set (some drop-ins); either would otherwise
	// render as a false "No quote requests yet." empty list.
	$jwonaq_load_failed = ! is_array( $rows ) || '' !== $wpdb->last_error;
	if ( $jwonaq_load_failed ) {
		$rows = array();
	}
	// Fetch one extra row so truncation is detected exactly: exactly 100
	// requests show no notice, 101 or more show it and display 100.
	$jwonaq_truncated = count( (array) $rows ) > 100;
	if ( $jwonaq_truncated ) {
		$rows = array_slice( $rows, 0, 100 );
	}
	$statuses = array(
		'new'     => __( 'New', 'jwoncompany-account-pricing-quotes' ),
		'replied' => __( 'Replied', 'jwoncompany-account-pricing-quotes' ),
		'closed'  => __( 'Closed', 'jwoncompany-account-pricing-quotes' ),
	);
	// Fetched once for the whole list; each row loads its product once and
	// derives both the display name and the type label from that object.
	$jwonaq_product_types = function_exists( 'wc_get_product_types' ) ? wc_get_product_types() : array();
	?>
	<div class="wrap">
		<h1><?php echo jwonaq_esc_html( __( 'Quote requests', 'jwoncompany-account-pricing-quotes' ) ); ?></h1>
		<?php if ( isset( $_GET['jwonaq_updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php echo jwonaq_esc_html( __( 'Status updated.', 'jwoncompany-account-pricing-quotes' ) ); ?></p></div>
		<?php endif; ?>
		<?php if ( isset( $_GET['jwonaq_update_failed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-error is-dismissible"><p><?php echo jwonaq_esc_html( __( 'Status could not be updated. Please try again.', 'jwoncompany-account-pricing-quotes' ) ); ?></p></div>
		<?php endif; ?>
		<?php if ( $jwonaq_load_failed ) : ?>
			<div class="notice notice-error"><p><?php echo jwonaq_esc_html( __( 'Quote requests could not be loaded from the database. Please try again later.', 'jwoncompany-account-pricing-quotes' ) ); ?></p></div>
		<?php endif; ?>
		<?php if ( $jwonaq_truncated ) : ?>
			<div class="notice notice-warning"><p><?php echo jwonaq_esc_html( __( 'Showing the most recent 100 quote requests. Older requests are not shown here; use the status filter to narrow the list.', 'jwoncompany-account-pricing-quotes' ) ); ?></p></div>
		<?php endif; ?>
		<form method="get">
			<input type="hidden" name="page" value="jwonaq-quotes">
			<label for="jwonaq-status-filter"><?php echo jwonaq_esc_html( __( 'Status', 'jwoncompany-account-pricing-quotes' ) ); ?></label>
			<select id="jwonaq-status-filter" name="jwonaq_status_filter">
				<option value=""><?php echo jwonaq_esc_html( __( 'All', 'jwoncompany-account-pricing-quotes' ) ); ?></option>
				<?php foreach ( $statuses as $value => $label ) : ?>
					<option value="<?php echo jwonaq_esc_attr( $value ); ?>" <?php selected( $filter, $value ); ?>><?php echo jwonaq_esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php echo jwonaq_esc_html( __( 'Filter', 'jwoncompany-account-pricing-quotes' ) ); ?></button>
		</form>
		<table class="widefat striped">
			<thead><tr>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'ID', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Date', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Product', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Name', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Email', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Qty', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Message', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Status', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( empty( $rows ) && ! $jwonaq_load_failed ) : ?>
				<tr><td colspan="8"><?php echo jwonaq_esc_html( __( 'No quote requests yet.', 'jwoncompany-account-pricing-quotes' ) ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo jwonaq_esc_html( $row->id ); ?></td>
					<td><?php echo jwonaq_esc_html( $row->created_at ); ?></td>
					<td>
						<?php
						// One product load per row, shared by the name and
						// the type label below. Null means WooCommerce is
						// not loaded, so the helpers keep their fallbacks.
						$jwonaq_product = ( $row->product_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( (int) $row->product_id ) : null;
						echo jwonaq_esc_html( $row->product_id ? jwonaq_product_display_name( (int) $row->product_id, $jwonaq_product ) : __( 'General', 'jwoncompany-account-pricing-quotes' ) );
						// Neutral second line (no warning styling): grouped /
						// external / variable quotes are legitimate manual
						// follow-up cases for core-only stores. Omitted for
						// general requests and deleted products.
						$jwonaq_type_label = $row->product_id ? jwonaq_product_type_label( (int) $row->product_id, $jwonaq_product, $jwonaq_product_types ) : '';
						if ( '' !== $jwonaq_type_label ) {
							/* translators: %s: product type label */
							echo '<br><span class="description">' . jwonaq_esc_html( sprintf( __( 'Product type: %s', 'jwoncompany-account-pricing-quotes' ), $jwonaq_type_label ) ) . '</span>';
						}
						?>
					</td>
					<td><?php echo jwonaq_esc_html( $row->customer_name ); ?></td>
					<td><a href="<?php echo jwonaq_esc_url( 'mailto:' . $row->customer_email ); ?>"><?php echo jwonaq_esc_html( $row->customer_email ); ?></a></td>
					<td><?php echo jwonaq_esc_html( $row->quantity ); ?></td>
					<td><?php echo jwonaq_esc_html( $row->message ); ?></td>
					<td>
						<form method="post">
							<?php wp_nonce_field( 'jwonaq_update_status' ); ?>
							<input type="hidden" name="jwonaq_request_id" value="<?php echo jwonaq_esc_attr( $row->id ); ?>">
							<?php
							// A status outside the core set is managed elsewhere
							// (e.g. Pro accepted/expired) and jwonaq_update_request_status()
							// refuses it, so disable the form instead of offering a
							// save that bypasses those checked transitions.
							$jwonaq_core_status = isset( $statuses[ $row->status ] );
							?>
							<select name="jwonaq_status" <?php disabled( ! $jwonaq_core_status ); ?> aria-label="<?php echo jwonaq_esc_attr( sprintf( '%s #%d', __( 'Status', 'jwoncompany-account-pricing-quotes' ), $row->id ) ); ?>">
								<?php if ( ! $jwonaq_core_status ) : ?>
									<option value="<?php echo jwonaq_esc_attr( $row->status ); ?>" selected><?php echo jwonaq_esc_html( $row->status ); ?></option>
								<?php endif; ?>
								<?php foreach ( $statuses as $value => $label ) : ?>
									<option value="<?php echo jwonaq_esc_attr( $value ); ?>" <?php selected( $row->status, $value ); ?>><?php echo jwonaq_esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<button type="submit" class="button" name="jwonaq_update_status" value="1" <?php disabled( ! $jwonaq_core_status ); ?> aria-label="<?php echo jwonaq_esc_attr( sprintf( '%s #%d', __( 'Save', 'jwoncompany-account-pricing-quotes' ), $row->id ) ); ?>"><?php echo jwonaq_esc_html( __( 'Save', 'jwoncompany-account-pricing-quotes' ) ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/** Settings page. */
function jwonaq_render_settings_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( jwonaq_esc_html( __( 'You do not have permission to view this page.', 'jwoncompany-account-pricing-quotes' ) ) );
	}
	$settings    = jwonaq_get_settings();
	$admin_email = get_option( 'admin_email' );
	?>
	<div class="wrap">
		<h1><?php echo jwonaq_esc_html( __( 'Jwoncompany Account Pricing and Quotes Settings', 'jwoncompany-account-pricing-quotes' ) ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'jwonaq_settings_group' ); ?>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="jwonaq-button-position"><?php echo jwonaq_esc_html( __( 'Quote button position', 'jwoncompany-account-pricing-quotes' ) ); ?></label></th>
					<td>
						<select id="jwonaq-button-position" name="jwonaq_settings[button_position]">
							<option value="before_add_to_cart" <?php selected( $settings['button_position'], 'before_add_to_cart' ); ?>><?php echo jwonaq_esc_html( __( 'Before add-to-cart form', 'jwoncompany-account-pricing-quotes' ) ); ?></option>
							<option value="after_add_to_cart" <?php selected( $settings['button_position'], 'after_add_to_cart' ); ?>><?php echo jwonaq_esc_html( __( 'After add-to-cart form', 'jwoncompany-account-pricing-quotes' ) ); ?></option>
							<option value="after_summary" <?php selected( $settings['button_position'], 'after_summary' ); ?>><?php echo jwonaq_esc_html( __( 'After product summary', 'jwoncompany-account-pricing-quotes' ) ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="jwonaq-notify-email"><?php echo jwonaq_esc_html( __( 'Notification email', 'jwoncompany-account-pricing-quotes' ) ); ?></label></th>
					<td>
						<input id="jwonaq-notify-email" name="jwonaq_settings[notify_email]" type="email" class="regular-text"
							value="<?php echo jwonaq_esc_attr( $settings['notify_email'] ); ?>"
							placeholder="<?php echo jwonaq_esc_attr( is_scalar( $admin_email ) ? (string) $admin_email : '' ); ?>" aria-describedby="jwonaq-notify-email-description">
						<p class="description" id="jwonaq-notify-email-description"><?php echo jwonaq_esc_html( __( 'Leave empty to use the site admin email.', 'jwoncompany-account-pricing-quotes' ) ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo jwonaq_esc_html( __( 'Quote-only mode', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
					<td><label><input name="jwonaq_settings[hide_price]" type="checkbox" value="1" <?php checked( $settings['hide_price'], 1 ); ?>>
						<?php echo jwonaq_esc_html( __( 'Hide prices and disable purchasing (customers request a quote instead)', 'jwoncompany-account-pricing-quotes' ) ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php echo jwonaq_esc_html( __( 'Uninstall', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
					<td><label><input name="jwonaq_settings[delete_data_on_uninstall]" type="checkbox" value="1" <?php checked( $settings['delete_data_on_uninstall'], 1 ); ?>>
						<?php echo jwonaq_esc_html( __( 'Delete quote requests and settings when the plugin is uninstalled (default: keep them)', 'jwoncompany-account-pricing-quotes' ) ); ?></label></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<p><?php echo jwonaq_esc_html( __( 'Per-account discounts: use the Discounts screen under Jwoncompany Account Pricing and Quotes, or edit a user profile and set "Jwoncompany Account Pricing and Quotes discount (%)". Guests and users without a discount always see the regular price.', 'jwoncompany-account-pricing-quotes' ) ); ?></p>
	</div>
	<?php
}

/**
 * Set (or clear, with 0) an account's discount percent for this site.
 *
 * This is the write path behind the Discounts screen. It exists because
 * the profile-screen field below is unreachable for multisite site
 * admins, who cannot edit other users' profiles; this screen only needs
 * manage_woocommerce on this site. The value is stored under
 * jwonaq_discount_meta_key(), so on multisite it stays scoped to this site.
 * Site membership is not required for the target account: a logged-in
 * network account that is not a member of this site can still buy here
 * (WordPress default), and its discount is this site's own setting.
 * Unlike the profile field, which clamps, out-of-range input is rejected
 * here so a typo cannot silently become a 90% discount.
 *
 * @param mixed $user_ref User ID (int or numeric string) or email address.
 * @param mixed $pct      Discount percent, 0-90; 0 clears the discount.
 * @return int|WP_Error Target user ID on success.
 */
function jwonaq_set_account_discount( $user_ref, $pct ) {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return new WP_Error( 'jwonaq_discount_no_permission', __( 'You do not have permission to do this.', 'jwoncompany-account-pricing-quotes' ) );
	}
	$user = false;
	if ( is_int( $user_ref ) || ( is_string( $user_ref ) && ctype_digit( trim( $user_ref ) ) ) ) {
		$user = get_userdata( (int) $user_ref );
	} elseif ( is_string( $user_ref ) && is_email( trim( $user_ref ) ) ) {
		$user = get_user_by( 'email', trim( $user_ref ) );
	}
	if ( ! $user ) {
		return new WP_Error( 'jwonaq_discount_no_user', __( 'No account found for that user ID or email address.', 'jwoncompany-account-pricing-quotes' ) );
	}
	if ( ! is_scalar( $pct ) || is_bool( $pct ) || ! is_numeric( trim( (string) $pct ) ) ) {
		return new WP_Error( 'jwonaq_discount_bad_percent', __( 'Discount must be a number between 0 and 90.', 'jwoncompany-account-pricing-quotes' ) );
	}
	$pct = (float) trim( (string) $pct );
	if ( $pct < 0 || $pct > 90 ) {
		return new WP_Error( 'jwonaq_discount_bad_percent', __( 'Discount must be a number between 0 and 90.', 'jwoncompany-account-pricing-quotes' ) );
	}
	// update_user_meta() also returns false when the stored value already
	// matches, so verify by reading the site key back instead of trusting
	// the write return: a blocked or failed write must not report success
	// on the Discounts screen. A one-time write failure is retried once
	// before the save is reported as failed.
	$saved = false;
	for ( $attempt = 0; $attempt < 2 && ! $saved; $attempt++ ) {
		if ( $pct > 0 ) {
			update_user_meta( $user->ID, jwonaq_discount_meta_key(), $pct );
		} else {
			delete_user_meta( $user->ID, jwonaq_discount_meta_key() );
		}
		$stored = get_user_meta( $user->ID, jwonaq_discount_meta_key(), true );
		$saved  = $pct > 0
			? is_numeric( $stored ) && abs( (float) $stored - $pct ) < 0.000001
			: '' === $stored || null === $stored;
	}
	if ( ! $saved ) {
		return new WP_Error( 'jwonaq_discount_save_failed', __( 'The discount could not be saved.', 'jwoncompany-account-pricing-quotes' ) );
	}
	if ( is_multisite() && is_main_site() && ! jwonaq_delete_legacy_discount_meta( $user->ID ) ) {
		// Same legacy-key cleanup as the profile field: the site-scoped
		// value now governs the main site (see jwonaq_get_account_discount_meta).
		// If the legacy row survives, a cleared discount would resurrect
		// through the read fallback, so surface it instead of success.
		return new WP_Error( 'jwonaq_discount_save_failed', __( 'The discount could not be saved.', 'jwoncompany-account-pricing-quotes' ) );
	}
	return (int) $user->ID;
}

/**
 * Notice text for a Discounts-screen error code. Redirects carry only the
 * WP_Error code, so notices map it back to a fixed message here instead
 * of echoing request input.
 *
 * @param string $code Error code from jwonaq_set_account_discount().
 * @return string
 */
function jwonaq_discount_admin_error_message( $code ) {
	$messages = array(
		'jwonaq_discount_no_user'     => __( 'No account found for that user ID or email address.', 'jwoncompany-account-pricing-quotes' ),
		'jwonaq_discount_bad_percent' => __( 'Discount must be a number between 0 and 90.', 'jwoncompany-account-pricing-quotes' ),
	);
	return isset( $messages[ $code ] ) ? $messages[ $code ] : __( 'The discount could not be saved.', 'jwoncompany-account-pricing-quotes' );
}

add_action(
	'admin_init',
	function () {
		if ( ! isset( $_POST['jwonaq_discount_save'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( jwonaq_esc_html( __( 'You do not have permission to do this.', 'jwoncompany-account-pricing-quotes' ) ) );
		}
		check_admin_referer( 'jwonaq_discount_save' );
		// Non-scalar input collapses to '' and is rejected by the setter
		// instead of casting to a number (an array would cast to 1.0 and
		// store a 1% discount).
		$user_ref = isset( $_POST['jwonaq_discount_user_ref'] ) && is_scalar( $_POST['jwonaq_discount_user_ref'] ) ? jwonaq_sanitize_text( wp_unslash( $_POST['jwonaq_discount_user_ref'] ) ) : '';
		$pct      = isset( $_POST['jwonaq_discount_pct'] ) && is_scalar( $_POST['jwonaq_discount_pct'] ) ? jwonaq_sanitize_text( wp_unslash( $_POST['jwonaq_discount_pct'] ) ) : '';
		$result   = jwonaq_set_account_discount( $user_ref, $pct );
		$args     = is_wp_error( $result )
			? array( 'jwonaq_error' => $result->get_error_code() )
			: array( 'jwonaq_updated' => $result );
		wp_safe_redirect( add_query_arg( $args, jwonaq_admin_url( 'admin.php?page=jwonaq-discounts' ) ) );
		exit;
	}
);

/** Account discounts page. */
function jwonaq_render_discounts_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( jwonaq_esc_html( __( 'You do not have permission to view this page.', 'jwoncompany-account-pricing-quotes' ) ) );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only notice and form prefill.
	$error_code = isset( $_GET['jwonaq_error'] ) && is_scalar( $_GET['jwonaq_error'] ) ? jwonaq_sanitize_key( wp_unslash( $_GET['jwonaq_error'] ) ) : '';
	$updated_id = isset( $_GET['jwonaq_updated'] ) && is_scalar( $_GET['jwonaq_updated'] ) ? absint( wp_unslash( $_GET['jwonaq_updated'] ) ) : 0;
	// phpcs:enable
	$updated_user = $updated_id ? get_userdata( $updated_id ) : false;
	$prefill_ref  = $updated_user ? $updated_user->user_email : '';
	$prefill_raw  = $updated_user ? jwonaq_get_account_discount_meta( $updated_user->ID ) : '';
	$prefill_pct  = is_scalar( $prefill_raw ) ? $prefill_raw : '';
	// Existing discounts on this site. On the multisite main site, also
	// list accounts still carrying only the legacy network-global value,
	// which the main site inherits (jwonaq_get_account_discount_meta).
	$meta_query = array(
		array(
			'key'     => jwonaq_discount_meta_key(),
			'compare' => 'EXISTS',
		),
	);
	if ( is_multisite() && is_main_site() ) {
		$meta_query['relation'] = 'OR';
		$meta_query[]           = array(
			'key'     => 'jwonaq_discount_percent',
			'compare' => 'EXISTS',
		);
	}
	$discounted = get_users(
		array(
			// blog_id 0 drops the site-membership filter WP_User_Query adds
			// on multisite: the setter above deliberately allows discounting
			// a network account that is not a member of this site, and such
			// an account must still appear in this list. The site-scoped
			// meta key keeps the list to this site's discounts.
			'blog_id'    => 0,
			// Fetch one extra row so truncation past the 200-row display
			// cap is detected and announced instead of silently cut.
			'number'     => 201,
			'orderby'    => 'ID',
			'meta_query' => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin list, capped at 200 accounts.
		)
	);
	// users_pre_query can short-circuit get_users() with a non-array (or
	// non-user entries); count()/foreach on it would fatal/warn here.
	$discounted          = is_array( $discounted ) ? array_values(
		array_filter(
			$discounted,
			function ( $account ) {
				return is_object( $account ) && isset( $account->ID ) && (int) $account->ID > 0;
			}
		)
	) : array();
	$discounts_truncated = count( $discounted ) > 200;
	if ( $discounts_truncated ) {
		$discounted = array_slice( $discounted, 0, 200 );
	}
	?>
	<div class="wrap">
		<h1><?php echo jwonaq_esc_html( __( 'Account discounts', 'jwoncompany-account-pricing-quotes' ) ); ?></h1>
		<p id="jwonaq-discount-help"><?php echo jwonaq_esc_html( __( 'Enter a user ID or email address and a discount percentage (0-90) for this site. 0 removes the discount. Guests and accounts without a discount always see the regular price.', 'jwoncompany-account-pricing-quotes' ) ); ?></p>
		<?php if ( '' !== $error_code ) : ?>
			<div class="notice notice-error is-dismissible"><p><?php echo jwonaq_esc_html( jwonaq_discount_admin_error_message( $error_code ) ); ?></p></div>
		<?php elseif ( $updated_user ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo jwonaq_esc_html( __( 'Saved.', 'jwoncompany-account-pricing-quotes' ) ); ?></p></div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'jwonaq_discount_save' ); ?>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="jwonaq-discount-user-ref"><?php echo jwonaq_esc_html( __( 'User ID or email', 'jwoncompany-account-pricing-quotes' ) ); ?> <span class="required" aria-hidden="true">*</span></label></th>
					<td><input id="jwonaq-discount-user-ref" name="jwonaq_discount_user_ref" type="text" class="regular-text" required
						value="<?php echo jwonaq_esc_attr( $prefill_ref ); ?>" aria-describedby="jwonaq-discount-help"></td>
				</tr>
				<tr>
					<th scope="row"><label for="jwonaq-discount-pct"><?php echo jwonaq_esc_html( __( 'Jwoncompany Account Pricing and Quotes discount (%)', 'jwoncompany-account-pricing-quotes' ) ); ?> <span class="required" aria-hidden="true">*</span></label></th>
					<td><input id="jwonaq-discount-pct" name="jwonaq_discount_pct" type="number" min="0" max="90" step="0.01" required
						value="<?php echo jwonaq_esc_attr( '' === $prefill_pct ? '' : $prefill_pct ); ?>" aria-describedby="jwonaq-discount-help"></td>
				</tr>
			</table>
			<button type="submit" class="button button-primary" name="jwonaq_discount_save" value="1"><?php echo jwonaq_esc_html( __( 'Save', 'jwoncompany-account-pricing-quotes' ) ); ?></button>
		</form>
		<h2><?php echo jwonaq_esc_html( __( 'Current discounts', 'jwoncompany-account-pricing-quotes' ) ); ?></h2>
		<?php if ( $discounts_truncated ) : ?>
			<div class="notice notice-warning"><p><?php echo jwonaq_esc_html( __( 'Showing the first 200 discounted accounts. More accounts have discounts on this site; use the form above to view or change a specific account.', 'jwoncompany-account-pricing-quotes' ) ); ?></p></div>
		<?php endif; ?>
		<table class="widefat striped">
			<thead><tr>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Account', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Email', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
				<th scope="col"><?php echo jwonaq_esc_html( __( 'Jwoncompany Account Pricing and Quotes discount (%)', 'jwoncompany-account-pricing-quotes' ) ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( empty( $discounted ) ) : ?>
				<tr><td colspan="3"><?php echo jwonaq_esc_html( __( 'No account discounts yet.', 'jwoncompany-account-pricing-quotes' ) ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $discounted as $account ) : ?>
				<tr>
					<td><?php echo jwonaq_esc_html( $account->user_login . ' (#' . $account->ID . ')' ); ?></td>
					<td><?php echo jwonaq_esc_html( $account->user_email ); ?></td>
					<td><?php echo jwonaq_esc_html( jwonaq_format_number( jwonaq_valid_discount_percent( jwonaq_get_account_discount_meta( $account->ID ) ), 2 ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/** Per-user discount field on the profile screen (shop managers / admins). */
add_action(
	'show_user_profile',
	'jwonaq_render_user_discount_field'
);
add_action(
	'edit_user_profile',
	'jwonaq_render_user_discount_field'
);

/**
 * Render the discount field.
 *
 * @param WP_User $user Profile being edited.
 */
function jwonaq_render_user_discount_field( $user ) {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$raw_value = jwonaq_get_account_discount_meta( $user->ID );
	$value     = is_scalar( $raw_value ) ? $raw_value : '';
	?>
	<h2><?php echo jwonaq_esc_html( __( 'Jwoncompany Account Pricing and Quotes', 'jwoncompany-account-pricing-quotes' ) ); ?></h2>
	<table class="form-table">
		<tr>
			<th scope="row"><label for="jwonaq-discount-percent"><?php echo jwonaq_esc_html( __( 'Jwoncompany Account Pricing and Quotes discount (%)', 'jwoncompany-account-pricing-quotes' ) ); ?></label></th>
			<td>
				<input id="jwonaq-discount-percent" name="jwonaq_discount_percent" type="number" min="0" max="90" step="0.01"
					value="<?php echo jwonaq_esc_attr( '' === $value ? '0' : $value ); ?>" aria-describedby="jwonaq-discount-percent-description">
				<p class="description" id="jwonaq-discount-percent-description"><?php echo jwonaq_esc_html( __( '0-90. Applied to every product and variation price for this account only, except external/affiliate products, which are sold on another site. 0 means regular prices.', 'jwoncompany-account-pricing-quotes' ) ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}

add_action(
	'personal_options_update',
	'jwonaq_save_user_discount_field'
);
add_action(
	'edit_user_profile_update',
	'jwonaq_save_user_discount_field'
);

/**
 * Save the discount field. WordPress has already verified the profile nonce
 * before these hooks fire; we additionally require shop-management rights so
 * a customer cannot give themselves a discount.
 *
 * @param int $user_id Profile being saved.
 */
function jwonaq_save_user_discount_field( $user_id ) {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['jwonaq_discount_percent'] ) || ! is_scalar( $_POST['jwonaq_discount_percent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- core profile nonce verified before this hook.
		return;
	}
	$raw = trim( (string) wp_unslash( $_POST['jwonaq_discount_percent'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	// Finite numbers clamp to 0-90 as before, but non-numeric input must
	// not silently clear an existing discount ('abc' casts to 0) and
	// '1e999' must not clamp INF down to a stored 90% discount.
	if ( ! is_numeric( $raw ) || ! is_finite( (float) $raw ) ) {
		return;
	}
	$pct = max( 0, min( 90, (float) $raw ) );
	// WordPress shows its generic "Profile updated." notice regardless of
	// this field, so verify by reading the site key back (as in
	// jwonaq_set_account_discount()) and flag a blocked/failed write for an
	// admin notice on the next screen instead of silently keeping the
	// old discount behind a success message. A one-time write failure
	// is retried once before the failure notice is raised.
	$saved = false;
	for ( $attempt = 0; $attempt < 2 && ! $saved; $attempt++ ) {
		if ( $pct > 0 ) {
			update_user_meta( $user_id, jwonaq_discount_meta_key(), $pct );
		} else {
			delete_user_meta( $user_id, jwonaq_discount_meta_key() );
		}
		$stored = get_user_meta( $user_id, jwonaq_discount_meta_key(), true );
		$saved  = $pct > 0
			? is_numeric( $stored ) && abs( (float) $stored - $pct ) < 0.000001
			: '' === $stored || null === $stored;
	}
	if ( ! $saved ) {
		if ( ! set_transient( 'jwonaq_discount_save_failed_' . get_current_user_id(), 1, 5 * MINUTE_IN_SECONDS ) ) {
			// A one-time transient write failure must not silently lose
			// the only signal that this discount save failed; retry once.
			set_transient( 'jwonaq_discount_save_failed_' . get_current_user_id(), 1, 5 * MINUTE_IN_SECONDS );
		}
		return;
	}
	if ( is_multisite() && is_main_site() && ! jwonaq_delete_legacy_discount_meta( $user_id ) ) {
		// The site-scoped value now governs the main site; drop the legacy
		// network-global key so clearing the discount cannot resurrect it
		// through the main-site read fallback (jwonaq_get_account_discount_meta).
		// A surviving legacy row is flagged like a failed write above.
		if ( ! set_transient( 'jwonaq_discount_save_failed_' . get_current_user_id(), 1, 5 * MINUTE_IN_SECONDS ) ) {
			// A one-time transient write failure must not silently lose
			// the only signal that this discount save failed; retry once.
			set_transient( 'jwonaq_discount_save_failed_' . get_current_user_id(), 1, 5 * MINUTE_IN_SECONDS );
		}
	}
}

/**
 * Surface a profile-field discount save failure flagged by
 * jwonaq_save_user_discount_field(). Shown once to the admin who saved.
 */
function jwonaq_discount_save_failed_notice() {
	$key = 'jwonaq_discount_save_failed_' . get_current_user_id();
	if ( ! get_transient( $key ) ) {
		return;
	}
	// The flag exists, so a false return is a failed delete, not an
	// absent transient: retry once or the notice repeats on every
	// admin page until the flag expires.
	if ( ! delete_transient( $key ) ) {
		delete_transient( $key );
	}
	echo '<div class="notice notice-error is-dismissible"><p>' . jwonaq_esc_html( __( 'The discount could not be saved.', 'jwoncompany-account-pricing-quotes' ) ) . '</p></div>';
}
add_action( 'admin_notices', 'jwonaq_discount_save_failed_notice' );

/**
 * Surface a failed admin notification email flagged by
 * jwonaq_send_notifications(). Shown once to a user who can manage quotes;
 * the request itself is already stored in the list.
 */
function jwonaq_admin_mail_failed_notice() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$failed   = get_transient( 'jwonaq_admin_mail_failed' );
	$overflow = get_transient( 'jwonaq_admin_mail_failed_overflow' );
	$overflow = is_numeric( $overflow ) ? (int) $overflow : 0;
	if ( false === $failed && $overflow < 1 ) {
		return;
	}
	// Retry a failed delete once (only for flags that exist, where a
	// false return means the delete failed): otherwise the notice
	// repeats on every admin page for up to a week.
	if ( false !== $failed && ! delete_transient( 'jwonaq_admin_mail_failed' ) ) {
		delete_transient( 'jwonaq_admin_mail_failed' );
	}
	if ( $overflow > 0 && ! delete_transient( 'jwonaq_admin_mail_failed_overflow' ) ) {
		delete_transient( 'jwonaq_admin_mail_failed_overflow' );
	}
	$failed = is_array( $failed ) ? $failed : ( false === $failed ? array() : array( $failed ) );
	foreach ( $failed as $request_id ) {
		/* translators: %d: request ID */
		$message = sprintf( __( 'The email notification for quote request #%d could not be sent. The request is saved; please check your site email settings.', 'jwoncompany-account-pricing-quotes' ), jwonaq_id( $request_id ) );
		echo '<div class="notice notice-error is-dismissible"><p>' . jwonaq_esc_html( $message ) . '</p></div>';
	}
	if ( $overflow > 0 ) {
		/* translators: %d: number of earlier requests whose email failed */
		$message = sprintf( __( 'Email notifications for %d earlier quote requests also could not be sent.', 'jwoncompany-account-pricing-quotes' ), $overflow );
		echo '<div class="notice notice-error is-dismissible"><p>' . jwonaq_esc_html( $message ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'jwonaq_admin_mail_failed_notice' );

/* -------------------------------------------------------------------------
 * Privacy: suggested policy text, export / erase quote requests by email
 * ---------------------------------------------------------------------- */

/**
 * Suggest privacy-policy text describing the data this plugin stores.
 * Wording mirrors the readme FAQ ("What personal data does Jwoncompany Account Pricing and Quotes
 * store?"); keep the two in sync when data handling changes.
 */
add_action(
	'admin_init',
	function () {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = '<p>' . jwonaq_esc_html( __( 'When you submit a quote request on this site, we store your name, email address, the requested quantity, your message, the product you asked about, your account ID if you were logged in, and the date of the request in this site\'s database. A copy of the request is emailed to the store administrator and to you through this site\'s email system, which may route mail through a mail service the store has configured (for example an SMTP service). Apart from that email, this plugin does not send your data to any external service.', 'jwoncompany-account-pricing-quotes' ) ) . '</p>'
			. '<p>' . jwonaq_esc_html( __( 'If the store sets a per-account discount for you, the discount percentage is stored on your user account. To limit spam, a short-lived rate-limit entry stores a salted hash of your IP address; the address itself is not stored.', 'jwoncompany-account-pricing-quotes' ) ) . '</p>'
			. '<p>' . jwonaq_esc_html( __( 'Quote requests are kept as business records until they are removed through a WordPress personal-data erasure request, or by uninstalling the plugin with its delete-data option enabled; the stored discount percentage is removed the same way, or when the store sets it back to 0. Quote requests (including any you submitted while logged in, even if you entered a different email address) and the discount percentage are included in WordPress personal-data export and erasure requests.', 'jwoncompany-account-pricing-quotes' ) ) . '</p>';
		wp_add_privacy_policy_content( __( 'Jwoncompany Account Pricing and Quote Requests for WooCommerce', 'jwoncompany-account-pricing-quotes' ), jwonaq_kses_post( wpautop( $content ) ) );
	}
);

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $exporters ) {
		$exporters = is_array( $exporters ) ? $exporters : array();
		$exporters['jwonaq'] = array(
			'exporter_friendly_name' => __( 'Jwoncompany Account Pricing and Quotes quote requests', 'jwoncompany-account-pricing-quotes' ),
			'callback'               => 'jwonaq_privacy_exporter',
		);
		return $exporters;
	}
);

/**
 * Export quote requests for an email address.
 *
 * @param string $email_address Email being exported.
 * @param int    $page          Page number.
 * @return array
 */
function jwonaq_privacy_exporter( $email_address, $page = 1 ) {
	global $wpdb;
	$table = jwonaq_table_name();
	$user  = get_user_by( 'email', $email_address );
	$wpdb->last_error = '';
	// Include requests submitted while logged in as this account even if a
	// different email address was entered on the form.
	if ( $user ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom table, prepared values.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE customer_email = %s OR user_id = %d ORDER BY id ASC LIMIT 100 OFFSET %d", $email_address, $user->ID, ( max( 1, (int) $page ) - 1 ) * 100 ) );
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom table, prepared value.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE customer_email = %s ORDER BY id ASC LIMIT 100 OFFSET %d", $email_address, ( max( 1, (int) $page ) - 1 ) * 100 ) );
	}
	// On a database error get_results() returns null (MySQL) or an empty
	// array with last_error set (some drop-ins); iterating/counting null
	// would warn/fatal, and silently exporting nothing would falsely
	// claim a complete export. Surface the failure as an export item.
	$export_failed = ! is_array( $rows ) || '' !== $wpdb->last_error;
	$rows          = $export_failed ? array() : $rows;
	$data          = array();
	foreach ( $rows as $row ) {
		$data[] = array(
			'group_id'    => 'jwonaq',
			'group_label' => __( 'Jwoncompany Account Pricing and Quotes quote requests', 'jwoncompany-account-pricing-quotes' ),
			'item_id'     => 'jwonaq-request-' . $row->id,
			'data'        => array(
				array( 'name' => __( 'Name', 'jwoncompany-account-pricing-quotes' ), 'value' => $row->customer_name ),
				array( 'name' => __( 'Email', 'jwoncompany-account-pricing-quotes' ), 'value' => $row->customer_email ),
				array( 'name' => __( 'Product', 'jwoncompany-account-pricing-quotes' ), 'value' => (int) $row->product_id > 0 ? jwonaq_product_display_name( (int) $row->product_id ) : __( 'General request', 'jwoncompany-account-pricing-quotes' ) ),
				array( 'name' => __( 'Product ID', 'jwoncompany-account-pricing-quotes' ), 'value' => (string) (int) $row->product_id ),
				array( 'name' => __( 'Account ID', 'jwoncompany-account-pricing-quotes' ), 'value' => (string) (int) $row->user_id ),
				array( 'name' => __( 'Quantity', 'jwoncompany-account-pricing-quotes' ), 'value' => (string) $row->quantity ),
				array( 'name' => __( 'Message', 'jwoncompany-account-pricing-quotes' ), 'value' => $row->message ),
				array( 'name' => __( 'Status', 'jwoncompany-account-pricing-quotes' ), 'value' => $row->status ),
				array( 'name' => __( 'Date', 'jwoncompany-account-pricing-quotes' ), 'value' => $row->created_at ),
			),
		);
	}
	if ( $export_failed ) {
		$data[] = array(
			'group_id'    => 'jwonaq',
			'group_label' => __( 'Jwoncompany Account Pricing and Quotes quote requests', 'jwoncompany-account-pricing-quotes' ),
			'item_id'     => 'jwonaq-export-incomplete',
			'data'        => array(
				array( 'name' => __( 'Status', 'jwoncompany-account-pricing-quotes' ), 'value' => __( 'Quote requests could not be read from the database, so this export may be incomplete. Please try again later.', 'jwoncompany-account-pricing-quotes' ) ),
			),
		);
	}
	// Include the per-account discount stored on the matching user account
	// (first page only, so it is not repeated across quote-request pages).
	if ( 1 === max( 1, (int) $page ) && $user ) {
		$discount = jwonaq_get_account_discount_meta( $user->ID );
		if ( is_scalar( $discount ) && '' !== $discount ) {
			$data[] = array(
				'group_id'    => 'jwonaq',
				'group_label' => __( 'Jwoncompany Account Pricing and Quotes quote requests', 'jwoncompany-account-pricing-quotes' ),
				'item_id'     => 'jwonaq-discount-' . $user->ID,
				'data'        => array(
					array( 'name' => __( 'Jwoncompany Account Pricing and Quotes discount (%)', 'jwoncompany-account-pricing-quotes' ), 'value' => (string) $discount ),
				),
			);
		}
	}
	return array(
		'data' => $data,
		'done' => count( $rows ) < 100,
	);
}

add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $erasers ) {
		$erasers = is_array( $erasers ) ? $erasers : array();
		$erasers['jwonaq'] = array(
			'eraser_friendly_name' => __( 'Jwoncompany Account Pricing and Quotes quote requests', 'jwoncompany-account-pricing-quotes' ),
			'callback'             => 'jwonaq_privacy_eraser',
		);
		return $erasers;
	}
);

/**
 * Erase quote requests for an email address.
 *
 * @param string $email_address Email being erased.
 * @param int    $page          Page number (unused, single pass).
 * @return array
 */
function jwonaq_privacy_eraser( $email_address, $page = 1 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	global $wpdb;
	// A failed delete (false) must not be reported as a completed
	// erasure: items_retained tells WordPress data may still remain.
	$failed = false;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
	$deleted = $wpdb->delete( jwonaq_table_name(), array( 'customer_email' => $email_address ), array( '%s' ) );
	$failed  = $failed || false === $deleted;
	$user    = get_user_by( 'email', $email_address );
	if ( $user ) {
		// Also remove requests submitted while logged in as this account even
		// if a different email address was entered on the form.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		$deleted_by_account = $wpdb->delete( jwonaq_table_name(), array( 'user_id' => $user->ID ), array( '%d' ) );
		$failed             = $failed || false === $deleted_by_account;
		$deleted            = (int) $deleted + (int) $deleted_by_account;
	}
	// Also remove the per-account discount stored on the matching user account.
	$discount_removed = false;
	if ( $user && metadata_exists( 'user', $user->ID, jwonaq_discount_meta_key() ) ) {
		$discount_removed = delete_user_meta( $user->ID, jwonaq_discount_meta_key() );
		$failed           = $failed || ! $discount_removed;
	}
	if ( $user && is_multisite() && is_main_site() && metadata_exists( 'user', $user->ID, 'jwonaq_discount_percent' ) ) {
		// On the main site the legacy network-global value is this site's
		// inherited discount (see jwonaq_get_account_discount_meta), so erasing
		// here must remove it too. Other sites must not delete it: it is
		// not their data.
		$legacy_removed   = delete_user_meta( $user->ID, 'jwonaq_discount_percent' );
		$failed           = $failed || ! $legacy_removed;
		$discount_removed = $legacy_removed || $discount_removed;
	}
	return array(
		'items_removed'  => (bool) $deleted || $discount_removed,
		'items_retained' => $failed,
		'messages'       => array(),
		'done'           => true,
	);
}
