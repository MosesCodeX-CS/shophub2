<?php
/**
 * M-PESA Callback Simulator
 * Use this to test your callback handler locally
 * Place in: api/test_callback.php
 * 
 * Usage: http://localhost/Ecommerce_Page/api/test_callback.php?order_id=1&success=1
 */

if (!isset($_GET['order_id'])) {
    die('Usage: test_callback.php?order_id=1&success=1 (or success=0 for failure)');
}

$order_id = $_GET['order_id'];
$success = isset($_GET['success']) && $_GET['success'] == '1';

// Simulate successful payment callback
if ($success) {
    $callbackData = [
        'Body' => [
            'stkCallback' => [
                'MerchantRequestID' => 'TEST_MERCHANT_' . time(),
                'CheckoutRequestID' => 'ws_CO_DMZ_' . time() . '_' . rand(100000, 999999),
                'ResultCode' => 0,
                'ResultDesc' => 'The service request is processed successfully.',
                'CallbackMetadata' => [
                    'Item' => [
                        [
                            'Name' => 'Amount',
                            'Value' => 1000
                        ],
                        [
                            'Name' => 'MpesaReceiptNumber',
                            'Value' => 'TEST' . strtoupper(substr(md5(time()), 0, 10))
                        ],
                        [
                            'Name' => 'TransactionDate',
                            'Value' => date('YmdHis')
                        ],
                        [
                            'Name' => 'PhoneNumber',
                            'Value' => '254712345678'
                        ]
                    ]
                ]
            ]
        ]
    ];
} else {
    // Simulate failed payment callback
    $callbackData = [
        'Body' => [
            'stkCallback' => [
                'MerchantRequestID' => 'TEST_MERCHANT_' . time(),
                'CheckoutRequestID' => 'ws_CO_DMZ_' . time() . '_' . rand(100000, 999999),
                'ResultCode' => 1032,
                'ResultDesc' => 'Request cancelled by user'
            ]
        ]
    ];
}

// Get CheckoutRequestID from order
require_once '../config/database.php';
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT checkout_request_id FROM orders WHERE order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $order = $result->fetch_assoc();
    $callbackData['Body']['stkCallback']['CheckoutRequestID'] = $order['checkout_request_id'];
}

// Send callback to your handler
$url = 'http://localhost/Ecommerce_Page/api/mpesa_callback.php';

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($callbackData));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Callback Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-5">
    <div class="container">
        <div class="card">
            <div class="card-header bg-<?php echo $success ? 'success' : 'danger'; ?> text-white">
                <h3>M-PESA Callback Test</h3>
            </div>
            <div class="card-body">
                <h5>Test <?php echo $success ? 'Successful' : 'Failed'; ?> Payment Callback</h5>
                <p><strong>Order ID:</strong> <?php echo $order_id; ?></p>
                <p><strong>HTTP Status:</strong> <?php echo $httpCode; ?></p>
                
                <h6 class="mt-4">Sent Data:</h6>
                <pre class="bg-light p-3 rounded"><?php echo json_encode($callbackData, JSON_PRETTY_PRINT); ?></pre>
                
                <h6 class="mt-4">Response:</h6>
                <pre class="bg-light p-3 rounded"><?php echo htmlspecialchars($response); ?></pre>
                
                <a href="../order_confirmation.php?order_id=<?php echo $order_id; ?>" class="btn btn-primary mt-3">View Order</a>
                <a href="test_callback.php?order_id=<?php echo $order_id; ?>&success=<?php echo $success ? '0' : '1'; ?>" 
                   class="btn btn-secondary mt-3">
                    Test <?php echo $success ? 'Failure' : 'Success'; ?> Callback
                </a>
            </div>
        </div>
        
        <div class="alert alert-info mt-4">
            <strong>How to use:</strong>
            <ul>
                <li>Success: <code>test_callback.php?order_id=1&success=1</code></li>
                <li>Failure: <code>test_callback.php?order_id=1&success=0</code></li>
            </ul>
            <p class="mb-0">This simulates what Safaricom sends to your callback URL after payment.</p>
        </div>
    </div>
</body>
</html>