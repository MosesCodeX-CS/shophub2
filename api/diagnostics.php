<?php
/**
 * M-PESA Integration Diagnostics Tool
 * Place in: api/diagnostics.php
 * Access: http://localhost/Ecommerce_Page/api/diagnostics.php
 */

require_once '../config/database.php';
require_once '../config/config.php';
require_once '../config/mpesa_config.php';

$checks = [];
$allGood = true;

// 1. Check Database Connection
try {
    $conn = getDBConnection();
    $checks['database'] = ['status' => 'OK', 'message' => 'Database connection successful'];
} catch (Exception $e) {
    $checks['database'] = ['status' => 'ERROR', 'message' => $e->getMessage()];
    $allGood = false;
}

// 2. Check Orders Table Structure
if (isset($conn)) {
    $result = $conn->query("SHOW COLUMNS FROM orders LIKE 'checkout_request_id'");
    if ($result->num_rows > 0) {
        $checks['db_structure'] = ['status' => 'OK', 'message' => 'Orders table has required columns'];
    } else {
        $checks['db_structure'] = ['status' => 'WARNING', 'message' => 'Missing checkout_request_id column. Run database_updates.sql'];
        $allGood = false;
    }
}

// 3. Check Logs Directory
$logsDir = __DIR__ . '/../logs';
if (is_dir($logsDir) && is_writable($logsDir)) {
    $checks['logs'] = ['status' => 'OK', 'message' => 'Logs directory exists and is writable'];
} else {
    $checks['logs'] = ['status' => 'WARNING', 'message' => 'Logs directory missing or not writable. Create logs/ folder'];
    $allGood = false;
}

// 4. Check M-PESA Configuration
$requiredConstants = ['MPESA_CONSUMER_KEY', 'MPESA_CONSUMER_SECRET', 'MPESA_SHORTCODE', 'MPESA_PASSKEY', 'MPESA_CALLBACK_URL'];
$missingConstants = [];

foreach ($requiredConstants as $const) {
    if (!defined($const) || empty(constant($const))) {
        $missingConstants[] = $const;
    }
}

if (empty($missingConstants)) {
    $checks['config'] = ['status' => 'OK', 'message' => 'All M-PESA constants defined'];
} else {
    $checks['config'] = ['status' => 'ERROR', 'message' => 'Missing: ' . implode(', ', $missingConstants)];
    $allGood = false;
}

// 5. Check Callback URL Accessibility
$callbackUrl = MPESA_CALLBACK_URL;
if (strpos($callbackUrl, 'localhost') !== false) {
    $checks['callback_url'] = ['status' => 'WARNING', 'message' => 'Using localhost - Safaricom cannot reach this. Use ngrok!'];
    $allGood = false;
} else if (strpos($callbackUrl, 'ngrok') !== false) {
    $checks['callback_url'] = ['status' => 'OK', 'message' => 'Using ngrok URL: ' . $callbackUrl];
} else {
    $checks['callback_url'] = ['status' => 'OK', 'message' => 'Using production URL: ' . $callbackUrl];
}

// 6. Test M-PESA API Connection
function testMpesaAPI() {
    $url = getMpesaBaseUrl() . '/oauth/v1/generate?grant_type=client_credentials';
    
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type:application/json']);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($curl, CURLOPT_USERPWD, MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
    curl_setopt($curl, CURLOPT_TIMEOUT, 10);
    
    $result = curl_exec($curl);
    $error = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    return [
        'success' => !$error && $httpCode == 200,
        'http_code' => $httpCode,
        'error' => $error,
        'response' => $result
    ];
}

if (!MPESA_DEMO_MODE) {
    $apiTest = testMpesaAPI();
    if ($apiTest['success']) {
        $checks['api_connection'] = ['status' => 'OK', 'message' => 'Successfully connected to M-PESA API'];
    } else {
        $checks['api_connection'] = ['status' => 'ERROR', 'message' => 'API connection failed: ' . ($apiTest['error'] ?: 'HTTP ' . $apiTest['http_code'])];
        $allGood = false;
    }
} else {
    $checks['api_connection'] = ['status' => 'INFO', 'message' => 'DEMO MODE enabled - API not tested'];
}

// 7. Check PHP Extensions
$requiredExtensions = ['curl', 'mysqli', 'json'];
$missingExtensions = [];

foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}

if (empty($missingExtensions)) {
    $checks['php_extensions'] = ['status' => 'OK', 'message' => 'All required PHP extensions loaded'];
} else {
    $checks['php_extensions'] = ['status' => 'ERROR', 'message' => 'Missing extensions: ' . implode(', ', $missingExtensions)];
    $allGood = false;
}

// 8. Check File Permissions
$files = [
    'mpesa_callback.php' => __DIR__ . '/mpesa_callback.php',
    'check_payment_status.php' => __DIR__ . '/check_payment_status.php',
    'mpesa_payment.php' => __DIR__ . '/mpesa_payment.php'
];

$missingFiles = [];
foreach ($files as $name => $path) {
    if (!file_exists($path)) {
        $missingFiles[] = $name;
    }
}

if (empty($missingFiles)) {
    $checks['files'] = ['status' => 'OK', 'message' => 'All required files present'];
} else {
    $checks['files'] = ['status' => 'ERROR', 'message' => 'Missing files: ' . implode(', ', $missingFiles)];
    $allGood = false;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-PESA Integration Diagnostics</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .status-ok { color: #28a745; }
        .status-warning { color: #ffc107; }
        .status-error { color: #dc3545; }
        .status-info { color: #17a2b8; }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow">
            <div class="card-header bg-<?php echo $allGood ? 'success' : 'warning'; ?> text-white">
                <h3 class="mb-0">
                    <i class="fas fa-stethoscope"></i> M-PESA Integration Diagnostics
                </h3>
            </div>
            <div class="card-body">
                <?php if ($allGood): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <strong>All systems operational!</strong> Your M-PESA integration is ready.
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <strong>Issues detected!</strong> Please fix the errors below.
                    </div>
                <?php endif; ?>

                <div class="list-group">
                    <?php foreach ($checks as $check => $result): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-1">
                                        <?php
                                        $icons = [
                                            'OK' => 'fa-check-circle status-ok',
                                            'WARNING' => 'fa-exclamation-triangle status-warning',
                                            'ERROR' => 'fa-times-circle status-error',
                                            'INFO' => 'fa-info-circle status-info'
                                        ];
                                        ?>
                                        <i class="fas <?php echo $icons[$result['status']]; ?>"></i>
                                        <?php echo ucwords(str_replace('_', ' ', $check)); ?>
                                    </h6>
                                    <p class="mb-0 text-muted"><?php echo $result['message']; ?></p>
                                </div>
                                <span class="badge bg-<?php 
                                    echo $result['status'] === 'OK' ? 'success' : 
                                        ($result['status'] === 'WARNING' ? 'warning' : 
                                        ($result['status'] === 'INFO' ? 'info' : 'danger')); 
                                ?>">
                                    <?php echo $result['status']; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr class="my-4">

                <h5>Current Configuration:</h5>
                <table class="table table-sm">
                    <tr>
                        <td><strong>Environment:</strong></td>
                        <td><?php echo strtoupper(MPESA_ENVIRONMENT); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Demo Mode:</strong></td>
                        <td><?php echo MPESA_DEMO_MODE ? 'ENABLED' : 'DISABLED'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Shortcode:</strong></td>
                        <td><?php echo MPESA_SHORTCODE; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Callback URL:</strong></td>
                        <td><small><?php echo MPESA_CALLBACK_URL; ?></small></td>
                    </tr>
                    <tr>
                        <td><strong>Consumer Key:</strong></td>
                        <td><code><?php echo substr(MPESA_CONSUMER_KEY, 0, 10) . '...'; ?></code></td>
                    </tr>
                </table>

                <div class="mt-4">
                    <h5>Quick Actions:</h5>
                    <a href="../checkout.php" class="btn btn-primary">
                        <i class="fas fa-shopping-cart"></i> Go to Checkout
                    </a>
                    <a href="test_callback.php?order_id=1&success=1" class="btn btn-secondary">
                        <i class="fas fa-vial"></i> Test Callback
                    </a>
                    <button onclick="location.reload()" class="btn btn-info">
                        <i class="fas fa-sync"></i> Recheck
                    </button>
                </div>
            </div>
            <div class="card-footer text-muted">
                Last checked: <?php echo date('Y-m-d H:i:s'); ?>
            </div>
        </div>

        <div class="alert alert-info mt-4">
            <strong><i class="fas fa-lightbulb"></i> Tip:</strong> Run this diagnostics tool whenever you:
            <ul class="mb-0">
                <li>Set up the integration for the first time</li>
                <li>Restart ngrok (get new URL)</li>
                <li>Experience payment issues</li>
                <li>Deploy to production</li>
            </ul>
        </div>
    </div>
</body>
</html>