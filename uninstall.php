<?php
/**
 * Uninstall cleanup for Synantix Checkout Fields for WooCommerce.
 *
 * Settings are only removed when the merchant enabled "delete data on uninstall".
 * Order meta saved with each order is intentionally kept.
 *
 * @package Checkout_Control_WC
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove the option for the current site when the preference is enabled.
 */
function ccwc_uninstall_current_site() {
	$settings = get_option( 'ccwc_checkout_settings_v1', array() );
	if ( is_array( $settings ) && ! empty( $settings['preferences']['delete_on_uninstall'] ) ) {
		delete_option( 'ccwc_checkout_settings_v1' );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $ccwc_site_id ) {
		switch_to_blog( $ccwc_site_id );
		ccwc_uninstall_current_site();
		restore_current_blog();
	}
} else {
	ccwc_uninstall_current_site();
}
