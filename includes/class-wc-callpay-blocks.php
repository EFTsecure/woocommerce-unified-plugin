<?php
use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Callpay payment method integration for WooCommerce Blocks
 */
final class WC_Gateway_Callpay_Blocks_Support extends AbstractPaymentMethodType {

	/**
	 * The gateway instance.
	 */
	private $gateway;

	/**
	 * Payment method name/id/slug.
	 */
	protected $name = 'callpay';

	/**
	 * Initializes the payment method type.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_callpay_settings', [] );
		$gateways       = WC()->payment_gateways->payment_gateways();
		$this->gateway  = isset( $gateways[ $this->name ] ) ? $gateways[ $this->name ] : null;
	}

	/**
	 * Returns if this payment method should be active. If false, the scripts will not be enqueued.
	 */
	public function is_active() {
		return $this->gateway && $this->gateway->is_available();
	}

	/**
	 * Returns an array of scripts/handles to be registered for this payment method.
	 */
	public function get_payment_method_script_handles() {
		$script_path = '/assets/js/callpay-blocks.js';
		$script_file_path = plugin_dir_path( WC_CALLPAY_MAIN_FILE ) . 'assets/js/callpay-blocks.js';
		$script_url = WC_CALLPAY_PLUGIN_URL . $script_path;

		$script_asset_path = plugin_dir_path( WC_CALLPAY_MAIN_FILE ) . 'assets/js/callpay-blocks.asset.php';
		$script_asset      = file_exists( $script_asset_path )
			? require( $script_asset_path )
			: array(
				'dependencies' => array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n' ),
				'version'      => WC_CALLPAY_VERSION
			);

		wp_register_script(
			'wc-callpay-payments-blocks',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'wc-callpay-payments-blocks', 'woocommerce-gateway-callpay' );
		}

		return [ 'wc-callpay-payments-blocks' ];
	}

	/**
	 * Returns an array of key=>value pairs of data made available to the payment methods script.
	 */
	public function get_payment_method_data() {
		return [
			'title'       => $this->get_setting( 'title' ),
			'description' => $this->get_setting( 'description' ),
			'supports'    => $this->gateway ? array_filter( $this->gateway->supports, [ $this->gateway, 'supports' ] ) : [],
			'checkout_enabled' => $this->get_setting( 'checkout_enabled' ),
			'blocks_mode' => 'redirect_only' // Blocks only supports redirect mode
		];
	}

	/**
	 * Get setting from gateway settings
	 */
	protected function get_setting( $key, $default = '' ) {
		return isset( $this->settings[ $key ] ) ? $this->settings[ $key ] : $default;
	}
}