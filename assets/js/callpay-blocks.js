// Debug mode - set to true to enable console logging
const CALLPAY_DEBUG = false;

// Debug logging helper
const debugLog = (message, data) => {
    if (CALLPAY_DEBUG) {
        if (data !== undefined) {
            console.log('Callpay Blocks: ' + message, data);
        } else {
            console.log('Callpay Blocks: ' + message);
        }
    }
};

debugLog('Script loaded');
debugLog('window.wc available:', typeof window.wc);
debugLog('wcBlocksRegistry available:', typeof window.wc?.wcBlocksRegistry);
debugLog('wcSettings available:', typeof window.wc?.wcSettings);

if (typeof window.wc?.wcBlocksRegistry?.registerPaymentMethod === 'function') {
    const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
    const { getSetting } = window.wc.wcSettings;
    const { __ } = window.wp.i18n;
    const { decodeEntities } = window.wp.htmlEntities;

    debugLog('Getting settings...');
    const settings = getSetting( 'callpay_data', {} );
    debugLog('Settings received:', settings);

    const defaultLabel = __( 'Callpay Payment Gateway', 'woocommerce-gateway-callpay' );
    const label = decodeEntities( settings.title ) || defaultLabel;

    debugLog('Label:', label);

    /**
     * Content component for Callpay
     */
    const Content = () => {
        debugLog('Rendering content component');
        
        // Show redirect notice if checkout widget is enabled in classic but blocks only supports redirect
        const showRedirectNotice = settings.checkout_enabled === 'yes';
        
        return React.createElement(
            'div', 
            {}, 
            [
                React.createElement(
                    'div',
                    { key: 'description' },
                    decodeEntities( settings.description || 'Select a payment option below.' )
                ),
                showRedirectNotice && React.createElement(
                    'div',
                    { 
                        key: 'notice',
                        style: { 
                            marginTop: '10px', 
                            padding: '8px 12px', 
                            backgroundColor: '#f0f0f1', 
                            borderLeft: '4px solid #72aee6',
                            fontSize: '14px'
                        }
                    },
                    __( 'Note: Block checkout uses secure redirect. JavaScript popup is only available in classic checkout.', 'woocommerce-gateway-callpay' )
                )
            ]
        );
    };

    /**
     * Label component for Callpay
     */
    const Label = ( props ) => {
        debugLog('Rendering label component with props:', props);
        if (props.components && props.components.PaymentMethodLabel) {
            return React.createElement( props.components.PaymentMethodLabel, { text: label } );
        }
        // Fallback if PaymentMethodLabel is not available
        return React.createElement('span', {}, label);
    };

    /**
     * Callpay payment method config object.
     */
    const CallpayPaymentMethod = {
        name: 'callpay',
        label: React.createElement( Label ),
        content: React.createElement( Content ),
        edit: React.createElement( Content ),
        canMakePayment: () => {
            debugLog('canMakePayment called');
            return true;
        },
        ariaLabel: label,
        supports: {
            features: settings.supports || ['products'],
        },
    };

    debugLog('Registering payment method:', CallpayPaymentMethod);

    try {
        registerPaymentMethod( CallpayPaymentMethod );
        debugLog('Payment method registered successfully');
    } catch (error) {
        console.error('Callpay Blocks: Error registering payment method:', error);
    }
} else {
    console.error('Callpay Blocks: registerPaymentMethod function not available');
    if (CALLPAY_DEBUG) {
        console.error('Callpay Blocks: Available functions:', Object.keys(window.wc?.wcBlocksRegistry || {}));
    }
}