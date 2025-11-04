=== WooCommerce Callpay Unified Payment Gateway ===
Contributors: callpay
Tags: eft, callpay, woocommerce, payment gateway, south africa, instant eft, blocks, white label
Requires at least: 4.4
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 2.0.0
License: MIT

Take EFT and credit card payments on your WooCommerce store using Callpay's Unified Payment Gateway with full WooCommerce Blocks support.

== Description ==

**WooCommerce Callpay Unified Payment Gateway** allows you to accept secure EFT and credit card payments directly into your bank account using Callpay's advanced payment platform.

= Key Features =

* **EFT Payments**: Accept payments from all major South African banks (ABSA, Standard Bank, Investec, FNB, Nedbank)
* **Credit Card Processing**: Full credit card payment support with tokenization
* **WooCommerce Blocks Support**: Native integration with the new WooCommerce checkout blocks
* **Dual Checkout Modes**: Choose between secure redirect or JavaScript popup (classic checkout)
* **Saved Payment Methods**: Allow customers to save cards for faster future payments
* **White Label Support**: Use your own branded domain for payment processing
* **Multi-Currency**: Supports ZAR and NAD currencies
* **Advanced Security**: API v2 with enhanced token-based authentication
* **Real-time Processing**: Instant payment confirmation and order updates

= Supported Banks =
* ABSA
* Standard Bank  
* Investec
* First National Bank (FNB)
* Nedbank

= Requirements =
* WooCommerce >= 2.2.0
* PHP >= 7.4
* cURL extension
* Valid Callpay account with API v2 credentials

= White Label Features =
Configure your own branded domain for a seamless customer experience. Perfect for agencies and businesses wanting complete brand control.

= API Version 2 =
This version uses Callpay's API v2 with enhanced security features including token-based authentication. If you're upgrading from v1, you'll need to update your credentials.

== Installation ==

1. **Manual Installation**
   * Download the plugin zip file
   * Upload to wp-content/plugins/ directory
   * Extract the files
   * Activate the plugin through WordPress Admin > Plugins

2. **Setup**
   * Go to WooCommerce > Settings > Payments > Callpay Unified Payment Gateway
   * Enter your Organisation ID and API Salt from your Callpay account
   * Configure your preferred settings
   * Save settings

== Configuration ==

= Basic Setup =
1. Navigate to **WooCommerce > Settings > Payments > Callpay Unified Payment Gateway**
2. Enable the payment method
3. Enter your **Organisation ID** (from your Callpay dashboard)
4. Enter your **API Salt** (configured in your Callpay account settings)
5. Set your preferred **Title** and **Description** for customers
6. Choose between redirect mode or JavaScript popup (classic checkout only)
7. Save your settings

= White Label Configuration =
1. Check **Enable White Label** 
2. Enter your custom domain (e.g., payments.yourcompany.com)
3. Ensure your domain is properly configured to point to Callpay's servers
4. Save settings

= Advanced Options =
* **Enable Checkout Widget**: JavaScript popup for classic checkout (blocks always use redirect)
* **Logging**: Enable debug logging for troubleshooting
* **Tokenization**: Automatic saved payment methods for returning customers

== Frequently Asked Questions ==

= What is the difference between redirect and popup modes? =
* **Redirect Mode**: Customer is taken to a secure payment page (works with both classic and blocks checkout)
* **Popup Mode**: Payment form opens in a JavaScript popup window (classic checkout only)

= Does this work with WooCommerce Blocks? =
Yes! Version 2.0.0 includes full support for the new WooCommerce checkout blocks. Blocks checkout uses secure redirect mode for optimal security and compatibility.

= Which currencies are supported? =
Currently supports South African Rand (ZAR) and Namibian Dollar (NAD).

= How do saved payment methods work? =
Customers can securely save their card details during checkout for faster future payments. All card data is tokenized and stored securely by Callpay.

= Is this plugin secure? =
Yes, the plugin uses Callpay's secure API v2 with token-based authentication. No sensitive payment data is stored on your website.

= I'm upgrading from version 1.x, what do I need to do? =
Version 2.0 uses new API v2 credentials. You'll need to:
1. Get your Organisation ID from your Callpay dashboard
2. Configure your API Salt in your Callpay account settings
3. Update your plugin settings with these new credentials
The old username/password authentication is no longer supported.

= Why are my orders staying in pending status? =
This usually means the IPN (webhook) is not being received. Check:
1. Enable logging in plugin settings
2. Check WooCommerce > Status > Logs for IPN entries
3. Ensure your notify_url is using HTTPS
4. Verify your firewall isn't blocking Callpay's webhook requests
5. Contact Callpay support if the issue persists

= Where can I get support? =
* Check the plugin documentation
* Enable logging and check WooCommerce logs
* Contact Callpay support at support@callpay.com

== Screenshots ==

1. Plugin settings page with API configuration
2. Classic checkout with Callpay Unified Payment Gateway payment option
3. WooCommerce Blocks checkout integration
4. White label payment page example
5. Saved payment methods in customer account
6. Admin order view showing transaction details

== Changelog ==

= 2.0.0 - 2025.11.04 =
* **Major Update**: Upgraded to API v2 with enhanced security
* **New**: Full WooCommerce Blocks checkout support
* **New**: White label domain support for custom branding
* **New**: Enhanced token-based authentication (replaces username/password)
* **New**: Improved error handling and logging
* **New**: Better admin interface with field validation
* **New**: Comprehensive IPN debugging for troubleshooting
* **New**: Migration notice for users upgrading from v1
* **Updated**: Modern WordPress coding standards
* **Updated**: Enhanced security measures
* **Updated**: Consistent order status handling (virtual products = completed, physical = processing)
* **Fixed**: White label domain validation (PHP compatibility issue)
* **Fixed**: Order status inconsistency between payment flows
* **Fixed**: Compatibility with latest WooCommerce versions
* **Fixed**: Various checkout flow improvements
* **Security**: Removed unsafe eval() from legacy widget code
* **Security**: Enhanced domain validation for white label
* **Security**: Improved token-based authentication
* **Note**: Migration required from v1 API credentials to org_id/api_salt

= 1.0.5 - 2020.05.21 =
* WooCommerce 3.x support
* Checkout bug fixes

= 1.0.3 - 2017.05.05 =
* Additional validation bug fixes
* Added webhook support
* Added redirect support and option to enable checkout
* Precreate order for checkout widget

= 1.0.2 - 2017.03.07 =
* Validation bug fixes

= 1.0.1 - 2016.12.15 =
* Compatibility fixes

= 1.0.0 - 2016.11.29 =
* First release

== Upgrade Notice ==

= 2.0.0 =
Major update with API v2 and WooCommerce Blocks support. After updating, you'll need to reconfigure your API credentials using the new Organisation ID and API Salt fields. The old username/password authentication is no longer supported. Please update your credentials immediately after upgrading to ensure uninterrupted payment processing.

= 1.0.5 =
Important update for WooCommerce 3.x compatibility. Recommended for all users.

== Additional Info ==

= Getting Started =
1. Sign up for a Callpay account at https://www.callpay.com
2. Get your Organisation ID from the dashboard
3. Configure your API Salt in account settings
4. Install and configure this plugin
5. Test with a small transaction before going live

= Documentation =
Full documentation is available at https://docs.callpay.com/woocommerce

= Support =
For technical support, please contact support@callpay.com

= Developer Resources =
* GitHub Repository: https://github.com/EFTsecure/woocommerce-unified-plugin

== Privacy Policy ==

This plugin connects to Callpay's payment processing servers to handle transactions. When a customer makes a payment:
* Transaction data is sent to Callpay's secure servers
* Customer payment information is processed by Callpay (PCI compliant)
* No sensitive card data is stored on your WordPress site
* Transaction tokens may be stored for saved payment methods

For more information, see Callpay's privacy policy at https://www.callpay.com/privacy-policy/