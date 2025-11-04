# WooCommerce Callpay Unified Payment Gateway

[![WordPress Plugin Version](https://img.shields.io/badge/version-2.0.0-blue.svg)](https://github.com/Callpay/woocommerce-enterprise)
[![WooCommerce Compatibility](https://img.shields.io/badge/WooCommerce-2.2%2B-purple.svg)](https://woocommerce.com/)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

**Enterprise-grade payment gateway for WooCommerce with instant EFT and credit card processing**

Accept secure payments from all major South African banks directly into your account using Callpay's advanced payment platform. Now with full WooCommerce Blocks support and white label capabilities.

## 🚀 Features

### Payment Processing
- **Instant EFT Payments** - All major SA banks (ABSA, Standard Bank, Investec, FNB, Nedbank)
- **Credit Card Processing** - Full credit card support with PCI compliance
- **Real-time Processing** - Instant payment confirmation and order updates
- **Multi-Currency Support** - ZAR and NAD currencies

### Modern Integration
- **WooCommerce Blocks Support** - Native integration with new checkout blocks
- **Dual Checkout Modes** - Secure redirect or JavaScript popup (classic only)
- **API v2** - Enhanced security with token-based authentication
- **White Label** - Use your own branded domain for payments

### Customer Experience
- **Saved Payment Methods** - Secure tokenization for returning customers
- **Mobile Optimized** - Responsive design for all devices
- **One-Click Payments** - Fast checkout for saved payment methods
- **Bank-Grade Security** - Advanced fraud protection and encryption

## 📋 Requirements

- **WordPress**: 4.4 or higher
- **WooCommerce**: 2.2.0 or higher  
- **PHP**: 7.4 or higher
- **cURL**: PHP extension required
- **Callpay Account**: Valid account with API v2 credentials

## 🔧 Installation

### Manual Installation
```bash
# Download and extract
wget https://github.com/EFTsecure/woocommerce-unified-plugin/main.zip
unzip main.zip

# Upload to WordPress
cp -r woocommerce-unified-plugin/ /path/to/wordpress/wp-content/plugins/woocommerce-callpay-unified-payment-gateway/

# Activate through WordPress admin or WP-CLI
wp plugin activate woocommerce-callpay-unified-payment-gateway
```

## ⚙️ Configuration

### Basic Setup
1. Navigate to **WooCommerce > Settings > Payments > Callpay Unified Payment Gateway**
2. **Enable** the payment method
3. Enter your **Organisation ID** (from Callpay dashboard)
4. Enter your **API Salt** (configure in Callpay account settings)
5. Set customer-facing **Title** and **Description**
6. Choose **Checkout Mode**:
   - **Redirect**: Secure payment page (works with blocks + classic)
   - **Popup**: JavaScript modal (classic checkout only)
7. **Save** your settings

### White Label Setup
```php
// Enable white label in settings
Enable White Label: ✓
White Label Domain: payments.yourcompany.com
```

### API Credentials
Get your credentials from your Callpay account dashboard:
```
Organisation ID: Your numeric org ID
API Salt: Your secure salt key (alphanumeric)
```

## 🗂️ Architecture

### Payment Flow
```
Customer Checkout
    ↓
[Classic or Blocks Checkout]
    ↓
Payment Key Generation
    ↓
[Redirect Mode] → Callpay Payment Page → Order Completion
    OR
[Popup Mode] → Modal Widget → Order Completion
    ↓
IPN Webhook → Order Status Update
```

### API Integration
- **Authentication**: Token-based with org_id + api_salt (SHA256)
- **Endpoints**: API v2 with enhanced security
- **Webhooks**: Real-time payment notifications
- **Tokenization**: Secure card storage for repeat customers

## 💻 Development

### File Structure
```
woocommerce-callpay-unified-payment-gateway/
├── includes/
│   ├── class-wc-gateway-callpay.php      # Main gateway class
│   ├── class-wc-callpay-api.php          # API integration
│   ├── class-wc-callpay-blocks.php       # Blocks support
│   └── settings-callpay.php              # Admin settings
├── assets/
│   └── js/
│       ├── callpay_checkout.js           # Classic checkout
│       ├── callpay-blocks.js             # Blocks integration
│       └── callpay-blocks.asset.php      # Asset dependencies
└── woocommerce-gateway-callpay.php       # Main plugin file
```

### Hooks and Filters

#### Actions
```php
// Payment processing
do_action('wc_gateway_callpay_process_payment', $response, $order);
do_action('wc_gateway_callpay_process_payment_error', $exception, $order);

// Admin
do_action('woocommerce_credit_card_form_start', 'callpay');
```

#### Filters
```php
// Customize settings
add_filter('wc_enterprise_settings', 'customize_callpay_settings');

// Modify API requests
add_filter('woocommerce_callpay_request_body', 'modify_request_data', 10, 2);

// Custom parameters
add_filter('wc_callpay_params', 'customize_js_params');
```

### Local Development

#### Environment Setup
```bash
# Clone repository
git clone https://github.com/EFTsecure/woocommerce-unified-plugin.git
cd woocommerce-enterprise

# Create local config (optional)
cp includes/local-config.example.php includes/local-config.php
```

#### Local Configuration
```php
// includes/local-config.php
<?php
return [
    'api_endpoint' => 'https://agent.callpay.com/api/v2/',
    'app_domain' => 'https://agent.callpay.com'
];
```

## 🔒 Security

### Best Practices
- API credentials are stored securely in WordPress options
- All payment data is processed on Callpay's PCI-compliant servers
- No sensitive card data is stored on your website
- Token-based authentication prevents credential exposure
- Regular security updates and vulnerability patches

### White Label Security
- SSL/TLS encryption required for custom domains
- Domain validation prevents malicious redirects
- Secure token passing between domains

## 🧪 Testing

### Test Mode
Configure test credentials in your Callpay dashboard for development:
```php
// Test credentials
Organisation ID: [Test Org ID]
API Salt: [Test API Salt]
```

### Manual Testing Checklist
- [ ] Plugin activation/deactivation
- [ ] Settings validation and saving
- [ ] Classic checkout (redirect mode)
- [ ] Classic checkout (popup mode)
- [ ] Blocks checkout integration
- [ ] Payment processing and webhooks
- [ ] Saved payment methods
- [ ] White label domain switching
- [ ] Error handling and logging

## 📚 Logging & Debugging

### Enable Logging
1. Go to **WooCommerce > Settings > Payments > Callpay**
2. Check **"Log debug messages"**
3. Save settings

### View Logs
1. Go to **WooCommerce > Status > Logs**
2. Select log file starting with `woocommerce-gateway-callpay`

### Common Issues

#### Transactions Staying Pending
```bash
# Check IPN logs for:
=== Callpay IPN Request Received ===
Request Method: POST
Request URI: ...
```

If no IPN entries found:
1. Verify notify_url is HTTPS
2. Check Callpay webhook configuration
3. Verify firewall isn't blocking Callpay IP addresses

#### White Label Domain Issues
```bash
# Check logs for validation messages:
White label domain validation passed: payments.yourcompany.com
White label domain active: payments.yourcompany.com
```

### Development Workflow
1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📞 Support

### Get Help
- **Issues**: [GitHub Issues](https://github.com/EFTsecure/woocommerce-unified-plugin/issues)
- **Email**: support@callpay.com

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🏷️ Changelog

### [2.0.0] - 2025-11-04
#### Added
- Full WooCommerce Blocks support
- White label domain configuration
- API v2 with token-based authentication
- Enhanced error handling and logging
- Modern WordPress coding standards
- Comprehensive IPN debugging
- Migration notice for v1 users

#### Changed
- **BREAKING**: Replaced username/password with org_id/api_salt authentication
- Improved admin interface with better validation
- Enhanced security measures
- Consistent order status handling for virtual/physical products

#### Fixed
- White label domain validation (PHP compatibility)
- Order status inconsistency between flows
- Compatibility with latest WooCommerce versions
- Various checkout flow improvements

#### Security
- Enhanced domain validation for white label
- Improved token-based authentication

### [1.0.5] - 2020-05-21
- WooCommerce 3.x support
- Checkout bug fixes

### [1.0.0] - 2016-11-29
- First release

---

**Made with ❤️ by [OneGate](https://onegate.co.za)**