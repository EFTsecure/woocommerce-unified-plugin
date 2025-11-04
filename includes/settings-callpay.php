<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return apply_filters( 'wc_enterprise_settings',
	array(
		'enabled' => array(
			'title'       => __( 'Enable/Disable', 'woocommerce-gateway-callpay' ),
			'label'       => __( "Enable Callpay's Unified Payment Gateway", 'woocommerce-gateway-callpay' ),
			'type'        => 'checkbox',
			'description' => '',
			'default'     => 'no'
		),
		'checkout_enabled' => array(
			'title'       => __( 'Enable Checkout Widget', 'woocommerce-gateway-callpay' ),
			'label'       => __( 'Enable javascript popup instead of redirect (Classic checkout only)', 'woocommerce-gateway-callpay' ),
			'type'        => 'checkbox',
			'description' => __( 'Note: JavaScript popup is only available in classic checkout. Block checkout will always use redirect.', 'woocommerce-gateway-callpay' ),
			'default'     => 'no',
			'desc_tip'    => false,
		),
		'title' => array(
			'title'       => __( 'Title', 'woocommerce-gateway-callpay' ),
			'type'        => 'text',
			'description' => __( 'This controls the title which the user sees during checkout.', 'woocommerce-gateway-callpay' ),
			'default'     => __( "Callpay's Unified Payment Gateway", 'woocommerce-gateway-callpay' ),
			'desc_tip'    => true,
		),
		'description' => array(
			'title'       => __( 'Description', 'woocommerce-gateway-callpay' ),
			'type'        => 'text',
			'description' => __( 'This controls the description which the user sees during checkout.', 'woocommerce-gateway-callpay' ),
			'default'     => __( 'Select a payment option below.', 'woocommerce-gateway-callpay'),
			'desc_tip'    => true,
		),
		
		// API Credentials Section
		'api_credentials_title' => array(
			'title'       => __( 'API Credentials', 'woocommerce-gateway-callpay' ),
			'type'        => 'title',
			'description' => __( 'Enter your Callpay API v2 credentials. Get these from your Callpay account dashboard.', 'woocommerce-gateway-callpay' ),
		),
		'org_id' => array(
			'title'       => __( 'Organisation ID', 'woocommerce-gateway-callpay' ),
			'type'        => 'text',
			'description' => __( 'Get your Organisation ID from your Callpay account dashboard.', 'woocommerce-gateway-callpay' ),
			'default'     => '',
			'desc_tip'    => true,
			'placeholder' => __( 'e.g., 12345', 'woocommerce-gateway-callpay' ),
		),
		'api_salt' => array(
			'title'       => __( 'API Salt', 'woocommerce-gateway-callpay' ),
			'type'        => 'password',
			'description' => __( 'Set this in Settings > General > Api Salt field in your Callpay account. Must be alphanumeric.', 'woocommerce-gateway-callpay' ),
			'default'     => '',
			'desc_tip'    => true,
			'placeholder' => __( 'Enter your API salt key', 'woocommerce-gateway-callpay' ),
		),
		
		// White Label Section
		'white_label_title' => array(
			'title'       => __( 'White Label Settings', 'woocommerce-gateway-callpay' ),
			'type'        => 'title',
			'description' => __( 'Configure custom domain for white label implementation. Leave disabled to use standard Callpay domain.', 'woocommerce-gateway-callpay' ),
		),
		'white_label_enabled' => array(
			'title'       => __( 'Enable White Label', 'woocommerce-gateway-callpay' ),
			'label'       => __( 'Use custom domain for payment processing', 'woocommerce-gateway-callpay' ),
			'type'        => 'checkbox',
			'description' => __( 'Enable this to use your own branded domain for payment processing.', 'woocommerce-gateway-callpay' ),
			'default'     => 'no',
			'desc_tip'    => true,
		),
		'white_label_domain' => array(
			'title'       => __( 'White Label Domain', 'woocommerce-gateway-callpay' ),
			'type'        => 'text',
			'description' => __( 'Enter your white label domain without https:// or paths. <br><strong>Valid examples:</strong> payments.yourcompany.com, gateway.example.org<br><strong>Invalid examples:</strong> https://payments.com, payments.com/gateway', 'woocommerce-gateway-callpay' ),
			'default'     => '',
			'desc_tip'    => false,
			'placeholder' => __( 'payments.yourcompany.com', 'woocommerce-gateway-callpay' ),
			'custom_attributes' => array(
				'pattern' => '[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}',
			),
		),
		
		// Advanced Settings
		'advanced_title' => array(
			'title'       => __( 'Advanced Settings', 'woocommerce-gateway-callpay' ),
			'type'        => 'title',
			'description' => '',
		),
		'logging' => array(
			'title'       => __( 'Logging', 'woocommerce-gateway-callpay' ),
			'label'       => __( 'Log debug messages', 'woocommerce-gateway-callpay' ),
			'type'        => 'checkbox',
			'description' => __( 'Save debug messages to the WooCommerce System Status log.', 'woocommerce-gateway-callpay' ),
			'default'     => 'no',
			'desc_tip'    => true,
		),
	)
);