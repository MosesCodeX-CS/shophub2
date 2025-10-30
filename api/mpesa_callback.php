<?php
/**
 * M-PESA STK Push Callback Handler
 * This file receives payment notifications from Safaricom
 * Place in: api/mpesa_callback.php
 */

// Log all incoming requests for debugging
$logFile = __DIR__ . '/../logs/mpesa_callbacks.log';
$logDir = dirname($logFile);

if (!file_exists($logDir)) {
    mkdir($logDir, 0777, true);
}

// Get the JSON payload from M-PESA
$mpesaResponse = file_get_contents('php://input');

// Log the raw response
file_put_contents($logFile, "\n" . date('Y-m-d H:i:s') . " - RAW CALLBACK:\n" . $mpesaResponse . "\n", FILE_APPEND);

// Decode the JSON
$data = json_decode($mpesaResponse, true);

if (!$data) {
    file_put_contents($logFile, "ERROR: Invalid JSON received\n", FILE_APPEND);
    http_response_code(400);
    exit;
}

// Log processed data
file_put_contents($logFile, "DECODED DATA:\n" . print_r($data, true) . "\n", FILE_APPEND);

require_once '../config/database.php';
require_once '../includes/functions.php';

$conn = getDBConnection();

// Extract callback data
$resultCode = $data['Body']['stkCallback']['ResultCode'] ?? null;
$resultDesc = $data['Body']['stkCallback']['ResultDesc'] ?? '';
$checkoutRequestID = $data['Body']['stkCallback']['CheckoutRequestID'] ?? '';

// Initialize variables
$mpesaReceiptNumber = null;
$transactionDate = null;
$phoneNumber = null;
$amount = null;

// If payment was successful, extract details
if ($resultCode == 0 && isset($data['Body']['stkCallback']['CallbackMetadata'])) {
    $metadata = $data['Body']['stkCallback']['CallbackMetadata']['Item'];
    
    foreach ($metadata as $item) {
        switch ($item['Name']) {
            case 'Amount':
                $amount = $item['Value'];
                break;
            case 'MpesaReceiptNumber':
                $mpesaReceiptNumber = $item['Value'];
                break;
            case 'TransactionDate':
                $transactionDate = $item['Value'];
                break;
            case 'PhoneNumber':
                $phoneNumber = $item['Value'];
                break;
        }
    }
}

file_put_contents($logFile, "PARSED - Code: $resultCode, Receipt: $mpesaReceiptNumber, Amount: $amount, Phone: $phoneNumber\n", FILE_APPEND);

// Find the order by CheckoutRequestID
$stmt = $conn->prepare("SELECT order_id FROM orders WHERE transaction_id = ? OR checkout_request_id = ?");
$stmt->bind_param("ss", $checkoutRequestID, $checkoutRequestID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $order = $result->fetch_assoc();
    $order_id = $order['order_id'];
    
    file_put_contents($logFile, "FOUND ORDER: #$order_id\n", FILE_APPEND);
    
    // Update order based on payment result
    if ($resultCode == 0) {
        // Payment successful
        $stmt = $conn->prepare("UPDATE orders SET 
            payment_status = 'completed',
            transaction_id = ?,
            mpesa_receipt = ?,
            payment_date = NOW(),
            order_status = 'processing'
            WHERE order_id = ?");
        $stmt->bind_param("ssi", $mpesaReceiptNumber, $mpesaReceiptNumber, $order_id);
        $stmt->execute();
        
        file_put_contents($logFile, "✅ ORDER #$order_id MARKED AS PAID - Receipt: $mpesaReceiptNumber\n", FILE_APPEND);
    } else {
        // Payment failed or cancelled
        $stmt = $conn->prepare("UPDATE orders SET 
            payment_status = 'failed',
            order_status = 'cancelled',
            notes = ?
            WHERE order_id = ?");
        $stmt->bind_param("si", $resultDesc, $order_id);
        $stmt->execute();
        
        file_put_contents($logFile, "❌ ORDER #$order_id MARKED AS FAILED - Reason: $resultDesc\n", FILE_APPEND);
    }
} else {
    file_put_contents($logFile, "⚠️ WARNING: No order found for CheckoutRequestID: $checkoutRequestID\n", FILE_APPEND);
}

$conn->close();

// Send success response to M-PESA
header('Content-Type: application/json');
echo json_encode([
    'ResultCode' => 0,
    'ResultDesc' => 'Callback received successfully'
]);

file_put_contents($logFile, "RESPONSE SENT TO MPESA: Success\n" . str_repeat("-", 80) . "\n", FILE_APPEND);
?>