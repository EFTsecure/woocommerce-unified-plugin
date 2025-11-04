<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WC_Callpay_API class.
 *
 * Communicates with WooCommerce Callpay Unified Payment Gateway API V2.
 */
class WC_Callpay_API {

	/**
	 * API Salt value.
	 * @var string
	 */
	private static $api_salt = '';

	/**
	 * Organisation ID.
	 * @var string
	 */
	private static $org_id = '';

	private static $settings = [
		'api_endpoint' => 'https://agent.callpay.com/api/v2/',
		'app_domain' => 'https://agent.callpay.com'
	];

	/**
	 * @param $setting
	 * @return mixed|null
	 */
	public static function getSetting($setting) {
		$settings = self::$settings;
		if ( file_exists( dirname( __FILE__ ) . '/local-config.php' ) ) {
			$settings = array_merge($settings, require(dirname( __FILE__ ) . '/local-config.php'));
		}

		// Check for white label settings
		$options = get_option( 'woocommerce_callpay_settings' );
		if ( isset($options['white_label_enabled']) && $options['white_label_enabled'] === 'yes' && !empty($options['white_label_domain']) ) {
			$white_label_domain = $options['white_label_domain'];
			if ( self::validate_white_label_domain($white_label_domain) ) {
				$settings['api_endpoint'] = 'https://' . $white_label_domain . '/api/v2/';
				$settings['app_domain'] = 'https://' . $white_label_domain;
				WC_Callpay::log( 'White label domain active: ' . $white_label_domain );
			}
		}

		if (isset($settings[$setting])) {
			return $settings[$setting];
		}
		return null;
	}

	/**
	 * Validate white label domain format
	 * @param string $domain
	 * @return bool
	 */
	private static function validate_white_label_domain($domain) {
		// Remove whitespace
		$domain = trim($domain);
		
		// Check if empty (optional field)
		if (empty($domain)) {
			return true;
		}
		
		// Check for protocols
		if (preg_match('/^https?:\/\//', $domain)) {
			WC_Callpay::log( 'White label domain validation failed: contains protocol - ' . $domain );
			return false;
		}
		
		// Check for paths
		if (strpos($domain, '/') !== false) {
			WC_Callpay::log( 'White label domain validation failed: contains path - ' . $domain );
			return false;
		}
		
		// Validate domain format using regex (FILTER_VALIDATE_DOMAIN doesn't exist in PHP)
		if (!preg_match('/^([a-z0-9]([a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i', $domain)) {
			WC_Callpay::log( 'White label domain validation failed: invalid format - ' . $domain );
			return false;
		}
		
		WC_Callpay::log( 'White label domain validation passed: ' . $domain );
		return true;
	}

	/**
	 * Set api salt.
	 * @param string $api_salt
	 */
	public static function set_api_salt( $api_salt ) {
		self::$api_salt = $api_salt;
	}

	/**
	 * Get api salt.
	 * @return string
	 */
	public static function get_api_salt() {
		if ( ! self::$api_salt ) {
			$options = get_option( 'woocommerce_callpay_settings' );

			if ( isset($options['api_salt'])) {
				self::set_api_salt( $options['api_salt']  );
			}
		}
		return self::$api_salt;
	}

	/**
	 * Set organisation ID.
	 * @param string $org_id
	 */
	public static function set_org_id( $org_id ) {
		self::$org_id = $org_id;
	}

	/**
	 * Get organisation ID.
	 * @return string
	 */
	public static function get_org_id() {
		if ( ! self::$org_id ) {
			$options = get_option( 'woocommerce_callpay_settings' );

			if ( isset($options['org_id'])) {
				self::set_org_id( $options['org_id']  );
			}
		}
		return self::$org_id;
	}

	/**
	 * Generate auth token for API V2
	 * @return string
	 */
	private static function generate_auth_token() {
		$timestamp = time();
		$salt = self::get_api_salt();
		$org_id = self::get_org_id();
		
		$token_string = $salt . '_' . $org_id . '_' . $timestamp;
		$auth_token = hash('sha256', $token_string);
		
		return [
			'auth_token' => $auth_token,
			'timestamp' => $timestamp,
			'org_id' => $org_id
		];
	}

	/**
	 * Send the request to WooCommerce Callpay Unified Payment Gateway's API V2
	 *
	 * @param mixed $request
	 * @param string $api
	 * @param string $method
	 * @return array|WP_Error
	 */
	public static function request( $request, $api = '', $method = 'POST' ) {
		// Set default API endpoint if not provided
		if (empty($api)) {
			$api = 'organisation/' . self::get_org_id() . '/services';
		}
		
		$url = self::getSetting('api_endpoint') . $api;
		WC_Callpay::log( "{$api} request to ".$url . ' ' . print_r( $request, true ) );

		// Generate auth token for V2
		$auth_data = self::generate_auth_token();

		// Prepare request body based on method and data type
		$body = '';
		$content_type = 'application/json';
		
		if ($method === 'POST' && is_array($request) && !empty($request)) {
			// For POST requests with data, send as URL-encoded form data
			$body = http_build_query($request);
			$content_type = 'application/x-www-form-urlencoded';
		} elseif ($method === 'POST' && is_string($request)) {
			$body = $request;
			$content_type = 'application/x-www-form-urlencoded';
		}

		$response = wp_remote_request(
			$url,
			array(
				'method'        => $method,
				'headers'       => array(
					'Auth-Token'    => $auth_data['auth_token'],
					'Org-Id'        => $auth_data['org_id'],
					'Timestamp'     => $auth_data['timestamp'],
					'Content-Type'  => $content_type
				),
				'body'       => $body,
				'timeout'    => 70,
				'user-agent' => 'WooCommerce ' . WC()->version,
				'x-domain' => home_url( '/' )
			)
		);

		if (is_wp_error($response)) {
			WC_Callpay::log( "WP Error: ".$response->get_error_message());
			return $response;
		}

		WC_Callpay::log( "Response: ".json_encode($response));

		$parsed_response = json_decode( $response['body'] );

		if(empty( $response['body'] ) ) {
			WC_Callpay::log( "Error Response: " . print_r( $response, true ) );
			return new WP_Error( 'callpay_error', __( 'There was a problem connecting to the payment gateway.', 'woocommerce-gateway-callpay' ) );
		}

		if ( is_wp_error( $response )) {
			WC_Callpay::log( "Error Response: " . print_r( $response, true ) );
			return new WP_Error( 'callpay_error', __( 'There was a problem connecting to the payment gateway.', 'woocommerce-gateway-callpay' ) );
		}

		// Handle response
		return $parsed_response;
	}

	/**
	 * Test API connection by getting services (replaces token validation)
	 *
	 * @return mixed
	 * @throws Exception
	 */
	public static function test_connection() {
		$org_id = self::get_org_id();
		$response = self::request( '', 'organisation/' . $org_id . '/services', 'GET' );
		if ( is_wp_error( $response ) ) {
			WC_Callpay::log( 'Callpay Connection Test Error: '.$response->get_error_message() );
			throw new Exception('Callpay Connection Test: '.$response->get_error_message());
		}
		return $response;
	}

	/**
	 * @param $transaction_id
	 * @return stdClass|WP_Error
	 * @throws Exception
	 */
	public static function get_transaction_data($transaction_id) {
		$org_id = self::get_org_id();
		$response = self::request('', 'gateway-transaction/'.$transaction_id, 'GET');
		if ( is_wp_error( $response ) ) {
			WC_Callpay::log( 'Callpay Transaction API Error: '.$response->get_error_message() );
		}
		return $response;
	}

	/**
	 * Fetches a payment key (updated for V2)
	 *
	 * @param $data array
	 * @return stdClass|WP_Error
	 * @throws Exception
	 */
	public static function get_payment_key_data($data = []) {
		WC_Callpay::log( 'Callpay: Payment key data before request: ' . print_r($data, true) );
		
		// Set payment type based on card token presence
		if(!empty($data['card_token'])) {
			$data['payment_type'] = 'credit_card';
		} else {
			$data['payment_type'] = [
				'eft',
				'credit_card'
			];
		}
		
		// Use the correct V2 endpoint
		$query = http_build_query($data);
		$response = self::request( $query, 'payment-key', 'POST' );
		
		if ( is_wp_error( $response ) ) {
			WC_Callpay::log( 'Callpay Payment Key API Error: '.$response->get_error_message() );
			throw new Exception('Callpay Payment Key: '.$response->get_error_message());
		}
		
		// Check if response indicates an error
		if (isset($response->status) && $response->status >= 400) {
			WC_Callpay::log( 'Callpay Payment Key API Error: ' . $response->message );
			throw new Exception('Callpay Payment Key: ' . $response->message);
		}
		
		return $response;
	}

	/**
	 * Get card token data
	 * @param $reference
	 * @return stdClass|WP_Error
	 */
	public static function get_card_token_data($reference) {
		$org_id = self::get_org_id();
		$response = self::request('', 'customer-token/' . $reference, 'GET');
		if ( is_wp_error( $response ) ) {
			WC_Callpay::log( 'Callpay Card Token API Error: '.$response->get_error_message() );
		}
		return $response;
	}

	/**
	 * Store card token data using WooCommerce token system
	 * @param $userId
	 * @param $cardData
	 */
	public static function store_card_token_data($userId, $cardData) {
		if (!empty($cardData->guid)) {
			// Get last4 safely
			if (!empty($cardData->pan)) {
				$last4 = substr($cardData->pan, -4);
			} elseif (!empty($cardData->last_four)) {
				$last4 = $cardData->last_four;
			} else {
				$last4 = '0000'; // fallback if nothing provided
			}

			$token = new WC_Payment_Token_CC();
			$token->set_token($cardData->guid); // Token comes from payment processor
			$token->set_gateway_id('callpay');
			$token->set_last4($last4);

			// Validate expiry date
			$time = explode('-', $cardData->expiry_date);
			$month = isset($time[0]) && is_numeric($time[0]) ? $time[0] : '01';
			$year  = isset($time[1]) && is_numeric($time[1]) ? $time[1] : date('Y');

			$token->set_expiry_month($month);
			$token->set_expiry_year($year);

			$token->set_card_type('savedCard');
			$token->set_user_id($userId);
			$token->save();

			// Set this token as the users new default token
			WC_Payment_Tokens::set_users_default($userId, $token->get_id());

			// Log what was stored
			WC_Callpay::log("Stored card token for user {$userId} with last4 {$last4}, exp {$month}/{$year}");
		} else {
			WC_Callpay::log("Card token data missing guid for user {$userId}, skipping save.");
		}
	}

	/**
	 * Check if tokenization is supported (WooCommerce 2.6+)
	 * @return bool
	 */
	public static function supports_tokenization() {
		$versionValue = false;
		if (version_compare(WC_VERSION, '2.6', '>=')) {
			$versionValue = true;
		}
		return $versionValue;
	}
}