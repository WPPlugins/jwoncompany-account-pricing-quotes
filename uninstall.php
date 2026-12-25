<?php
/**
 * Uninstall Jwoncompany Account Pricing and Quotes.
 *
 * Quote requests are business records, so they are kept by default.
 * Data is deleted only when the store enabled
 * "Delete quote requests and settings when the plugin is uninstalled"
 * in Jwoncompany Account Pricing and Quotes settings. Rate-limit and one-time admin-notice
 * transients (mail/discount-save failures) are ephemeral and are
 * always removed.
 *
 * On the delete path, WooCommerce's wc_var_prices_<product_id>
 * transients are purged for every product/variation: the account
 * discount applies storewide, and those transients cache discounted
 * variation-price ranges for up to 30 days, so they would otherwise
 * outlive the discount values being deleted. They are a rebuildable
 * cache; WooCommerce regenerates them on demand.
 *
 * On multisite every site is visited: each site's own delete choice
 * governs its data, while rate-limit transients are removed everywhere.
 *
 * @package JwoncompanyAccountPricingQuotes
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}


$jwonaq_uninstall_site = static function () {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- removing this plugin's own rate-limit and per-user notice transients; no-op with an external object cache.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM $wpdb->options WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_jwonaq_rl_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_jwonaq_rl_' ) . '%',
			$wpdb->esc_like( '_transient_jwonaq_discount_save_failed_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_jwonaq_discount_save_failed_' ) . '%'
		)
	);
	// One-time mail-failure notice queue: delete_transient() so an
	// external object cache is purged too, not just the options rows.
	delete_transient( 'jwonaq_admin_mail_failed' );
	delete_transient( 'jwonaq_admin_mail_failed_overflow' );
	// A failed delete above must not read as "removed": on the delete
	// path the settings (and with them the delete choice) are removed
	// below, so a surviving transient row would strand with no retry
	// path. delete_option() clears the option cache even when its
	// DELETE fails, so verify the options rows directly (with an
	// external object cache the mail queue is read back instead; the
	// rate-limit/discount rows are a no-op there as before). On
	// failure the delete flag is kept below, as on a failed purge.
	$jwonaq_transient_failed = false;
	if ( function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache() ) {
		$jwonaq_transient_failed = false !== get_transient( 'jwonaq_admin_mail_failed' )
			|| false !== get_transient( 'jwonaq_admin_mail_failed_overflow' );
	} else {
		$wpdb->last_error = '';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- verifying deletes bypassing the option cache.
		$jwonaq_transient_survivors = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM $wpdb->options WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name IN (%s, %s, %s, %s)",
				$wpdb->esc_like( '_transient_jwonaq_rl_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_jwonaq_rl_' ) . '%',
				$wpdb->esc_like( '_transient_jwonaq_discount_save_failed_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_jwonaq_discount_save_failed_' ) . '%',
				'_transient_jwonaq_admin_mail_failed',
				'_transient_timeout_jwonaq_admin_mail_failed',
				'_transient_jwonaq_admin_mail_failed_overflow',
				'_transient_timeout_jwonaq_admin_mail_failed_overflow'
			)
		);
		$jwonaq_transient_failed = '' !== $wpdb->last_error || (int) $jwonaq_transient_survivors > 0;
	}

	$jwonaq_settings = get_option( 'jwonaq_settings', array() );
	if ( is_array( $jwonaq_settings ) && isset( $jwonaq_settings['delete_data_on_uninstall'] )
		&& in_array( $jwonaq_settings['delete_data_on_uninstall'], array( 1, '1', true ), true ) ) {
		// Page product IDs by cursor so a large catalog is never loaded
		// into memory at once; delete_transient() (not a bulk options
		// DELETE) so an external object cache is purged too.
		// A failed scan must not read as "nothing to purge": the
		// discount meta below is deleted either way, so unpurged
		// wc_var_prices transients would strand discounted ranges
		// for up to 30 days with no delete choice left to retry
		// from. On failure jwonaq_settings is reduced to just the
		// delete flag (all other settings are still removed) so a
		// reinstall + uninstall can retry the purge.
		$jwonaq_last_product_id = 0;
		$jwonaq_purge_failed    = false;
		while ( true ) {
			$wpdb->last_error = '';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- product IDs for cache purge, fixed post types.
			$jwonaq_product_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM $wpdb->posts WHERE post_type IN ('product','product_variation') AND ID > %d ORDER BY ID ASC LIMIT 500",
					$jwonaq_last_product_id
				)
			);
			if ( ! is_array( $jwonaq_product_ids ) || '' !== $wpdb->last_error ) {
				$jwonaq_purge_failed = true;
				break;
			}
			foreach ( $jwonaq_product_ids as $jwonaq_product_id ) {
				$jwonaq_last_product_id = (int) $jwonaq_product_id;
				delete_transient( 'wc_var_prices_' . $jwonaq_last_product_id );
				// delete_transient() also returns false when nothing
				// was stored, and delete_option() clears the option
				// cache even when its DELETE fails, so a failed
				// delete would strand the discounted ranges with no
				// retry path once the settings are gone. Verify the
				// transient is really gone (options row, or cache
				// read-back with an external object cache) and keep
				// the delete flag on failure, as on a failed scan.
				if ( function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache() ) {
					if ( false !== get_transient( 'wc_var_prices_' . $jwonaq_last_product_id ) ) {
						$jwonaq_purge_failed = true;
					}
				} else {
					$wpdb->last_error = '';
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- verifying a delete bypassing the option cache.
					$jwonaq_survivor = $wpdb->get_var( $wpdb->prepare( "SELECT option_id FROM $wpdb->options WHERE option_name = %s", '_transient_wc_var_prices_' . $jwonaq_last_product_id ) );
					if ( null !== $jwonaq_survivor || '' !== $wpdb->last_error ) {
						$jwonaq_purge_failed = true;
					}
				}
			}
			if ( count( $jwonaq_product_ids ) < 500 ) {
				break;
			}
		}
		$jwonaq_table = $wpdb->prefix . 'jwonaq_quote_requests';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom table, fixed name.
		$jwonaq_dropped = $wpdb->query( "DROP TABLE IF EXISTS $jwonaq_table" );
		// Pre-release qd_ prefix leftovers (see migration in the main
		// file): remove them on the same delete choice.
		$jwonaq_legacy_table = $wpdb->prefix . 'qd_quote_requests';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- custom table, fixed name.
		if ( false === $wpdb->query( "DROP TABLE IF EXISTS $jwonaq_legacy_table" ) ) {
			$jwonaq_dropped = false;
		}
		delete_metadata( 'user', 0, 'qd_discount_percent', '', true );
		if ( is_multisite() ) {
			delete_metadata( 'user', 0, $wpdb->prefix . 'qd_discount_percent', '', true );
		}
		delete_option( 'qd_settings' );
		delete_option( 'qd_db_version' );
		delete_option( 'jwonaq_legacy_prefix_migrated' );
		// A failed DROP leaves the quote table (customer names/emails)
		// behind; deleting the settings anyway would erase the delete
		// choice and strand that personal data with no retry path.
		// Keep just the delete flag, as on a failed purge scan, so a
		// reinstall + uninstall can retry the drop.
		// Discount meta is site-scoped on multisite (site-prefix key, mirroring
		// jwonaq_discount_meta_key() in the main plugin file, which is not loaded
		// here). The legacy network-global key is removed only on the main
		// site, which inherits it; deleting it from a subsite would wipe the
		// main site's inherited discounts, so it is removed only when the
		// main site itself chose deletion.
		// delete_metadata() also returns false when no rows exist, so a
		// failed delete is detected via $wpdb->last_error instead: if the
		// discount rows survive, the delete choice must be kept (below)
		// or they strand with no retry path, like a failed DROP.
		$jwonaq_discount_key = is_multisite() ? $wpdb->prefix . 'jwonaq_discount_percent' : 'jwonaq_discount_percent';
		$wpdb->last_error = '';
		delete_metadata( 'user', 0, $jwonaq_discount_key, '', true );
		$jwonaq_meta_failed = '' !== $wpdb->last_error;
		if ( is_multisite() && is_main_site() ) {
			$wpdb->last_error = '';
			delete_metadata( 'user', 0, 'jwonaq_discount_percent', '', true );
			$jwonaq_meta_failed = $jwonaq_meta_failed || '' !== $wpdb->last_error;
		}
		$jwonaq_db_version_failed = false;
		if ( ! $jwonaq_purge_failed && false !== $jwonaq_dropped && ! $jwonaq_meta_failed && ! $jwonaq_transient_failed ) {
			delete_option( 'jwonaq_db_version' );
			// delete_option() clears the option cache even when its
			// DELETE fails, so verify the row directly: a surviving
			// version row would strand with no delete choice left
			// once the settings below are deleted, and a
			// same-version reinstall would read it as already
			// migrated. On failure keep just the delete flag, as
			// on a failed DROP.
			$wpdb->last_error = '';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- verifying a delete bypassing the option cache.
			$jwonaq_db_version_survivor = $wpdb->get_var( "SELECT option_id FROM $wpdb->options WHERE option_name = 'jwonaq_db_version'" );
			$jwonaq_db_version_failed   = null !== $jwonaq_db_version_survivor || '' !== $wpdb->last_error;
		}
		if ( $jwonaq_purge_failed || false === $jwonaq_dropped || $jwonaq_meta_failed || $jwonaq_transient_failed || $jwonaq_db_version_failed ) {
			update_option( 'jwonaq_settings', array( 'delete_data_on_uninstall' => 1 ), true );
		} else {
			delete_option( 'jwonaq_settings' );
			// delete_option() clears the option cache even when its
			// DELETE fails, so verify the row directly: everything
			// else already succeeded, and surviving settings would
			// strand the delete choice (and every other setting),
			// so the next uninstall would delete business records
			// created after a reinstall. Neutralise a survivor to
			// just the flag at 0 (the row itself is removed by a
			// later delete-path uninstall, or edited on reinstall).
			$wpdb->last_error = '';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- verifying a delete bypassing the option cache.
			$jwonaq_settings_survivor = $wpdb->get_var( "SELECT option_id FROM $wpdb->options WHERE option_name = 'jwonaq_settings'" );
			if ( null !== $jwonaq_settings_survivor || '' !== $wpdb->last_error ) {
				update_option( 'jwonaq_settings', array( 'delete_data_on_uninstall' => 0 ), true );
				// The neutralising write can fail too (delete_option()
				// cleared the cache, so update_option() takes the
				// INSERT path and hits the surviving row). Verify
				// the row directly and fall back to REPLACE, or
				// the settings keep flag 1 and strand the delete
				// choice after all.
				$jwonaq_neutralised_settings = maybe_serialize( array( 'delete_data_on_uninstall' => 0 ) );
				$wpdb->last_error        = '';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- verifying a write bypassing the option cache.
				$jwonaq_settings_value = $wpdb->get_var( "SELECT option_value FROM $wpdb->options WHERE option_name = 'jwonaq_settings'" );
				if ( $jwonaq_neutralised_settings !== $jwonaq_settings_value ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- neutralisation fallback after a failed update_option().
					$wpdb->replace( $wpdb->options, array( 'option_name' => 'jwonaq_settings', 'option_value' => $jwonaq_neutralised_settings, 'autoload' => 'yes' ), array( '%s', '%s', '%s' ) );
					wp_cache_delete( 'jwonaq_settings', 'options' );
					wp_cache_delete( 'alloptions', 'options' );
				}
			}
		}
	}
};

if ( is_multisite() ) {
	$jwonaq_offset = 0;
	do {
		$jwonaq_site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 100,
				'offset' => $jwonaq_offset,
			)
		);
		foreach ( $jwonaq_site_ids as $jwonaq_site_id ) {
			switch_to_blog( (int) $jwonaq_site_id );
			$jwonaq_uninstall_site();
			restore_current_blog();
		}
		$jwonaq_offset += count( $jwonaq_site_ids );
	} while ( 100 === count( $jwonaq_site_ids ) );
} else {
	$jwonaq_uninstall_site();
}
