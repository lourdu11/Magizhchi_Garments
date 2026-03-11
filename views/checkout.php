<?php

require_once '../api/config.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user details
$user_sql = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $user_sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Get cart items
$cart_sql = "SELECT c.*, p.name, p.price, p.stock
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.user_id = ?";
$stmt = mysqli_prepare($conn, $cart_sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$cart_items = mysqli_stmt_get_result($stmt);

$total_amount = 0;
$cart_count = mysqli_num_rows($cart_items);

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cart_count > 0) {
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $new_address = mysqli_real_escape_string($conn, $_POST['address']);

    // Update user address if changed
    if ($new_address !== $user['address']) {
        $update_sql = "UPDATE users SET address = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "si", $new_address, $user_id);
        mysqli_stmt_execute($stmt);
    }

    // Calculate total amount
    $total_amount = 0;
    mysqli_data_seek($cart_items, 0);
    while ($item = mysqli_fetch_assoc($cart_items)) {
        $total_amount += $item['price'] * $item['quantity'];
    }

    // If UPI payment, redirect to payment page
    if ($payment_method === 'UPI') {
        $_SESSION['pending_order'] = [
            'user_id' => $user_id,
            'total_amount' => $total_amount,
            'address' => $new_address,
            'cart_items' => []
        ];

        mysqli_data_seek($cart_items, 0);
        while ($item = mysqli_fetch_assoc($cart_items)) {
            $_SESSION['pending_order']['cart_items'][] = $item;
        }

        header('Location: upi_payment.php');
        exit();
    }

    // For Cash on Delivery, create order directly
    $order_sql = "INSERT INTO orders (user_id, total_amount, payment_method, status) 
                  VALUES (?, ?, ?, 'Pending')";
    $stmt = mysqli_prepare($conn, $order_sql);
    mysqli_stmt_bind_param($stmt, "ids", $user_id, $total_amount, $payment_method);
    mysqli_stmt_execute($stmt);
    $order_id = mysqli_insert_id($conn);

    // Create order items and update product stock
    mysqli_data_seek($cart_items, 0);
    while ($item = mysqli_fetch_assoc($cart_items)) {
        // Insert order item
        $order_item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) 
                           VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $order_item_sql);
        mysqli_stmt_bind_param($stmt, "iiid", $order_id, $item['product_id'],
            $item['quantity'], $item['price']);
        mysqli_stmt_execute($stmt);

        // Update product stock
        $update_stock_sql = "UPDATE products SET stock = stock - ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_stock_sql);
        mysqli_stmt_bind_param($stmt, "ii", $item['quantity'], $item['product_id']);
        mysqli_stmt_execute($stmt);
    }

    // Clear cart
    $clear_cart_sql = "DELETE FROM cart WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $clear_cart_sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);

    // Redirect to success page
    header('Location: order_success.php?order_id=' . $order_id);
    exit();
}

// Redirect if cart is empty
if ($cart_count === 0) {
    header('Location: cart.php');
    exit();
}

// Include header now that all redirects are done
include '../includes/header.php';
?>

<div class="container py-5">
    <h2 class="mb-4">Checkout</h2>
    
    <form method="POST">
    <div class="row">
        <div class="col-lg-8">
            <!-- Delivery Information -->
            <div class="card mb-4 glass-card shadow-sm border-0">
                <div class="card-header bg-primary text-white" style="border-radius: 20px 20px 0 0;">
                    <h5 class="mb-0"><i class="fas fa-truck me-2"></i>Delivery Information</h5>
                </div>
                <div class="card-body p-4">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['name']); ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payment Method</label>
                                <select name="payment_method" class="form-select" required 
                                        onchange="showPaymentDetails(this.value)">
                                    <option value="">Select Payment Method</option>
                                    <option value="Cash on Delivery">Cash on Delivery</option>
                                    <option value="UPI">UPI Payment (QR Code)</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- UPI Payment Instructions -->
                        <div id="upiDetails" class="alert alert-info d-none">
                            <h6><i class="fas fa-qrcode me-2"></i>UPI Payment Instructions</h6>
                            <p class="mb-1">1. You will be redirected to UPI payment page</p>
                            <p class="mb-1">2. Scan the QR code to pay ₹<span id="totalAmount">0.00</span></p>
                            <p class="mb-0">3. UPI ID: <strong><?php echo UPI_ID; ?></strong></p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Delivery Address</label>
                            <textarea name="address" class="form-control" rows="4" 
                                      required><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Order Summary -->
            <div class="card glass-card shadow-sm border-0 sticky-top" style="top: 100px;">
                <div class="card-header bg-primary text-white" style="border-radius: 20px 20px 0 0;">
                    <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Order Summary</h5>
                </div>
                <div class="card-body p-4">
                    <?php
$total_amount = 0;
mysqli_data_seek($cart_items, 0);
while ($item = mysqli_fetch_assoc($cart_items)):
    $subtotal = $item['price'] * $item['quantity'];
    $total_amount += $subtotal;
?>
                        <div class="d-flex justify-content-between mb-2">
                            <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></span>
                            <span>₹<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                    <?php
endwhile; ?>
                    
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Total Amount:</strong>
                        <strong>₹<?php echo number_format($total_amount, 2); ?></strong>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 btn-lg">Proceed to Payment</button>
                    <a href="cart.php" class="btn btn-outline-secondary w-100 mt-2">Back to Cart</a>
                </div>
            </div>
        </div>
    </div>
    </form>
</div>

<script>
function showPaymentDetails(method) {
    const upiDetails = document.getElementById('upiDetails');
    const totalAmount = <?php echo $total_amount; ?>;
    
    if (method === 'UPI') {
        upiDetails.classList.remove('d-none');
        document.getElementById('totalAmount').textContent = totalAmount.toFixed(2);
    } else {
        upiDetails.classList.add('d-none');
    }
}
</script>

<?php include '../includes/footer.php'; ?>
