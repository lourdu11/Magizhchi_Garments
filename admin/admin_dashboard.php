<?php
// Admin authentication - FIXED PATH
require_once __DIR__ . '/../api/config.php';

// Check if admin is logged in - FIXED SESSION CHECK
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

// Get dashboard statistics
$products_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM products");
$products_count = $products_result ? mysqli_fetch_assoc($products_result)['count'] : 0;

$orders_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders");
$orders_count = $orders_result ? mysqli_fetch_assoc($orders_result)['count'] : 0;

$customers_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='customer'");
$customers_count = $customers_result ? mysqli_fetch_assoc($customers_result)['count'] : 0;

$pending_orders_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE status='Pending'");
$pending_orders_count = $pending_orders_result ? mysqli_fetch_assoc($pending_orders_result)['count'] : 0;

// NEW: Aggregate Total Revenue from Delivered or Confirmed orders
$revenue_result = mysqli_query($conn, "SELECT SUM(total_amount) as revenue FROM orders WHERE status != 'Cancelled'");
$total_revenue = $revenue_result ? mysqli_fetch_assoc($revenue_result)['revenue'] : 0;
if (!$total_revenue)
    $total_revenue = 0;

// NEW: Low Stock items count (< 5 items left)
$low_stock_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM products WHERE stock <= 5");
$low_stock_count = $low_stock_result ? mysqli_fetch_assoc($low_stock_result)['count'] : 0;

// NEW: Recent 5 Orders Activity
$recent_orders = mysqli_query($conn, "
    SELECT o.id, o.total_amount, o.status, o.created_at, u.name as customer_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC LIMIT 5
");
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="row mb-5">
        <div class="col-12 text-center">
            <h2 class="fw-bold mb-2">Welcome Back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
            <p class="text-muted">Here is what is happening with Magizhchi Garments right now.</p>
        </div>
    </div>

    <!-- Enhanced Statistics Cards -->
    <div class="row g-4 mb-5">
        
        <!-- Total Revenue -->
        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-success fw-bold text-uppercase mb-2">Total Revenue</h6>
                        <h3 class="mb-0 fw-bold">₹<?php echo number_format($total_revenue, 2); ?></h3>
                    </div>
                    <div class="bg-success bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-wallet fa-2x text-success"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Orders -->
        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-info fw-bold text-uppercase mb-2">Total Orders</h6>
                        <h3 class="mb-0 fw-bold"><?php echo $orders_count; ?></h3>
                    </div>
                    <div class="bg-info bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-shopping-cart fa-2x text-info"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Orders -->
        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-warning fw-bold text-uppercase mb-2">Pending Orders</h6>
                        <h3 class="mb-0 fw-bold"><?php echo $pending_orders_count; ?></h3>
                    </div>
                    <div class="bg-warning bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-clock fa-2x text-warning"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Products -->
        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-primary fw-bold text-uppercase mb-2">Total Products</h6>
                        <h3 class="mb-0 fw-bold"><?php echo $products_count; ?></h3>
                    </div>
                    <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-tshirt fa-2x text-primary"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alerts -->
        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-danger fw-bold text-uppercase mb-2">Low Stock Alerts</h6>
                        <h3 class="mb-0 fw-bold"><?php echo $low_stock_count; ?> Items</h3>
                    </div>
                    <div class="bg-danger bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Customers -->
        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-secondary fw-bold text-uppercase mb-2">Customers</h6>
                        <h3 class="mb-0 fw-bold"><?php echo $customers_count; ?></h3>
                    </div>
                    <div class="bg-secondary bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-users fa-2x text-secondary text-white"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity & Quick Actions -->
    <div class="row g-4">
        <!-- Recent Orders Table -->
        <div class="col-lg-8">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fas fa-bolt text-warning me-2"></i>Recent Orders</h5>
                    <a href="manage_orders.php" class="btn btn-sm btn-outline-primary rounded-pill px-3">View All</a>
                </div>
                <div class="card-body px-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="text-muted text-uppercase small" style="background: transparent;">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recent_orders && mysqli_num_rows($recent_orders) > 0): ?>
                                    <?php while ($ord = mysqli_fetch_assoc($recent_orders)):
        $badge_class = 'secondary';
        if ($ord['status'] === 'Pending')
            $badge_class = 'warning';
        if ($ord['status'] === 'Confirmed')
            $badge_class = 'info text-white';
        if ($ord['status'] === 'Shipped')
            $badge_class = 'primary text-white';
        if ($ord['status'] === 'Delivered')
            $badge_class = 'success text-white';
        if ($ord['status'] === 'Cancelled')
            $badge_class = 'danger text-white';
?>
                                    <tr>
                                        <td class="fw-bold">#<?php echo str_pad($ord['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($ord['customer_name']); ?></td>
                                        <td class="fw-semibold">₹<?php echo number_format($ord['total_amount'], 2); ?></td>
                                        <td><span class="badge bg-<?php echo $badge_class; ?> rounded-pill px-3 py-2"><?php echo $ord['status']; ?></span></td>
                                        <td class="text-muted small"><?php echo date('M j, g:i a', strtotime($ord['created_at'])); ?></td>
                                    </tr>
                                    <?php
    endwhile; ?>
                                <?php
else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">No recent orders found.</td>
                                    </tr>
                                <?php
endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions Sidebar -->
        <div class="col-lg-4">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="fw-bold mb-0"><i class="fas fa-layer-group text-primary me-2"></i>Quick Toggles</h5>
                </div>
                <div class="card-body px-4">
                    <div class="d-grid gap-3">
                        <a href="add_product.php" class="btn btn-primary btn-lg rounded-pill text-start py-3 px-4 fw-bold shadow-sm d-flex align-items-center justify-content-between">
                            <span><i class="fas fa-plus me-3"></i> Add Product</span>
                            <i class="fas fa-chevron-right op-7"></i>
                        </a>
                        <a href="manage_products.php" class="btn btn-outline-primary btn-lg rounded-pill text-start py-3 px-4 fw-semibold d-flex align-items-center justify-content-between">
                            <span><i class="fas fa-tshirt me-3"></i> View Catalog</span>
                            <i class="fas fa-chevron-right op-7"></i>
                        </a>
                        <a href="reports.php" class="btn btn-outline-info btn-lg rounded-pill text-start py-3 px-4 fw-semibold d-flex align-items-center justify-content-between">
                            <span><i class="fas fa-chart-line me-3"></i> View Reports</span>
                            <i class="fas fa-chevron-right op-7"></i>
                        </a>
                        <a href="manage_categories.php" class="btn btn-outline-success btn-lg rounded-pill text-start py-3 px-4 fw-semibold d-flex align-items-center justify-content-between">
                            <span><i class="fas fa-tags me-3"></i> Categories</span>
                            <i class="fas fa-chevron-right op-7"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
