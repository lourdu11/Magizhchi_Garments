<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

$success_msg = '';
$error_msg = '';

// Handle Approval / Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['ut_id']) && isset($_POST['order_id'])) {
    $action = $_POST['action']; // 'approve' or 'reject'
    $ut_id = (int)$_POST['ut_id'];
    $order_id = (int)$_POST['order_id'];

    $new_ut_status = ($action === 'approve') ? 'Approved' : 'Rejected';

    // Update upi_transactions
    $stmt1 = mysqli_prepare($conn, "UPDATE upi_transactions SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt1, "si", $new_ut_status, $ut_id);

    if (mysqli_stmt_execute($stmt1)) {
        if ($action === 'approve') {
            // Update order status to Processing (or Paid if you prefer, but Processing is standard after confirmation)
            $stmt2 = mysqli_prepare($conn, "UPDATE orders SET status = 'Processing' WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, "i", $order_id);
            mysqli_stmt_execute($stmt2);
            $success_msg = "Transaction Approved! Order #$order_id is now Processing.";
        }
        else {
            // Rejected
            $stmt2 = mysqli_prepare($conn, "UPDATE orders SET status = 'Pending' WHERE id = ?");
            mysqli_stmt_bind_param($stmt2, "i", $order_id);
            mysqli_stmt_execute($stmt2);
            $success_msg = "Transaction Rejected.";
        }
    }
    else {
        $error_msg = "Database update failed.";
    }
}

// Get UPI payments
$payments_sql = "SELECT o.*, u.name as customer_name, u.email,
                  ut.id as ut_id, ut.transaction_id as upi_tx_id, ut.screenshot_path, ut.status as ut_status, ut.created_at as submit_time
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                LEFT JOIN upi_transactions ut ON o.id = ut.order_id
                WHERE o.payment_method = 'UPI' 
                ORDER BY o.created_at DESC";
$payments = mysqli_query($conn, $payments_sql);

// Statistics
$stats_sql = "SELECT 
              COUNT(*) as total_upi,
              SUM(total_amount) as total_amount,
              AVG(total_amount) as avg_amount
              FROM orders 
              WHERE payment_method = 'UPI'";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
        <h1 class="section-title h2 text-start mb-0"><i class="fas fa-money-check-alt text-primary me-2"></i>UPI Verifications</h1>
        <a href="manage_upi_qr.php" class="btn btn-outline-primary rounded-pill px-4 fw-bold shadow-sm">
            <i class="fas fa-qrcode me-2"></i>QR Manager
        </a>
    </div>
    
    <?php if ($success_msg): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php
endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error_msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php
endif; ?>

    <!-- Statistics -->
    <div class="row g-4 mb-5">
        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100 bg-primary bg-opacity-10">
                <div class="card-body p-4 text-center">
                    <div class="bg-primary text-white p-3 rounded-circle d-inline-block mb-3 shadow-sm">
                        <i class="fas fa-list-ol fa-2x"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total UPI Orders</div>
                    <div class="h2 mb-0 fw-bold text-primary"><?php echo $stats['total_upi']; ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100 bg-success bg-opacity-10">
                <div class="card-body p-4 text-center">
                    <div class="bg-success text-white p-3 rounded-circle d-inline-block mb-3 shadow-sm">
                        <i class="fas fa-rupee-sign fa-2x"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Amount</div>
                    <div class="h2 mb-0 fw-bold text-success">₹<?php echo number_format($stats['total_amount'] ?: 0, 2); ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6">
            <div class="card glass-card border-0 shadow-sm h-100 bg-info bg-opacity-10">
                <div class="card-body p-4 text-center">
                    <div class="bg-info text-white p-3 rounded-circle d-inline-block mb-3 shadow-sm">
                        <i class="fas fa-calculator fa-2x"></i>
                    </div>
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Average Order Value</div>
                    <div class="h2 mb-0 fw-bold text-info">₹<?php echo number_format($stats['avg_amount'] ?: 0, 2); ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payments Table -->
    <div class="card glass-card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Transaction Proofs <span class="badge bg-primary rounded-pill ms-2"><?php echo mysqli_num_rows($payments); ?></span></h5>
        </div>
        <div class="card-body px-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-muted text-uppercase small" style="background: transparent;">
                        <tr>
                            <th>Order ID</th>
                            <th>Customer Info</th>
                            <th>Amount</th>
                            <th>Tx Details</th>
                            <th class="text-center">Screenshot</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($payments) > 0): ?>
                            <?php while ($payment = mysqli_fetch_assoc($payments)): ?>
                                <tr>
                                    <td class="fw-bold text-muted">#<?php echo str_pad($payment['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($payment['customer_name']); ?></div>
                                        <div class="small text-muted"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($payment['email']); ?></div>
                                    </td>
                                    <td class="fw-bold text-primary">₹<?php echo number_format($payment['total_amount'], 2); ?></td>
                                    
                                    <td>
                                        <?php if ($payment['ut_id']): ?>
                                            <code class="bg-light px-2 py-1 rounded border"><?php echo htmlspecialchars($payment['upi_tx_id']); ?></code><br>
                                            <small class="text-muted"><i class="fas fa-clock me-1"></i><?php echo date('M j, Y g:i A', strtotime($payment['submit_time'])); ?></small>
                                        <?php
        else: ?>
                                            <span class="text-muted fst-italic small">Awaiting user submission...</span>
                                        <?php
        endif; ?>
                                    </td>
                                    
                                    <td class="text-center">
                                        <?php if ($payment['ut_id'] && $payment['screenshot_path']): ?>
                                            <a href="../<?php echo htmlspecialchars($payment['screenshot_path']); ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-3 shadow-sm">
                                                <i class="fas fa-image me-1"></i>View
                                            </a>
                                        <?php
        elseif ($payment['ut_id']): ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1">No IMG</span>
                                        <?php
        else: ?>
                                            <span class="text-muted">-</span>
                                        <?php
        endif; ?>
                                    </td>
                                    
                                    <td class="text-center">
                                        <div class="d-flex flex-column align-items-center gap-1">
                                            <?php if ($payment['ut_id']): ?>
                                                <?php
            $bClass = 'warning';
            if ($payment['ut_status'] === 'Approved')
                $bClass = 'success';
            if ($payment['ut_status'] === 'Rejected')
                $bClass = 'danger';
?>
                                                <span class="badge bg-<?php echo $bClass; ?> bg-opacity-10 text-<?php echo $bClass; ?> border border-<?php echo $bClass; ?> border-opacity-25 px-2 py-1 w-100">
                                                    <?php echo $payment['ut_status']; ?>
                                                </span>
                                            <?php
        else: ?>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1 w-100">Awaiting Form</span>
                                            <?php
        endif; ?>
                                            
                                            <span class="badge bg-<?php echo getOrderStatusBadge($payment['status']); ?> bg-opacity-10 text-<?php echo getOrderStatusBadge($payment['status']); ?> border border-<?php echo getOrderStatusBadge($payment['status']); ?> border-opacity-25 px-2 py-1 w-100">
                                                Order: <?php echo $payment['status']; ?>
                                            </span>
                                        </div>
                                    </td>
                                    
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <?php if ($payment['ut_id'] && $payment['ut_status'] === 'Pending'): ?>
                                                <form method="POST" action="" class="d-inline">
                                                    <input type="hidden" name="ut_id" value="<?php echo $payment['ut_id']; ?>">
                                                    <input type="hidden" name="order_id" value="<?php echo $payment['id']; ?>">
                                                    <input type="hidden" name="action" value="approve">
                                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-circle shadow-sm" data-bs-toggle="tooltip" title="Approve Payment" onclick="return confirm('Approve this payment?')">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" action="" class="d-inline">
                                                    <input type="hidden" name="ut_id" value="<?php echo $payment['ut_id']; ?>">
                                                    <input type="hidden" name="order_id" value="<?php echo $payment['id']; ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle shadow-sm" data-bs-toggle="tooltip" title="Reject Payment" onclick="return confirm('Reject this payment proof?')">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
                                            <?php
        endif; ?>
                                            <a href="order_invoice.php?id=<?php echo $payment['id']; ?>" class="btn btn-sm btn-outline-primary rounded-circle shadow-sm" target="_blank" data-bs-toggle="tooltip" title="View Invoice">
                                                <i class="fas fa-file-invoice"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php
    endwhile; ?>
                        <?php
else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="fas fa-receipt fa-3x text-muted mb-3 op-5"></i>
                                    <h5>No UPI Payments Yet</h5>
                                    <p class="text-muted">Customers have not submitted any UPI orders.</p>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
