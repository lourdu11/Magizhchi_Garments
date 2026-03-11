<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

// Ensure the connection is valid
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// 1. Sales Summary (Total Revenue, Orders, Avg Order Value)
$summary_result = mysqli_query($conn, "
    SELECT 
        COUNT(*) as total_orders, 
        SUM(total_amount) as total_revenue, 
        AVG(total_amount) as avg_order_value 
    FROM orders 
    WHERE status != 'Cancelled'
");
$summary = $summary_result ? mysqli_fetch_assoc($summary_result) : ['total_orders' => 0, 'total_revenue' => 0, 'avg_order_value' => 0];

// 2. Top Sellers (Most Ordered Products) - Requires `order_items` table (Assuming it exists based on standard garment systems, or using a fallback)
$top_sellers_query = "
    SELECT p.id, p.name, p.image, c.name as category, COUNT(oi.product_id) as times_ordered, SUM(oi.quantity) as total_qty_sold, SUM(oi.price * oi.quantity) as revenue
    FROM products p
    JOIN order_items oi ON p.id = oi.product_id
    JOIN orders o ON oi.order_id = o.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE o.status != 'Cancelled'
    GROUP BY p.id
    ORDER BY total_qty_sold DESC
    LIMIT 5
";
$top_sellers = mysqli_query($conn, $top_sellers_query);
$has_order_items = ($top_sellers !== false); // Check if order_items table exists

// 3. Low Stock Alerts (< 10 items)
$low_stock_query = "
    SELECT p.id, p.name, p.image, p.stock, p.price, c.name as category
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.stock < 10
    ORDER BY p.stock ASC
    LIMIT 10
";
$low_stock_items = mysqli_query($conn, $low_stock_query);

// 4. Recent Activity (Last 5 Customers registered or orders placed)
$recent_customers = mysqli_query($conn, "
    SELECT id, name, email, created_at 
    FROM users 
    WHERE role='customer' 
    ORDER BY created_at DESC 
    LIMIT 5
");
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
        <h1 class="section-title h2 text-start mb-0"><i class="fas fa-chart-pie text-primary me-2"></i>Reports & Analytics</h1>
        <div class="d-flex gap-2">
            <a href="orders_report.php" class="btn btn-outline-primary rounded-pill px-4 fw-bold shadow-sm">
                <i class="fas fa-file-invoice-dollar me-2"></i>Detailed Sales Report
            </a>
            <button onclick="window.print()" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                <i class="fas fa-print me-2"></i>Print Overview
            </button>
        </div>
    </div>

    <!-- Executive Summary Cards -->
    <div class="row g-4 mb-5">
        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100 bg-primary bg-opacity-10">
                <div class="card-body p-4 text-center">
                    <div class="bg-primary text-white p-3 rounded-circle d-inline-block mb-3 shadow-sm">
                        <i class="fas fa-rupee-sign fa-2x"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Net Revenue</div>
                    <div class="h2 mb-0 fw-bold text-primary">₹<?php echo number_format($summary['total_revenue'] ?: 0, 2); ?></div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100 bg-success bg-opacity-10">
                <div class="card-body p-4 text-center">
                    <div class="bg-success text-white p-3 rounded-circle d-inline-block mb-3 shadow-sm">
                        <i class="fas fa-shopping-cart fa-2x"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Valid Orders Processed</div>
                    <div class="h2 mb-0 fw-bold text-success"><?php echo number_format($summary['total_orders'] ?: 0); ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100 bg-info bg-opacity-10">
                <div class="card-body p-4 text-center">
                    <div class="bg-info text-white p-3 rounded-circle d-inline-block mb-3 shadow-sm">
                        <i class="fas fa-chart-line fa-2x"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Average Order Value</div>
                    <div class="h2 mb-0 fw-bold text-info">₹<?php echo number_format($summary['avg_order_value'] ?: 0, 2); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <!-- Top Sellers -->
        <div class="col-lg-7">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="fas fa-trophy text-warning me-2"></i>Top Selling Products</h5>
                </div>
                <div class="card-body px-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="text-muted text-uppercase small" style="background: transparent;">
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th class="text-center">Units Sold</th>
                                    <th class="text-end">Revenue Gen</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($has_order_items && mysqli_num_rows($top_sellers) > 0): ?>
                                    <?php while ($item = mysqli_fetch_assoc($top_sellers)): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php $imgSrc = getProductImageSrc($item['image'], '../assets/'); ?>
                                                <img src="<?php echo $imgSrc; ?>" class="rounded me-3" style="width: 40px; height: 40px; object-fit: cover;" onerror="this.src='../assets/images/placeholder.jpg'">
                                                <span class="fw-bold"><?php echo htmlspecialchars($item['name']); ?></span>
                                            </div>
                                        </td>
                                        <td class="text-muted"><?php echo htmlspecialchars($item['category']); ?></td>
                                        <td class="text-center"><span class="badge bg-success rounded-pill px-3 py-2"><?php echo $item['total_qty_sold']; ?></span></td>
                                        <td class="text-end fw-bold text-primary">₹<?php echo number_format($item['revenue'], 2); ?></td>
                                    </tr>
                                    <?php
    endwhile; ?>
                                <?php
else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <i class="fas fa-boxes fa-2x mb-2 op-5"></i>
                                            <p class="mb-0">Not enough sales data available yet.</p>
                                        </td>
                                    </tr>
                                <?php
endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alerts -->
        <div class="col-lg-5">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alerts</h5>
                    <a href="manage_products.php" class="btn btn-sm btn-outline-danger rounded-pill px-3">Update Stock</a>
                </div>
                <div class="card-body px-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="text-muted text-uppercase small" style="background: transparent;">
                                <tr>
                                    <th>Item</th>
                                    <th class="text-end">Current Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($low_stock_items && mysqli_num_rows($low_stock_items) > 0): ?>
                                    <?php while ($item = mysqli_fetch_assoc($low_stock_items)): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <span class="fw-bold text-dark"><?php echo htmlspecialchars($item['name']); ?></span>
                                            </div>
                                            <div class="small text-muted"><?php echo htmlspecialchars($item['category']); ?></div>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($item['stock'] == 0): ?>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2">Out of Stock</span>
                                            <?php
        else: ?>
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-3 py-2"><?php echo $item['stock']; ?> Left</span>
                                            <?php
        endif; ?>
                                        </td>
                                    </tr>
                                    <?php
    endwhile; ?>
                                <?php
else: ?>
                                    <tr>
                                        <td colspan="2" class="text-center py-4 text-success">
                                            <i class="fas fa-check-circle fa-2x mb-2"></i>
                                            <p class="mb-0">All products are sufficiently stocked!</p>
                                        </td>
                                    </tr>
                                <?php
endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
