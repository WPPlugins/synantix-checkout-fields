<?php
/**
 * Plugin Name:       Synantix Checkout Fields for WooCommerce
 * Plugin URI:        https://synantixlabs.com/software/synantix-checkout-fields/
 * Description:       Visual studio to design and customize WooCommerce checkout fields with live preview, built-in guide and HPOS compatibility.
 * Version:           1.0.1
 * Author:            Synantix Labs
 * Author URI:        https://synantixlabs.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       synantix-checkout-fields
 * Domain Path:       /languages
 * Requires Plugins:    woocommerce
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package Checkout_Control_WC
 */

defined( 'ABSPATH' ) || exit;

define( 'CCWC_VERSION', '1.0.1' );
define( 'CCWC_PLUGIN_FILE', __FILE__ );
define( 'CCWC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CCWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CCWC_OPTION_KEY', 'ccwc_checkout_settings_v1' );

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			// Fields are applied through the classic checkout hooks only.
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, false );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					echo '<div class="notice notice-error"><p>';
					echo wp_kses_post(
						sprintf(
						/* translators: 1: plugin name, 2: WooCommerce */
							__( '%1$s requires %2$s to be installed and active.', 'synantix-checkout-fields' ),
							'<strong>Synantix Checkout Fields for WooCommerce</strong>',
							'<strong>WooCommerce</strong>'
						)
					);
					echo '</p></div>';
				}
			);
			return;
		}

		require_once CCWC_PLUGIN_DIR . 'includes/class-ccwc-defaults.php';
		require_once CCWC_PLUGIN_DIR . 'includes/class-ccwc-field-registry.php';
		require_once CCWC_PLUGIN_DIR . 'includes/class-ccwc-checkout-engine.php';
		require_once CCWC_PLUGIN_DIR . 'includes/class-ccwc-order-display.php';
		require_once CCWC_PLUGIN_DIR . 'includes/class-ccwc-admin.php';
		require_once CCWC_PLUGIN_DIR . 'includes/class-ccwc-plugin.php';

		CCWC_Plugin::instance();
	},
	15
);
