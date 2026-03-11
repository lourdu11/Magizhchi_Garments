<?php include '../includes/header.php';

if (!isUserLoggedIn() || !isset($_GET['order_id'])) {
    header('Location: index.php');
    exit();
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Verify order belongs to user
$order_sql = "SELECT o.*, COUNT(oi.id) as item_count
             FROM orders o
             LEFT JOIN order_items oi ON o.id = oi.order_id
             WHERE o.id = ? AND o.user_id = ?";
$stmt = mysqli_prepare($conn, $order_sql);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$order) {
    header('Location: index.php');
    exit();
}

// Get order items
$items_sql = "SELECT oi.*, p.name, p.image
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = ?";
$stmt = mysqli_prepare($conn, $items_sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order_items = mysqli_stmt_get_result($stmt);
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card shadow">
                <div class="card-body text-center p-5">
                    <div class="text-success mb-4">
                        <i class="fas fa-check-circle fa-5x"></i>
                    </div>
                    <h2 class="card-title mb-3">Order Placed Successfully!</h2>
                    <p class="card-text mb-4">Thank you for your purchase. Your order has been confirmed.</p>

                    <?php if ($order['payment_method'] === 'UPI' && $order['status'] === 'Pending'): ?>
                    <div class="alert alert-success mb-4 text-start shadow-sm border-success">
                        <h5 class="alert-heading text-dark"><i class="fas fa-check-circle text-success me-2"></i> Your
                            payment has been submitted for verification.</h5>
                        <p class="mb-1 text-dark">Please wait for admin response.</p>
                        <p class="mb-0 text-dark fw-bold">Thanks for shopping with us.</p>
                    </div>
                    <?php endif; ?>

                    <!-- Order Status Timeline -->
                    <div class="order-timeline mb-5">
                        <h5 class="mb-4">Order Status</h5>
                        <div class="progress" style="height: 4px;">
                            <?php
                            $status_progress = [
                                'Pending' => 0,
                                'Confirmed' => 25,
                                'Processing' => 50,
                                'Shipped' => 75,
                                'Delivered' => 100
                            ];
                            $progress = isset($status_progress[$order['status']]) ? $status_progress[$order['status']] : 0;
                            
                            // For non-admin users, show minimal progress until confirmed
                            if (!isAdminLoggedIn() && $order['status'] == 'Pending') {
                                $progress = 10; // Show minimal progress
                            }
                            ?>
                            <div class="progress-bar bg-success" role="progressbar"
                                style="width: <?php echo $progress; ?>%;"></div>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <?php
                            $statuses = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered'];
                            foreach ($statuses as $status):
                                $show_badge = true;
                                // Hide future statuses from regular users
                                if (!isAdminLoggedIn()) {
                                    $status_order = array_search($status, $statuses);
                                    $current_order = array_search($order['status'], $statuses);
                                    $show_badge = ($status_order <= $current_order) || ($status == 'Pending');
                                }
                                
                                if ($show_badge):
                            ?>
                            <span class="badge bg-<?php 
                                if ($status == $order['status']) {
                                    echo getOrderStatusBadge($status);
                                } else if (array_search($status, $statuses) < array_search($order['status'], $statuses)) {
                                    echo 'success';
                                } else {
                                    echo 'secondary';
                                }
                            ?>">
                                <?php echo $status; ?>
                            </span>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                        <div class="text-center mt-3">
                            <?php if (isAdminLoggedIn() || $order['status'] != 'Pending'): ?>
                            <span class="badge bg-info fs-6">Current Status:
                                <?php echo $order['status']; ?>
                            </span>
                            <?php else: ?>
                            <span class="badge bg-warning fs-6">Order Received - Processing Soon</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Order Details -->
                    <div class="order-details mb-5">
                        <h5 class="mb-3">Order Details</h5>
                        <div class="row text-start">
                            <div class="col-md-6">
                                <p><strong>Order ID:</strong> #
                                    <?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
                                </p>
                                <p><strong>Total Amount:</strong> ₹
                                    <?php echo number_format($order['total_amount'], 2); ?>
                                </p>
                                <p><strong>Payment Method:</strong>
                                    <?php echo htmlspecialchars($order['payment_method']); ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Order Date:</strong>
                                    <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?>
                                </p>
                                <p><strong>Items Count:</strong>
                                    <?php echo $order['item_count']; ?> items
                                </p>
                                <?php
                                // Fetch Transaction ID associated with this order
                                $tx_id = '';
                                $tx_q = mysqli_prepare($conn, "SELECT transaction_id FROM upi_transactions WHERE order_id = ? LIMIT 1");
                                mysqli_stmt_bind_param($tx_q, "i", $order['id']);
                                mysqli_stmt_execute($tx_q);
                                $tx_res = mysqli_stmt_get_result($tx_q);
                                if ($tx_row = mysqli_fetch_assoc($tx_res)) {
                                    $tx_id = $tx_row['transaction_id'];
                                }
                                ?>
                                <?php if ($tx_id): ?>
                                <p><strong>Transaction ID:</strong>
                                    <?php echo htmlspecialchars($tx_id); ?>
                                </p>
                                <p><strong>Payment Status:</strong> Pending</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Order Items -->
                        <?php if (mysqli_num_rows($order_items) > 0): ?>
                        <div class="mt-4">
                            <h6>Ordered Items:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Quantity</th>
                                            <th>Price</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($item = mysqli_fetch_assoc($order_items)): ?>
                                        <tr>
                                            <td>
                                                <?php echo htmlspecialchars($item['name']); ?>
                                            </td>
                                            <td>
                                                <?php echo $item['quantity']; ?>
                                            </td>
                                            <td>₹
                                                <?php echo number_format($item['price'], 2); ?>
                                            </td>
                                            <td>₹
                                                <?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-grid gap-2 d-md-flex justify-content-center">
                        <a href="my_orders.php" class="btn btn-outline-primary btn-lg">
                            <i class="fas fa-history me-2"></i>Go to My Orders
                        </a>
                        <a href="shop.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
                        </a>
                    </div>

                    <!-- Order Tracking Note -->
                    <div class="mt-4 alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <?php if ($order['status'] == 'Pending'): ?>
                        Your order has been received and is being processed. You'll receive a confirmation email when
                        your order is confirmed.
                        <?php else: ?>
                        You can track your order status anytime from "My Orders" page.
                        We'll notify you via email when your order status changes.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
