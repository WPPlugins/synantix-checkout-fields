<?php
/**
 * Main plugin coordinator for Synantix Checkout Fields for WooCommerce.
 *
 * @package Checkout_Control_WC
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin coordinator.
 */
class CCWC_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var CCWC_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Checkout engine instance.
	 *
	 * @var CCWC_Checkout_Engine
	 */
	public $checkout_engine;

	/**
	 * Order display instance.
	 *
	 * @var CCWC_Order_Display
	 */
	public $order_display;

	/**
	 * Admin studio instance.
	 *
	 * @var CCWC_Admin|null
	 */
	public $admin = null;

	/**
	 * Return singleton instance.
	 *
	 * @return CCWC_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->checkout_engine = new CCWC_Checkout_Engine();
		$this->order_display   = new CCWC_Order_Display();

		if ( is_admin() ) {
			$this->admin = new CCWC_Admin();
		}

		do_action( 'ccwc_core_loaded', $this );
	}
}
