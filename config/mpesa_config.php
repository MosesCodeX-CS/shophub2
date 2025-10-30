<?php
/**
 * M-PESA Daraja API Configuration
 * Your actual credentials from Safaricom Daraja Portal
 */

// M-PESA Consumer Key (from your Ecommerce_site app)
if (!defined('MPESA_CONSUMER_KEY')) {
    define('MPESA_CONSUMER_KEY', 'mQPkMa5ytBRLE5HeanxPfgwJyMTYLkPACXTLGXjFeFtE5BPX');
}

// M-PESA Consumer Secret (from your Ecommerce_site app)
if (!defined('MPESA_CONSUMER_SECRET')) {
    define('MPESA_CONSUMER_SECRET', 'xXOg9ZB73iKaAhcTqRAbAAcZrPjdVxRMytjGtUAhVp5xq90qpN7RFvugNhWpaRgl');
}

// Lipa Na M-PESA Online Shortcode (Sandbox default)
if (!defined('MPESA_SHORTCODE')) {
    define('MPESA_SHORTCODE', '174379');
}

// Lipa Na M-PESA Online Passkey (Sandbox default)
if (!defined('MPESA_PASSKEY')) {
    define('MPESA_PASSKEY', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919');
}

// Callback URL (where M-PESA will send payment notifications)
// NGROK ACTIVE: Using live ngrok URL for callback testing
if (!defined('MPESA_CALLBACK_URL')) {
    // ACTIVE NGROK URL - Safaricom will send callbacks here
    define('MPESA_CALLBACK_URL', 'https://lifelessly-nonconsumptive-ricardo.ngrok-free.dev/ShopHub/api/mpesa_callback.php');
    
    // For localhost only (when ngrok is off):
    // define('MPESA_CALLBACK_URL', 'http://localhost/Ecommerce_Page/api/mpesa_callback.php');
}

// Environment
if (!defined('MPESA_ENVIRONMENT')) {
    define('MPESA_ENVIRONMENT', 'sandbox'); // Options: 'sandbox', 'live', 'demo'
}

// Demo Mode - Allows any phone number for UI testing (no real API calls)
// Set to true to test UI with any phone number without calling Safaricom API
if (!defined('MPESA_DEMO_MODE')) {
    define('MPESA_DEMO_MODE', false); // ✅ DEMO MODE ENABLED - Test with any phone number!
}

// API URLs
if (!defined('MPESA_SANDBOX_URL')) {
    define('MPESA_SANDBOX_URL', 'https://sandbox.safaricom.co.ke');
}
if (!defined('MPESA_LIVE_URL')) {
    define('MPESA_LIVE_URL', 'https://api.safaricom.co.ke');
}

// Get base URL based on environment
function getMpesaBaseUrl() {
    return 'https://sandbox.safaricom.co.ke';
}
?>
