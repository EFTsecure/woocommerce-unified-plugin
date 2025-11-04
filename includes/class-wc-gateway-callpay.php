<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WC_Gateway_Callpay class.
 *
 * @extends WC_Payment_Gateway
 */
class WC_Gateway_Callpay extends WC_Payment_Gateway {

	/**
	 * API credentials
	 *
	 * @var string
	 */
	public $api_salt;
	public $org_id;

	/**
	 * Api access token
	 *
	 * @var string
	 */
	public $token;

	/**
	 * Checkout widget enabled
	 */
	public $checkout_enabled;

	/**
	 * Logging enabled?
	 *
	 * @var bool
	 */
	public $logging;

	/**
	 * Url for IPN
	 *
	 * @var null|string
	 */
	public $notifyUrl = null;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->id                   = 'callpay';
		$this->method_title         = __( "Callpay's Unified Payment Gateway", 'woocommerce-gateway-callpay' );
		$this->method_description   = __( "Callpay's Unified Payment Gateway allows your customers to pay via their internet banking.", 'woocommerce-gateway-callpay' );
		$this->has_fields           = false;
		$this->supports             = array(
			'products',
			'checkout_block'  // Enable block checkout support
		);

		// Load the form fields.
		$this->init_form_fields();

		// Load the settings.
		$this->init_settings();

		// Get setting values.
		$this->title                  = $this->get_option( 'title' );
		$this->description            = $this->get_option( 'description' );
		$this->enabled                = $this->get_option( 'enabled' );
		$this->checkout_enabled       = $this->get_option( 'checkout_enabled' );
		$this->api_salt               = $this->get_option( 'api_salt' );
		$this->org_id                 = $this->get_option( 'org_id' );
		$this->logging                = 'yes' === $this->get_option( 'logging' );
		$this->order_button_text = __( 'Continue with payment', 'woocommerce-gateway-callpay' );
		$this->notifyUrl = add_query_arg( 'wc-api', 'WC_Gateway_Callpay', home_url( '/' ) );

		if ( ! class_exists( 'WC_Callpay_API' ) ) {
			include_once( dirname( __FILE__ ) . '/class-wc-callpay-api.php' );
		}

		WC_Callpay_API::set_api_salt( $this->api_salt );
		WC_Callpay_API::set_org_id( $this->org_id );

		// Hooks.
		if ($this->checkout_enabled === 'yes') {
			add_action('wp_enqueue_scripts', array($this, 'payment_scripts'));
		}

		add_action( 'woocommerce_api_wc_gateway_callpay', array( $this, 'check_ipn_response' ) );
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options') );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );

		// Add this action hook if you want your custom payment gateway to support it
		do_action( 'woocommerce_credit_card_form_start', $this->id );

		//Check plugin version
		add_action('init', array( $this, 'supports_tokenization' ) );
	}

	/**
	 * Get_icon function.
	 *
	 * @access public
	 * @return string
	 */
	public function get_icon() {
		$icon  = '';
		return apply_filters( 'woocommerce_gateway_icon', $icon, $this->id );
	}

	/**
	 * Check if SSL is enabled and notify the user
	 */
	public function admin_notices() {
		if ( 'no' === $this->enabled ) {
			return;
		}
	}

	/**
	 * Check if this gateway is enabled
	 */
	public function is_available() {
		if ( 'yes' === $this->enabled ) {
			if ( ! $this->api_salt || ! $this->org_id ) {
				return false;
			}
			else if (!in_array(get_woocommerce_currency(), ['ZAR', 'NAD'])) {
				return false;
			}
			return true;
		}
		return false;
	}

	/**
	 * Initialise Gateway Settings Form Fields
	 */
	public function init_form_fields() {
		$this->form_fields = include( 'settings-callpay.php' );
	}

	public function validate_api_salt_field($key, $value = NULL){
		$post_data = $_POST;
		if ($value == NULL) {
			$value = $post_data['woocommerce_callpay_'.$key];
		}
		if( isset($post_data['woocommerce_callpay_org_id']) && empty($value)){
			WC_Callpay::log( 'API salt validation failed: Empty salt value provided' );
			WC_Admin_Settings::add_error( __( 'Error: You must enter an API salt value.', 'woocommerce-gateway-callpay' ) );
			return false;
		} else {
			WC_Callpay_API::set_api_salt($value);
			WC_Callpay_API::set_org_id($post_data['woocommerce_callpay_org_id']);
			try {
				WC_Callpay_API::test_connection();
				WC_Callpay::log( 'API salt validation successful for org_id: ' . $post_data['woocommerce_callpay_org_id'] );
			} catch(Exception $e) {
				WC_Callpay::log( 'API salt validation failed: ' . $e->getMessage() );
				WC_Admin_Settings::add_error( __( 'Error: Incorrect API salt and/or organisation ID.', 'woocommerce-gateway-callpay' ) );
				return false;
			}
		}
		return $value;
	}

	/**
	 * Validate white label domain field
	 */
	public function validate_white_label_domain_field($key, $value = NULL) {
		if ($value == NULL) {
			$value = $_POST['woocommerce_callpay_'.$key];
		}
		
		// Remove whitespace
		$value = trim($value);
		
		// If empty, that's fine (optional field)
		if (empty($value)) {
			return $value;
		}
		
		// Check for protocols
		if (preg_match('/^https?:\/\//', $value)) {
			WC_Admin_Settings::add_error( __( 'Error: White label domain should not include http:// or https://', 'woocommerce-gateway-callpay' ) );
			return false;
		}
		
		// Check for paths
		if (strpos($value, '/') !== false) {
			WC_Admin_Settings::add_error( __( 'Error: White label domain should not include paths', 'woocommerce-gateway-callpay' ) );
			return false;
		}
		
		// Validate domain format using regex
		if (!preg_match('/^([a-z0-9]([a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i', $value)) {
			WC_Admin_Settings::add_error( __( 'Error: Please enter a valid domain name (e.g., payments.yourcompany.com)', 'woocommerce-gateway-callpay' ) );
			return false;
		}
		
		return $value;
	}

	/**
	 * Payment form on checkout page
	 */
	public function payment_fields() {
		$set_token = $this->payment_option();
	}

	public function payment_option() {
		$token = '';
		if(WC_Callpay_API::supports_tokenization()) {
			$userId = get_current_user_id();
			$tokenData = WC_Payment_Tokens::get_customer_default_token($userId);
			$token = json_decode($tokenData);
			if (!empty($token)) {
				echo "<p style='text-align: left;'>Pay with saved card?
						</br><b>*********". $token->last4. "</b>";
				echo '<div class="form-row form-row-wide" style="text-align: left;">
					  <span>Yes
					  <input type="radio" id="savedCard" name="savedCard" value="savedCard"><br/>
					  No
					  <input type="radio" id="savedCard" name="savedCard" value=""></br>
					  </span>
					  </div>';
			}
		}
		return $token;
	}

	/**
	 * payment_scripts function.
	 *
	 * Outputs scripts used for callpay payment
	 *
	 * @access public
	 */
	public function payment_scripts() {
		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		wp_enqueue_script( 'callpay', WC_Callpay_API::getSetting('app_domain') . '/ext/checkout/v2/checkout.js', '', '2.0', true );
		wp_enqueue_script( 'woocommerce_callpay', plugins_url( 'assets/js/callpay_checkout.js', WC_CALLPAY_MAIN_FILE ), array( 'callpay' ), WC_CALLPAY_VERSION, true );

		$callpay_params = ['service_url' => WC_Callpay_API::getSetting('app_domain') . "/rpp-transaction/create-from-key"];

		wp_localize_script( 'woocommerce_callpay', 'wc_callpay_params', apply_filters( 'wc_callpay_params', $callpay_params ) );
	}

	/**
	 * Process the payment
	 *
	 * @param int  $order_id Reference.
	 * @param bool $retry Should we retry on fail.
	 * @param bool $force_customer Force user creation.
	 *
	 * @throws Exception If payment will not be accepted.
	 *
	 * @return mixed
	 */
	public function process_payment( $order_id, $retry = true, $force_customer = false ) {

		ini_set('display_errors','Off'); //notices breaking json

		WC_Callpay::log("Callpay: Processing payment for order $order_id");

		/**
		 * @var $order WC_Order
		 */
		$order = wc_get_order( $order_id );

		// If order free, do nothing.
		if ($order->get_total() == 0) {
			WC_Callpay::log("Callpay: Order $order_id is free, completing payment");
			$order->payment_complete();
			// Return thank you page redirect.
			return [
				'result' => 'success',
				'redirect' => $this->get_return_url($order)
			];
		}

		$transactionID = $this->get_callpay_transaction_id();
		WC_Callpay::log("Callpay: Transaction ID from request: " . ($transactionID ? $transactionID : 'none'));
		
		//Result found, process it
		if ($transactionID != NULL) {
			WC_Callpay::log("Callpay: Processing existing transaction $transactionID for order $order_id");

			if ($order->get_status() == 'pending') {

				try {

					WC_Callpay::log("Info: Begin processing payment for order $order_id for the amount of {$order->get_total()}");
					// Make sure the transaction is successful.
					$response = WC_Callpay_API::get_transaction_data($transactionID);
					// Process valid response.
					$this->process_response($response, $order);

					// Remove cart.
					WC()->cart->empty_cart();

					do_action('wc_gateway_callpay_process_payment', $response, $order);

					// Return thank you page redirect.
					return array(
						'result' => 'success',
						'redirect' => $this->get_return_url($order)
					);

				} catch (Exception $e) {
					wc_add_notice($e->getMessage(), 'error');
					WC_Callpay::log(sprintf(__('Error: %s', 'woocommerce-gateway-callpay'), $e->getMessage()));

					if ($order->has_status(array('pending', 'failed'))) {
						$this->send_failed_order_email($order_id);
					}

					do_action('wc_gateway_callpay_process_payment_error', $e, $order);

					return array(
						'result' => 'fail',
						'redirect' => ''
					);
				}
			} else {
				// Return thank you page redirect already flagged as paid by IPN.
				return array(
					'result' => 'success',
					'redirect' => $this->get_return_url($order)
				);
			}
		}
		//Redirect if checkout not enabled
		else if ($this->checkout_enabled === 'no') {
			WC_Callpay::log("Callpay: Checkout widget disabled, creating payment key for redirect for order $order_id");

			$getPaymentKeyDataArray = [
				'amount' => $order->get_total(),
				'merchant_reference' => $this->get_order_id($order),
				'notify_url' => $this->notifyUrl."&order_id=".$order_id,
				'success_url' => $this->get_return_url( $order ),
				'error_url' => $this->notifyUrl."&order_id=".$order_id,
				'cancel_url' => $order->get_checkout_payment_url()
			];

			// Handle saved card
			if(isset($_POST["savedCard"]) && $_POST["savedCard"] == "savedCard") {
				$userId = get_current_user_id();
				$tokenData = WC_Payment_Tokens::get_customer_default_token($userId);
				if ($tokenData) {
					$card_token = $tokenData->get_token();
					$getPaymentKeyDataArray['card_token'] = $card_token;
					$getPaymentKeyDataArray['payment_type'] = 'credit_card';
					WC_Callpay::log("Callpay: Using saved card token for order $order_id: " . substr($card_token, 0, 8) . '...');
				}
			}

			try {
				$pkeyData = WC_Callpay_API::get_payment_key_data($getPaymentKeyDataArray);

				// Enhanced logging for debugging
				WC_Callpay::log("Callpay: Payment key created - Full response: " . print_r($pkeyData, true));
				WC_Callpay::log("Callpay: IPN will be sent to: " . $getPaymentKeyDataArray['notify_url']);

				// API v2 returns 'url' property
				if (!isset($pkeyData->url) || empty($pkeyData->url)) {
					WC_Callpay::log("Callpay: Payment key response missing URL property. Full response: " . print_r($pkeyData, true));
					throw new Exception('Payment key created but no redirect URL provided');
				}

				$redirect_url = $pkeyData->url;
				WC_Callpay::log("Callpay: Payment key created successfully for order $order_id, redirecting to: " . $redirect_url);

				return array(
					'result' => 'success',
					'redirect' => $redirect_url
				);

			} catch (Exception $e) {
				wc_add_notice($e->getMessage(), 'error');
				WC_Callpay::log(sprintf(__('Payment Key Error: %s', 'woocommerce-gateway-callpay'), $e->getMessage()));

				return array(
					'result' => 'fail',
					'redirect' => ''
				);
			}
		}
		else if ($this->checkout_enabled === 'yes') {
			WC_Callpay::log("Callpay: Checkout widget enabled, creating payment key for widget for order $order_id");
			
			/**
			 * @var $order WC_Order
			 */

			$getPaymentKeyDataArray = [
				'amount' => $order->get_total(),
				'merchant_reference' => $this->get_order_id($order),
				'notify_url' => $this->notifyUrl."&order_id=".$order_id,
				'success_url' => $this->get_return_url( $order ),
				'error_url' => $this->notifyUrl."&order_id=".$order_id,
				'cancel_url' => $order->get_checkout_payment_url()
			];

			// Handle saved card
			if(isset($_POST["savedCard"]) && $_POST["savedCard"] == "savedCard" ) {
				$userId = get_current_user_id();
				$tokenData = WC_Payment_Tokens::get_customer_default_token($userId);
				if ($tokenData) {
					$card_token = $tokenData->get_token();
					$getPaymentKeyDataArray['card_token'] = $card_token;
					$getPaymentKeyDataArray['payment_type'] = 'credit_card';
					WC_Callpay::log("Callpay: Using saved card token for order $order_id: " . substr($card_token, 0, 8) . '...');
				}
			}

			try {
				$pkeyData = WC_Callpay_API::get_payment_key_data($getPaymentKeyDataArray);

				// Enhanced logging for debugging
				WC_Callpay::log("Callpay: Payment key created - Full response: " . print_r($pkeyData, true));
				WC_Callpay::log("Callpay: IPN will be sent to: " . $getPaymentKeyDataArray['notify_url']);
				WC_Callpay::log("Callpay: Payment key created successfully for widget for order $order_id: " . $pkeyData->key);

				return array(
					'result' => 'success',
					'paymentKey' => $pkeyData->key
				);
			} catch (Exception $e) {
				wc_add_notice($e->getMessage(), 'error');
				WC_Callpay::log(sprintf(__('Payment Key Error: %s', 'woocommerce-gateway-callpay'), $e->getMessage()));

				return array(
					'result' => 'fail',
					'redirect' => ''
				);
			}
		}

		WC_Callpay::log("Callpay: No valid payment path found for order $order_id");
		return array(
			'result' => 'fail',
			'redirect' => ''
		);
	}

	/**
	 * Store extra meta data for an order from a Callpay Response.
	 *
	 * @param $response
	 * @param $order WC_Order
	 * @return mixed
	 * @throws Exception
	 */
	public function process_response( $response, $order ) {

		WC_Callpay::log( "Processing response: " . print_r( $response, true ) );

		if ($response->successful == 0) {
			$order->add_order_note( sprintf( __( 'Gateway Transaction Failed: (%s)', 'woocommerce-gateway-callpay' ), $response->reason ) );
			throw new Exception( __( 'Payment and order success do not correspond.', 'woocommerce-gateway-callpay' ) );
		}
		else if(floatval($response->amount) != floatval($order->get_total())) {
			WC_Callpay::log( 'Order amount ('.floatval($order->get_total()).') and payment amount ('.floatval($response->amount).') do not correspond.' );
			throw new Exception( __( 'Order amount ('.floatval($order->get_total()).') and payment amount ('.floatval($response->amount).') do not correspond.', 'woocommerce-gateway-callpay' ) );
		}

		add_post_meta( $this->get_order_id($order), '_transaction_id', $response->id, true );

		$order->add_order_note(sprintf( __( 'Callpay charge complete (Transaction ID: %s)', 'woocommerce-gateway-callpay' ), $response->id ));

		if ( $order->has_status( array( 'pending', 'failed' ) ) ) {
			if ( version_compare( WC_VERSION, '3.0', '>=' ) ) {
				// new version code
				wc_reduce_stock_levels($order);
			} else {
				$order->reduce_order_stock();
			}
		}

		// Check if order contains only virtual products
		if ( $this->order_contains_only_virtual_products( $order ) ) {
			$order->update_status( 'completed', __( 'Virtual order completed.', 'woocommerce-gateway-callpay' ) );
			WC_Callpay::log( "Order $order->id set to completed (virtual products only)" );
		} else {
			$order->update_status( 'processing', __( 'Payment received, order is being processed.', 'woocommerce-gateway-callpay' ) );
			WC_Callpay::log( "Order $order->id set to processing (contains physical products)" );
		}

		WC_Callpay::log( "Successful payment: $response->id" );

		return $response;
	}

	/**
	 * Check if order contains only virtual products
	 * 
	 * @param WC_Order $order
	 * @return bool
	 */
	private function order_contains_only_virtual_products( $order ) {
		$items = $order->get_items();
		
		if ( empty( $items ) ) {
			return false;
		}
		
		foreach ( $items as $item ) {
			$product = $item->get_product();
			
			// If product doesn't exist or is not virtual, return false
			if ( ! $product || ! $product->is_virtual() ) {
				return false;
			}
		}
		
		// All products are virtual
		return true;
	}

	public function check_ipn_response() {
		// Comprehensive IPN logging for debugging
		WC_Callpay::log("=== Callpay IPN Request Received ===");
		WC_Callpay::log("Request Method: " . $_SERVER['REQUEST_METHOD']);
		WC_Callpay::log("Request URI: " . $_SERVER['REQUEST_URI']);
		WC_Callpay::log("Request Data: " . print_r($_REQUEST, true));
		WC_Callpay::log("Remote IP: " . (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown'));
		
		if (!empty($_GET['success']) && $_GET['success'] == 'false') {
			wc_add_notice( __( 'Unfortunately your order cannot be processed as transaction has failed. Please attempt your purchase again.', 'gateway' ), 'error' );
			wp_safe_redirect( wc_get_page_permalink( 'cart' ) );
			WC_Callpay::log( __('Unfortunately your order cannot be processed as transaction has failed. Please attempt your purchase again.', 'woocommerce-gateway-callpay' ) );
		}
		
		if(!isset($_REQUEST['order_id'])) {
			WC_Callpay::log( __( 'OrderID was not specified in IPN response', 'woocommerce-gateway-callpay' ) );
			throw new Exception( __( 'OrderID was not specified in IPN response', 'woocommerce-gateway-callpay' ) );
		}

		WC_Callpay::log( __( 'EFT IPN response received '.json_encode($_REQUEST), 'woocommerce-gateway-callpay' ) );

		$order_id = $_REQUEST['order_id'];
		/**
		 * @var $order WC_Order
		 */
		$order = wc_get_order( $_REQUEST['order_id'] );
		if (!$order) {
			WC_Callpay::log(__('Invalid OrderID was specified in IPN response', 'woocommerce-gateway-callpay'));
			throw new Exception(__('Invalid OrderID was specified in IPN response', 'woocommerce-gateway-callpay'));
		}
		$userId = $order->get_user_id();
		if ($order->get_status() == 'pending') {

			$transactionID = $this->get_callpay_transaction_id();

			if ($transactionID == NULL) {
				if (isset($_REQUEST['reason']) && $_REQUEST['reason'] == 'Aborted') {
					$order->add_order_note('No transaction initialized on Gateway, Aborted webhook sent');
					$order->update_status( 'cancelled' );
				}
				WC_Callpay::log(__('No gateway transactionID specified in IPN response', 'woocommerce-gateway-callpay'));
				throw new Exception(__('No gateway transactionID specified in IPN response', 'woocommerce-gateway-callpay'));
			}

			// Make sure the transaction is successful.
			$response = WC_Callpay_API::get_transaction_data($transactionID);

			WC_Callpay::log("Info: Begin processing IPN for payment for order $order_id for the amount of {$order->get_total()}");
			$order->add_order_note(sprintf(__('Gateway IPN received : %s', 'woocommerce-gateway-callpay'), (($response->successful) ? 'SUCCESS' : 'FAILED')));

			WC_Callpay::log("Processing response: " . print_r($response, true));

			if ($response->successful == 0 && $_REQUEST['success'] == 1) {
				$order->add_order_note(sprintf(__('Gateway Transaction Failed: (%s)', 'woocommerce-gateway-callpay'), $response->reason));
				throw new Exception(__('Payment and request success do not correspond.', 'woocommerce-gateway-callpay'));
			} else if (floatval($response->amount) != floatval($order->get_total())) {
				WC_Callpay::log('Order amount (' . floatval($order->get_total()) . ') and payment amount (' . floatval($response->amount) . ') do not correspond.');
				throw new Exception(__('Order amount (' . floatval($order->get_total()) . ') and payment amount (' . floatval($response->amount) . ') do not correspond.', 'woocommerce-gateway-callpay'));
			}

			add_post_meta($this->get_order_id($order), '_transaction_id', $response->id, true);

			if ($response->successful == 1) {

				if ($order->has_status(array('pending', 'failed'))) {
					if ( version_compare( WC_VERSION, '3.0', '>=' ) ) {
						// new version code
						wc_reduce_stock_levels($order);
					} else {
						$order->reduce_order_stock();
					}
				}
				$cardData = WC_Payment_Tokens::get_customer_tokens($userId);
				$cardData = WC_Callpay_API::get_card_token_data($response->merchant_reference);

				WC_Callpay_API::store_card_token_data($userId, $cardData);

				// Check if order contains only virtual products
				if ( $this->order_contains_only_virtual_products( $order ) ) {
					$order->update_status( 'completed', __( 'Virtual order completed.', 'woocommerce-gateway-callpay' ) );
					WC_Callpay::log( "IPN: Order {$order->get_id()} set to completed (virtual products only)" );
				} else {
					$order->update_status( 'processing', __( 'Payment received, order is being processed.', 'woocommerce-gateway-callpay' ) );
					WC_Callpay::log( "IPN: Order {$order->get_id()} set to processing (contains physical products)" );
				}

				$order->add_order_note(sprintf(__('Gateway charge complete (Transaction ID: %s)', 'woocommerce-gateway-callpay'), $response->id));

				WC_Callpay::log("Successful payment: $response->id");

				do_action('wc_gateway_callpay_process_payment', $response, $order);
			} else {
				$order->add_order_note(sprintf(__('Gateway Transaction Failed: (%s)', 'woocommerce-gateway-callpay'), $response->reason));
			}
		} else {
			$order->add_order_note(sprintf(__('Transaction updated .. ignoring IPN.', 'woocommerce-gateway-callpay')));
		}
	}

	/**
	 * Send failed order email to admin.
	 *
	 * @param  int $order_id
	 */
	public function send_failed_order_email( $order_id ) {
		$emails = WC()->mailer()->get_emails();
		if ( ! empty( $emails ) && ! empty( $order_id ) ) {
			$emails['WC_Email_Failed_Order']->trigger( $order_id );
		}
	}

	/**
	 * @param $order WC_Order
	 * @return mixed
	 */
	public function get_order_id($order) {
		return method_exists( $order, 'get_id' ) ? $order->get_id() : $order->id;
	}

	/**
	 * Get the transaction ID from the request.
	 * Includes backward compatibility for older parameter names.
	 * @return string|null
	 */
	public function get_callpay_transaction_id() {
		// Check POST first (from widget)
		if ( ! empty( $_POST['callpay_transaction_id'] ) ) {
			return wc_clean( $_POST['callpay_transaction_id'] );
		}
		// Check GET second (from redirect/IPN - v2 uses transaction_id)
		if ( ! empty( $_GET['transaction_id'] ) ) {
			return wc_clean( $_GET['transaction_id'] );
		}
		// Legacy fallback for old parameter name
		if ( ! empty( $_GET['callpay_transaction_id'] ) ) {
			return wc_clean( $_GET['callpay_transaction_id'] );
		}
		return null;
	}

	/**
	 * Check if tokenization is supported (WooCommerce 2.6+)
	 * @return bool
	 */
	public function supports_tokenization() {
		return WC_Callpay_API::supports_tokenization();
	}
}