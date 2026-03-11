<?php include '../includes/header.php';

if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// Get specific order or all orders
if ($order_id > 0) {
    $order_sql = "SELECT o.*, u.name as customer_name, u.phone, u.address
                 FROM orders o
                 JOIN users u ON o.user_id = u.id
                 WHERE o.id = ? AND o.user_id = ?";
    $stmt = mysqli_prepare($conn, $order_sql);
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$order) {
        header('Location: my_orders.php');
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
}
?>

<div class="container py-5">
    <h2 class="mb-4">Track Your Order</h2>

    <?php if ($order_id > 0): ?>
    <!-- Single Order Tracking -->
    <div class="row">
        <div class="col-lg-8">
            <!-- Order Status Card -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?> Status</h5>
                </div>
                <div class="card-body">
                    <!-- Status Timeline -->
                    <div class="timeline">
                        <?php
    $statuses = [
        'Pending' => ['icon' => 'fa-clock', 'color' => 'warning', 'visible' => true],
        'Confirmed' => ['icon' => 'fa-check-circle', 'color' => 'info', 'visible' => false],
        'Processing' => ['icon' => 'fa-cog', 'color' => 'primary', 'visible' => false],
        'Shipped' => ['icon' => 'fa-shipping-fast', 'color' => 'primary', 'visible' => false],
        'Delivered' => ['icon' => 'fa-home', 'color' => 'success', 'visible' => false]
    ];

    // Determine which statuses should be visible
    $current_status = $order['status'];
    $status_visibility = [
        'Pending' => true, // Always show pending
        'Confirmed' => in_array($current_status, ['Confirmed', 'Processing', 'Shipped', 'Delivered']),
        'Processing' => in_array($current_status, ['Processing', 'Shipped', 'Delivered']),
        'Shipped' => in_array($current_status, ['Shipped', 'Delivered']),
        'Delivered' => ($current_status == 'Delivered')
    ];

    $current_index = array_search($order['status'], array_keys($statuses));
    if ($current_index === false)
        $current_index = -1;

    $i = 0;
    foreach ($statuses as $status => $info):
        $is_active = $i <= $current_index;
        $is_current = $i == $current_index;
        $is_visible = $status_visibility[$status];
?>
                        <div class="timeline-step <?php echo $is_active ? 'active' : ''; ?> <?php echo !$is_visible ? 'd-none' : ''; ?>">
                            <div class="timeline-icon bg-<?php echo $is_active ? $info['color'] : 'secondary'; ?>">
                                <i class="fas <?php echo $info['icon']; ?> text-white"></i>
                            </div>
                            <div class="timeline-content">
                                <h6 class="<?php echo $is_active ? 'text-dark' : 'text-muted'; ?>">
                                    <?php echo $status; ?>
                                    <?php if ($is_current): ?>
                                    <span class="badge bg-<?php echo $info['color']; ?> ms-2">Current</span>
                                    <?php
        endif; ?>
                                </h6>
                                <?php if ($is_active && $status == 'Shipped' && isset($order['tracking_number'])): ?>
                                <p class="mb-0">
                                    <small>Tracking: <?php echo $order['tracking_number']; ?></small>
                                </p>
                                <?php
        endif; ?>
                            </div>
                        </div>
                        <?php $i++;
    endforeach; ?>
                    </div>

                    <?php if ($order['status'] == 'Delivered'): ?>
                    <div class="alert alert-success mt-3">
                        <i class="fas fa-check-circle me-2"></i>
                        Your order was delivered on <?php echo date('M j, Y', strtotime($order['updated_at'])); ?>
                    </div>
                    <?php
    endif; ?>
                </div>
            </div>

            <!-- Order Details -->
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Order Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Customer Information</h6>
                            <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                            <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
                            <p class="mb-0"><strong>Address:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Order Information</h6>
                            <p class="mb-1"><strong>Order Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></p>
                            <p class="mb-1"><strong>Total Amount:</strong> ₹<?php echo number_format($order['total_amount'], 2); ?></p>
                            <p class="mb-1"><strong>Payment Method:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                            <?php if ($order['transaction_id']): ?>
                            <p class="mb-0"><strong>Transaction ID:</strong> <?php echo htmlspecialchars($order['transaction_id']); ?></p>
                            <?php
    endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Order Summary -->
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Order Items</h5>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($order_items) > 0): ?>
                    <div class="order-items">
                        <?php while ($item = mysqli_fetch_assoc($order_items)): ?>
                        <div class="d-flex mb-3 pb-3 border-bottom">
                            <img src="<?php echo getProductImageSrc($item['image'], $baseAssets); ?>"
                                 class="img-thumbnail me-3"
                                 style="width: 60px; height: 60px; object-fit: cover;"
                                 onerror="this.src='<?php echo $baseAssets; ?>images/placeholder.jpg'">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                <p class="mb-1">Qty: <?php echo $item['quantity']; ?></p>
                                <p class="mb-0 text-primary">₹<?php echo number_format($item['price'], 2); ?></p>
                            </div>
                        </div>
                        <?php
        endwhile; ?>
                    </div>
                    <?php
    endif; ?>

                    <!-- Need Help Section -->
                    <div class="mt-4">
                        <div class="alert alert-warning">
                            <h6><i class="fas fa-question-circle me-2"></i>Need Help?</h6>
                            <p class="mb-2">If you have questions about your order:</p>
                            <ul class="mb-0 ps-3">
                                <li>Call: +91 9876543210</li>
                                <li>Email: support@magizhchigarments.com</li>
                                <li>WhatsApp: +91 9876543210</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
else: ?>
    <!-- Order Search Form -->
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body text-center p-5">
                    <i class="fas fa-search fa-4x text-primary mb-4"></i>
                    <h4 class="mb-4">Track Your Order</h4>
                    <p class="text-muted mb-4">Enter your order ID to check status</p>

                    <form method="GET" action="track_order.php" class="mb-4">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text">#</span>
                            <input type="number"
                                   name="order_id"
                                   class="form-control"
                                   placeholder="Enter Order ID"
                                   required>
                            <button class="btn btn-primary" type="submit">
                                <i class="fas fa-search me-2"></i>Track
                            </button>
                        </div>
                    </form>

                    <p class="text-muted">
                        Don't know your Order ID?
                        <a href="my_orders.php">View all your orders</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
    <?php
endif; ?>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 3rem;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 1.5rem;
    top: 0;
    bottom: 0;
    width: 2px;
    background-color: #dee2e6;
}

.timeline-step {
    position: relative;
    padding-bottom: 2rem;
}

.timeline-step:last-child {
    padding-bottom: 0;
}

.timeline-step.active::before {
    background-color: var(--bs-primary);
}

.timeline-icon {
    position: absolute;
    left: -3rem;
    width: 3rem;
    height: 3rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1;
}

.timeline-content {
    padding-left: 1rem;
}
</style>

<?php include '../includes/footer.php'; ?>
