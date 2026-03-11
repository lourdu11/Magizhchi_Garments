<?php include '../includes/header.php';

if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's orders
$orders_sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $orders_sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);
?>

<div class="container py-5">
    <?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <h2 class="mb-4">My Orders</h2>

    <?php if (mysqli_num_rows($orders) > 0): ?>
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Order History</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($order = mysqli_fetch_assoc($orders)): 
                            // Count items in this order
                            $count_sql = "SELECT COUNT(*) as item_count FROM order_items WHERE order_id = ?";
                            $stmt2 = mysqli_prepare($conn, $count_sql);
                            mysqli_stmt_bind_param($stmt2, "i", $order['id']);
                            mysqli_stmt_execute($stmt2);
                            $count_result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
                        ?>
                        <tr>
                            <td>#
                                <?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
                            </td>
                            <td>
                                <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                            </td>
                            <td>
                                <?php echo $count_result['item_count']; ?> items
                            </td>
                            <td>₹
                                <?php echo number_format($order['total_amount'], 2); ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($order['payment_method']); ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php 
                                    switch($order['status']) {
                                        case 'Pending': echo 'warning'; break;
                                        case 'Confirmed': echo 'info'; break;
                                        case 'Processing': echo 'primary'; break;
                                        case 'Shipped': echo 'info'; break;
                                        case 'Delivered': echo 'success'; break;
                                        default: echo 'secondary';
                                    }
                                ?>">
                                    <?php echo $order['status']; ?>
                                </span>
                            </td>
                            <td>
                                <a href="track_order.php?order_id=<?php echo $order['id']; ?>"
                                    class="btn btn-sm btn-outline-info">
                                    <i class="fas fa-eye me-1"></i>Track
                                </a>
                                <?php if ($order['status'] == 'Delivered'): ?>
                                <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal"
                                    data-bs-target="#reviewModal<?php echo $order['id']; ?>">
                                    <i class="fas fa-star me-1"></i>Review
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="text-center py-5">
        <i class="fas fa-shopping-bag fa-4x text-muted mb-3"></i>
        <h3>No Orders Yet</h3>
        <p class="text-muted mb-4">You haven't placed any orders yet.</p>
        <a href="shop.php" class="btn btn-primary btn-lg">Start Shopping</a>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
