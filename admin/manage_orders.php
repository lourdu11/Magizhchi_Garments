<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $tracking_number = isset($_POST['tracking_number']) ? mysqli_real_escape_string($conn, $_POST['tracking_number']) : null;

    $sql = "UPDATE orders SET status = ?, tracking_number = ?, updated_at = NOW() WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssi", $status, $tracking_number, $order_id);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Order status updated successfully!";

    // Email notification removed for now to fix the error
    // You can enable it later when email is properly configured
    /*
     // Get user email for notification
     $email_sql = "SELECT u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?";
     $stmt2 = mysqli_prepare($conn, $email_sql);
     mysqli_stmt_bind_param($stmt2, "i", $order_id);
     mysqli_stmt_execute($stmt2);
     $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
     
     if ($result) {
     sendOrderStatusEmail($result['email'], $order_id, $status);
     }
     */
    }
    else {
        $_SESSION['error'] = "Failed to update order status.";
    }

    header('Location: manage_orders.php');
    exit();
}

// Handle delete order (only if cancelled)
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    $check_sql = "SELECT status FROM orders WHERE id = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, "i", $delete_id);
    mysqli_stmt_execute($stmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($order['status'] === 'Cancelled') {
        $delete_sql = "DELETE FROM orders WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($stmt, "i", $delete_id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Order deleted successfully!";
        }
        else {
            $_SESSION['error'] = "Failed to delete order.";
        }
    }
    else {
        $_SESSION['error'] = "Only cancelled orders can be deleted.";
    }

    header('Location: manage_orders.php');
    exit();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query with filters
$query = "SELECT o.*, u.name as customer_name, u.email, u.phone
          FROM orders o
          JOIN users u ON o.user_id = u.id
          WHERE 1=1";

$params = [];
$types = "";

if ($status_filter) {
    $query .= " AND o.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($date_from) {
    $query .= " AND DATE(o.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if ($date_to) {
    $query .= " AND DATE(o.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$query .= " ORDER BY o.created_at DESC";

// Prepare and execute query
$stmt = mysqli_prepare($conn, $query);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$orders = mysqli_stmt_get_result($stmt);

// Get statistics
$stats_sql = "SELECT
              COUNT(*) as total_orders,
              SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
              SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed,
              SUM(CASE WHEN status = 'Processing' THEN 1 ELSE 0 END) as processing,
              SUM(CASE WHEN status = 'Shipped' THEN 1 ELSE 0 END) as shipped,
              SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) as delivered,
              SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
              SUM(total_amount) as total_revenue
              FROM orders";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
        <h1 class="section-title h2 text-start mb-0"><i class="fas fa-boxes text-primary me-2"></i>Manage Orders</h1>
        <div>
            <a href="reports.php" class="btn btn-outline-success rounded-pill px-4 shadow-sm fw-bold me-2">
                <i class="fas fa-chart-bar me-2"></i>Reports
            </a>
            <button class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#filterModal">
                <i class="fas fa-filter me-2"></i>Filter
            </button>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success'];
    unset($_SESSION['success']); ?></div>
    <?php
endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?php echo $_SESSION['error'];
    unset($_SESSION['error']); ?></div>
    <?php
endif; ?>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-5">
        
        <div class="col-xl-2 col-md-4">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-3 text-center">
                    <div class="bg-primary bg-opacity-10 p-3 rounded-circle d-inline-block mb-3">
                        <i class="fas fa-shopping-bag fa-2x text-primary"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Orders</div>
                    <div class="h4 mb-0 fw-bold"><?php echo (int)$stats['total_orders']; ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-3 text-center">
                    <div class="bg-warning bg-opacity-10 p-3 rounded-circle d-inline-block mb-3">
                        <i class="fas fa-clock fa-2x text-warning"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending</div>
                    <div class="h4 mb-0 fw-bold"><?php echo (int)$stats['pending']; ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-3 text-center">
                    <div class="bg-info bg-opacity-10 p-3 rounded-circle d-inline-block mb-3">
                        <i class="fas fa-check-circle fa-2x text-info"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Confirmed</div>
                    <div class="h4 mb-0 fw-bold"><?php echo (int)$stats['confirmed']; ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-3 text-center">
                    <div class="bg-primary bg-opacity-10 p-3 rounded-circle d-inline-block mb-3">
                        <i class="fas fa-cog fa-2x text-primary"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Processing</div>
                    <div class="h4 mb-0 fw-bold"><?php echo (int)$stats['processing']; ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-3 text-center">
                    <div class="bg-success bg-opacity-10 p-3 rounded-circle d-inline-block mb-3">
                        <i class="fas fa-truck fa-2x text-success"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Shipped / Del'd</div>
                    <div class="h4 mb-0 fw-bold"><?php echo (int)$stats['shipped'] + (int)$stats['delivered']; ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-2 col-md-4">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-body p-3 text-center">
                    <div class="bg-danger bg-opacity-10 p-3 rounded-circle d-inline-block mb-3">
                        <i class="fas fa-times-circle fa-2x text-danger"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Cancelled</div>
                    <div class="h4 mb-0 fw-bold"><?php echo (int)$stats['cancelled']; ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card glass-card border-0 shadow-sm mb-5">
        <div class="card-header bg-transparent border-bottom-0 py-4 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Recorded Transactions</h5>
            <div class="text-white">
                <?php if ($status_filter): ?>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2 me-2 mb-1">Status: <?php echo $status_filter; ?></span>
                <?php
endif; ?>
                <?php if ($date_from): ?>
                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2 me-2 mb-1">From: <?php echo $date_from; ?></span>
                <?php
endif; ?>
                <?php if ($date_to): ?>
                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2 mb-1">To: <?php echo $date_to; ?></span>
                <?php
endif; ?>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-muted text-uppercase small" style="background: transparent;">
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                        <tr>
                            <td class="fw-bold text-primary">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                            <td class="fw-semibold px-4"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td>
                                <div class="text-muted small">
                                    <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($order['email']); ?><br>
                                    <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($order['phone']); ?>
                                </div>
                            </td>
                            <td class="fw-bold">₹<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <?php if ($order['payment_method'] === 'UPI'): ?>
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-2"><i class="fas fa-qrcode me-1"></i> UPI</span>
                                <?php
    else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2"><i class="fas fa-truck me-1"></i> COD</span>
                                <?php
    endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="" class="d-inline-block">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <div class="input-group input-group-sm mb-1" style="min-width: 140px;">
                                        <select name="status" class="form-select border-primary text-primary fw-semibold">
                                            <option value="Pending" <?php echo $order['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="Confirmed" <?php echo $order['status'] === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                            <option value="Processing" <?php echo $order['status'] === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                            <option value="Shipped" <?php echo $order['status'] === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                                            <option value="Delivered" <?php echo $order['status'] === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                                            <option value="Cancelled" <?php echo $order['status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn btn-primary px-2" data-bs-toggle="tooltip" title="Save Status">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </div>
                                    <?php if ($order['status'] === 'Shipped' || $order['status'] === 'Processing'): ?>
                                    <input type="text" name="tracking_number" class="form-control form-control-sm mt-1"
                                           placeholder="Tracking No." value="<?php echo htmlspecialchars($order['tracking_number'] ?? ''); ?>">
                                    <?php
    endif; ?>
                                </form>
                            </td>
                            <td class="text-muted small"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                            <td class="text-end px-3">                                
                                <a href="order_invoice.php?id=<?php echo $order['id']; ?>"
                                   class="btn btn-sm btn-outline-secondary rounded-circle" data-bs-toggle="tooltip" title="View Invoice" target="_blank">
                                    <i class="fas fa-file-invoice"></i>
                                </a>
                                
                                <?php if ($order['status'] === 'Cancelled'): ?>
                                <a href="manage_orders.php?delete_id=<?php echo $order['id']; ?>"
                                   class="btn btn-sm btn-outline-danger rounded-circle ms-1"
                                   onclick="return confirm('Are you sure you want to delete this order?')" data-bs-toggle="tooltip" title="Delete Order">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php
    endif; ?>
                            </td>
                        </tr>
                        <?php
endwhile; ?>
                        <?php if (mysqli_num_rows($orders) == 0): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fas fa-receipt fa-3x mb-3 op-5"></i>
                                    <h5>No orders found</h5>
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

<!-- Filter Modal -->
<div class="modal fade" id="filterModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Filter Orders</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Confirmed" <?php echo $status_filter === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="Processing" <?php echo $status_filter === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="Shipped" <?php echo $status_filter === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                            <option value="Delivered" <?php echo $status_filter === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="Cancelled" <?php echo $status_filter === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date From</label>
                            <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date To</label>
                            <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="manage_orders.php" class="btn btn-secondary">Clear Filters</a>
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
