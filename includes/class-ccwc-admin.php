<?php
/**
 * Visual Studio Admin Page & AJAX Controllers.
 *
 * @package Checkout_Control_WC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Studio admin page and AJAX controllers.
 */
class CCWC_Admin {

	/**
	 * Menu page hook suffix.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Register admin hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CCWC_PLUGIN_FILE ), array( $this, 'plugin_action_links' ) );

		add_action( 'wp_ajax_ccwc_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_ccwc_reset_defaults', array( $this, 'ajax_reset_defaults' ) );
		add_action( 'wp_ajax_ccwc_import_settings', array( $this, 'ajax_import_settings' ) );
		add_action( 'wp_ajax_ccwc_sync_wc_fields', array( $this, 'ajax_sync_wc_fields' ) );
	}

	/**
	 * Add submenu under WooCommerce.
	 */
	public function register_menu() {
		$this->hook_suffix = add_submenu_page(
			'woocommerce',
			__( 'Synantix Checkout Fields for WooCommerce', 'synantix-checkout-fields' ),
			__( 'Checkout Fields', 'synantix-checkout-fields' ),
			'manage_woocommerce',
			'synantix-checkout-fields',
			array( $this, 'render_studio_page' )
		);
	}

	/**
	 * URL of the WooCommerce orders list (works with HPOS and legacy storage).
	 *
	 * @return string
	 */
	private static function get_orders_url() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && method_exists( '\Automattic\WooCommerce\Utilities\OrderUtil', 'custom_orders_table_usage_is_enabled' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			return admin_url( 'admin.php?page=wc-orders' );
		}
		return admin_url( 'edit.php?post_type=shop_order' );
	}

	/**
	 * Add quick link on Plugins screen.
	 *
	 * @param array<string> $links Existing links.
	 * @return array<string>
	 */
	public function plugin_action_links( $links ) {
		$studio_url  = admin_url( 'admin.php?page=synantix-checkout-fields' );
		$custom_link = '<a href="' . esc_url( $studio_url ) . '">' . esc_html__( 'Settings', 'synantix-checkout-fields' ) . '</a>';
		array_unshift( $links, $custom_link );
		return $links;
	}

	/**
	 * Enqueue Studio CSS & JS only on our page.
	 *
	 * @param string $hook Current admin hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'ccwc-admin-studio',
			CCWC_PLUGIN_URL . 'assets/css/admin-studio.css',
			array(),
			CCWC_VERSION
		);

		wp_enqueue_script(
			'ccwc-admin-studio',
			CCWC_PLUGIN_URL . 'assets/js/admin-studio.js',
			array( 'wp-i18n' ),
			CCWC_VERSION,
			true
		);
		wp_set_script_translations( 'ccwc-admin-studio', 'synantix-checkout-fields', CCWC_PLUGIN_DIR . 'languages' );

		$settings       = CCWC_Defaults::get_settings();
		$is_pro         = (bool) apply_filters( 'ccwc_is_pro_active', false );
		$is_pro_install = defined( 'CCWCP_VERSION' );
		$currency       = function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '$';

		$uses_blocks = false;
		if ( function_exists( 'wc_get_page_id' ) && function_exists( 'has_block' ) ) {
			$checkout_id = wc_get_page_id( 'checkout' );
			if ( $checkout_id > 0 ) {
				$post = get_post( $checkout_id );
				if ( $post && has_block( 'woocommerce/checkout', $post ) ) {
					$uses_blocks = true;
				}
			}
		}

		$base_sections = array(
			array(
				'id'      => 'billing',
				'label'   => __( 'Billing', 'synantix-checkout-fields' ),
				'icon'    => 'receipt',
				'is_core' => true,
			),
			array(
				'id'      => 'shipping',
				'label'   => __( 'Shipping', 'synantix-checkout-fields' ),
				'icon'    => 'truck',
				'is_core' => true,
			),
			array(
				'id'      => 'order',
				'label'   => __( 'Notes & Extras', 'synantix-checkout-fields' ),
				'icon'    => 'note',
				'is_core' => true,
			),
		);

		$sections = apply_filters( 'ccwc_admin_sections', $base_sections, $settings );

		wp_localize_script(
			'ccwc-admin-studio',
			'CCWC_STUDIO_DATA',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'ccwc_studio_nonce' ),
				'version'        => CCWC_VERSION,
				'isPro'          => $is_pro,
				'isProInstalled' => $is_pro_install,
				'currencySymbol' => $currency,
				'usesBlockCheck' => $uses_blocks,
				'checkoutUrl'    => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' ),
				'ordersUrl'      => self::get_orders_url(),
				'sections'       => $sections,
				'fieldTypes'     => CCWC_Field_Registry::get_field_types(),
				'essentialKeys'  => CCWC_Defaults::essential_shipping_keys(),
				'settings'       => $settings,
				'proData'        => apply_filters( 'ccwc_admin_pro_data', array() ),
				'proUrl'         => 'https://synantixlabs.com/software/synantix-checkout-fields/',
			)
		);

		do_action( 'ccwc_admin_enqueue_assets', $hook );
	}

	/**
	 * Render Studio shell container.
	 */
	public function render_studio_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access Synantix Checkout Fields for WooCommerce.', 'synantix-checkout-fields' ) );
		}
		?>
		<div class="wrap ccwc-wrap">
			<div id="ccwc-studio-root" class="ccwc-studio-root">
				<div class="ccwc-boot-loader">
					<span class="spinner is-active"></span>
					<p><?php esc_html_e( 'Loading Synantix Checkout Fields for WooCommerce…', 'synantix-checkout-fields' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Read the JSON payload posted by the Studio and sanitize it right away,
	 * so no unsanitized data reaches the settings filters.
	 *
	 * @return mixed Sanitized decoded payload, or null when it is not valid JSON.
	 */
	private static function read_payload() {
		// Nonce and capability are verified by the calling AJAX handler. The JSON string is decoded and sanitized below.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_json = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		$decoded  = json_decode( (string) $raw_json, true );
		return is_array( $decoded ) ? CCWC_Defaults::sanitize_payload( $decoded ) : null;
	}

	/**
	 * AJAX: Save full checkout settings.
	 */
	public function ajax_save_settings() {
		check_ajax_referer( 'ccwc_studio_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'synantix-checkout-fields' ) ), 403 );
		}

		$decoded = self::read_payload();

		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid JSON format.', 'synantix-checkout-fields' ) ), 400 );
		}

		$clean = CCWC_Defaults::sanitize_settings( $decoded );
		update_option( CCWC_OPTION_KEY, $clean );

		wp_send_json_success(
			array(
				'settings' => $clean,
				'message'  => __( 'Settings saved successfully.', 'synantix-checkout-fields' ),
			)
		);
	}

	/**
	 * AJAX: Reset one section or entire checkout to WooCommerce defaults.
	 */
	public function ajax_reset_defaults() {
		check_ajax_referer( 'ccwc_studio_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'synantix-checkout-fields' ) ), 403 );
		}

		$section  = isset( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : 'all';
		$defaults = CCWC_Defaults::get_wc_default_fields();
		$current  = CCWC_Defaults::get_settings();

		if ( 'all' === $section ) {
			$current['fields']          = $defaults;
			$current['custom_sections'] = array();
		} elseif ( isset( $defaults[ $section ] ) ) {
			$current['fields'][ $section ] = $defaults[ $section ];
		} else {
			wp_send_json_error( array( 'message' => __( 'This section has no default values to restore.', 'synantix-checkout-fields' ) ), 400 );
		}

		update_option( CCWC_OPTION_KEY, $current );

		wp_send_json_success(
			array(
				'settings' => $current,
				'message'  => __( 'Default values restored.', 'synantix-checkout-fields' ),
			)
		);
	}

	/**
	 * AJAX: Import JSON configuration.
	 */
	public function ajax_import_settings() {
		check_ajax_referer( 'ccwc_studio_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'synantix-checkout-fields' ) ), 403 );
		}

		$decoded = self::read_payload();

		if ( ! is_array( $decoded ) || empty( $decoded['fields'] ) ) {
			wp_send_json_error( array( 'message' => __( 'The imported file is not a valid Synantix Checkout Fields for WooCommerce configuration.', 'synantix-checkout-fields' ) ), 400 );
		}

		$clean = CCWC_Defaults::sanitize_settings( $decoded );
		update_option( CCWC_OPTION_KEY, $clean );

		wp_send_json_success(
			array(
				'settings' => $clean,
				'message'  => __( 'Settings imported successfully.', 'synantix-checkout-fields' ),
			)
		);
	}

	/**
	 * AJAX: Sync saved settings with live WooCommerce and active shipping/plugin fields (e.g. BlueExpress).
	 */
	public function ajax_sync_wc_fields() {
		check_ajax_referer( 'ccwc_studio_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'synantix-checkout-fields' ) ), 403 );
		}

		$current = CCWC_Defaults::get_settings();
		$result  = CCWC_Defaults::sync_with_live_wc_fields( $current );
		$updated = $result['settings'];

		update_option( CCWC_OPTION_KEY, $updated );

		wp_send_json_success(
			array(
				'settings' => $updated,
				'message'  => sprintf(
					/* translators: 1: Added fields count, 2: Updated system types count */
					__( 'Synced with WooCommerce and active plugins (%1$d new, %2$d types updated).', 'synantix-checkout-fields' ),
					(int) $result['added_count'],
					(int) $result['updated_count']
				),
			)
		);
	}
}
