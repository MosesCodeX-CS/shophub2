<?php
require_once 'config/database.php';
require_once 'config/config.php';
require_once 'includes/functions.php';

$page_title = 'Checkout';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$conn = getDBConnection();
$cartItems = getCartItems($conn, $_SESSION['user_id']);
$total = getCartTotal($conn, $_SESSION['user_id']);

if ($cartItems->num_rows == 0) {
    header('Location: cart.php');
    exit;
}

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

include 'includes/header.php';
?>

<h2 class="mb-4"><i class="fas fa-credit-card"></i> Checkout</h2>

<div class="row">
    <div class="col-md-7">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-user"></i> Billing Information</h5>
            </div>
            <div class="card-body">
                <form id="checkoutForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" id="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        <small class="text-muted">This will be used for M-PESA payment</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Delivery Address <span class="text-danger">*</span></label>
                        <textarea id="address" class="form-control" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="card shadow-sm">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-credit-card"></i> Payment Method</h5>
            </div>
            <div class="card-body">
                <div class="form-check mb-3 p-3 border rounded">
                    <input class="form-check-input" type="radio" name="paymentMethod" id="mpesa" value="mpesa" checked>
                    <label class="form-check-label" for="mpesa">
                        <i class="fas fa-mobile-alt fa-2x text-success me-2"></i>
                        <strong>M-PESA</strong>
                        <small class="d-block text-muted">Pay with M-PESA via STK Push</small>
                    </label>
                </div>
                
                <div id="mpesaDetails" class="mt-3">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <strong>How it works:</strong>
                        <ol class="mb-0 mt-2">
                            <li>Click "Place Order" below</li>
                            <li>You'll receive an M-PESA prompt on your phone</li>
                            <li>Enter your M-PESA PIN to complete payment</li>
                            <li>Payment confirmation happens automatically</li>
                        </ol>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">M-PESA Phone Number <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">+254</span>
                            <input type="text" id="mpesaPhoneNumber" class="form-control" 
                                   placeholder="712345678" 
                                   value="<?php echo ltrim(htmlspecialchars($user['phone']), '0'); ?>" 
                                   maxlength="9"
                                   required>
                        </div>
                        <small class="text-muted">Enter 9 digits without the leading 0 (e.g., 712345678)</small>
                    </div>
                </div>
                
                <div class="form-check mb-3 p-3 border rounded">
                    <input class="form-check-input" type="radio" name="paymentMethod" id="paypal" value="paypal">
                    <label class="form-check-label" for="paypal">
                        <i class="fab fa-paypal fa-2x text-primary me-2"></i>
                        <strong>PayPal</strong>
                        <small class="d-block text-muted">Pay with PayPal or Credit Card</small>
                    </label>
                </div>
                
                <div class="form-check p-3 border rounded">
                    <input class="form-check-input" type="radio" name="paymentMethod" id="cod" value="cod">
                    <label class="form-check-label" for="cod">
                        <i class="fas fa-money-bill-wave fa-2x text-warning me-2"></i>
                        <strong>Cash on Delivery</strong>
                        <small class="d-block text-muted">Pay when you receive your order</small>
                    </label>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-5">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-shopping-bag"></i> Order Summary</h5>
            </div>
            <div class="card-body">
                <?php 
                $cartItems = getCartItems($conn, $_SESSION['user_id']); // Reset pointer
                while ($item = $cartItems->fetch_assoc()): 
                ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?php echo htmlspecialchars($item['product_name']); ?> (x<?php echo $item['quantity']; ?>)</span>
                        <span><?php echo formatCurrency($item['price'] * $item['quantity']); ?></span>
                    </div>
                <?php endwhile; ?>
                
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal:</span>
                    <span><?php echo formatCurrency($total); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Tax (16%):</span>
                    <span><?php echo formatCurrency($total * 0.16); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Shipping:</span>
                    <span class="text-success">Free</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-4">
                    <strong>Total:</strong>
                    <strong class="text-primary h4"><?php echo formatCurrency($total * 1.16); ?></strong>
                </div>
                
                <button onclick="processPayment()" class="btn btn-success w-100 btn-lg" id="placeOrderBtn">
                    <i class="fas fa-lock"></i> Place Order
                </button>
                <a href="cart.php" class="btn btn-outline-secondary w-100 mt-2">
                    <i class="fas fa-arrow-left"></i> Back to Cart
                </a>
            </div>
        </div>
        
        <div class="alert alert-info">
            <i class="fas fa-shield-alt"></i> <strong>Secure Checkout</strong><br>
            Your payment information is encrypted and secure.
        </div>
    </div>
</div>

<?php
$conn->close();
include 'includes/footer.php';
?>

<script>
$(document).ready(function() {
    // Show/hide M-PESA details based on payment method
    updatePaymentMethod();
    
    $('input[name="paymentMethod"]').on('change', function() {
        updatePaymentMethod();
    });
    
    // Format phone number input
    $('#mpesaPhoneNumber').on('input', function() {
        let value = $(this).val().replace(/[^0-9]/g, '');
        if (value.startsWith('254')) {
            value = value.substring(3);
        }
        if (value.startsWith('0')) {
            value = value.substring(1);
        }
        $(this).val(value.substring(0, 9));
    });
});

function updatePaymentMethod() {
    const paymentMethod = $('input[name="paymentMethod"]:checked').val();
    
    if (paymentMethod === 'mpesa') {
        $('#mpesaDetails').slideDown(300);
    } else {
        $('#mpesaDetails').slideUp(300);
    }
}

function processPayment() {
    const paymentMethod = $('input[name="paymentMethod"]:checked').val();
    const phone = $('#phone').val().trim();
    const address = $('#address').val().trim();
    
    // Validate required fields
    if (!phone || !address) {
        alert('Please fill in all required fields');
        return;
    }
    
    // Disable button to prevent double submission
    $('#placeOrderBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
    
    if (paymentMethod === 'mpesa') {
        // Validate M-PESA phone number
        const mpesaPhone = $('#mpesaPhoneNumber').val().trim();
        
        if (!mpesaPhone || mpesaPhone.length !== 9) {
            alert('Please enter a valid 9-digit M-PESA phone number');
            $('#placeOrderBtn').prop('disabled', false).html('<i class="fas fa-lock"></i> Place Order');
            return;
        }
        
        // Format phone number
        const fullPhone = '254' + mpesaPhone;
        
        // Show loading message
        const loadingToast = $('<div class="position-fixed top-0 start-50 translate-middle-x p-3" style="z-index: 9999">' +
            '<div class="alert alert-info alert-dismissible fade show" role="alert">' +
            '<i class="fas fa-spinner fa-spin"></i> Initiating M-PESA payment... Please wait.' +
            '</div></div>');
        $('body').append(loadingToast);
        
        // Redirect to M-PESA payment page
        setTimeout(function() {
            window.location.href = 'api/mpesa_payment.php?phone=' + encodeURIComponent(fullPhone) + 
                                   '&address=' + encodeURIComponent(address);
        }, 500);
        
    } else if (paymentMethod === 'paypal') {
        // Redirect to PayPal payment
        window.location.href = 'api/paypal_payment.php';
        
    } else if (paymentMethod === 'cod') {
        // Process cash on delivery
        window.location.href = 'api/process_order.php?payment_method=cod&address=' + encodeURIComponent(address);
    }
}
</script>

<style>
.form-check {
    cursor: pointer;
    transition: all 0.3s ease;
}

.form-check:hover {
    background-color: #f8f9fa;
}

.form-check-input:checked ~ .form-check-label {
    color: #198754;
    font-weight: bold;
}
</style>