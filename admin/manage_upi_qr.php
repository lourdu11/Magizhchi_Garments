<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

$success_msg = '';
$error_msg = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upi_id'])) {
    $upi_id = trim(mysqli_real_escape_string($conn, $_POST['upi_id']));

    if (empty($upi_id)) {
        $error_msg = "UPI ID cannot be empty.";
    }
    else {
        // Since there is only one settings row, we can just update it or insert if missing
        $check = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM payment_settings");
        $row = mysqli_fetch_assoc($check);
        if ($row['cnt'] > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE payment_settings SET upi_id = ?");
            mysqli_stmt_bind_param($stmt, "s", $upi_id);
        }
        else {
            $stmt = mysqli_prepare($conn, "INSERT INTO payment_settings (upi_id) VALUES (?)");
            mysqli_stmt_bind_param($stmt, "s", $upi_id);
        }

        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "UPI ID updated successfully! Dynamic QR will now use this ID.";
        }
        else {
            $error_msg = "Failed to update UPI ID. Please try again.";
        }
    }
}

// Fetch current UPI ID
$current_upi_id = '';
$fetch_upi = mysqli_query($conn, "SELECT upi_id FROM payment_settings LIMIT 1");
if ($row = mysqli_fetch_assoc($fetch_upi)) {
    $current_upi_id = $row['upi_id'];
}
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
        <h1 class="section-title h2 text-start mb-0"><i class="fas fa-qrcode text-primary me-2"></i>Manage UPI Settings</h1>
        <a href="view_upi_payments.php" class="btn btn-outline-primary rounded-pill px-4 fw-bold shadow-sm">
            <i class="fas fa-list me-2"></i>View Transactions
        </a>
    </div>

    <!-- Alert Messages -->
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

    <div class="row g-4 mb-5">
        <div class="col-lg-6">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="fw-bold mb-0 text-primary">UPI Configuration</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold">Active UPI ID / VPA</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-at text-muted"></i></span>
                                <input type="text" class="form-control border-start-0" id="upi_id" name="upi_id" 
                                       placeholder="e.g. merchant@icici" 
                                       value="<?php echo htmlspecialchars($current_upi_id); ?>" required>
                            </div>
                            <small class="text-muted mt-2 d-block">
                                The QR code displayed to customers on the checkout page will automatically update to point to this UPI ID.
                            </small>
                        </div>
                        
                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-bold shadow-sm">
                                <i class="fas fa-save me-2"></i>Save Configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="fw-bold mb-0"><i class="fas fa-qrcode text-secondary me-2"></i>Live QR Preview</h5>
                </div>
                <div class="card-body text-center d-flex flex-column justify-content-center align-items-center py-5">
                    <?php if ($current_upi_id): ?>
                        <p class="text-muted mb-4 small">Customers will see this exact QR code during checkout.</p>
                        
                        <!-- Using Google Chart API for dynamic QR generation -->
                        <?php
    $store_name = 'Magizhchi_Garments';
    $qr_string = "upi://pay?pa=" . urlencode($current_upi_id) . "&pn=" . urlencode($store_name) . "&cu=INR";
?>
                        <div class="bg-white d-inline-block p-3 rounded-4 shadow-sm border mb-3">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=<?php echo urlencode($qr_string); ?>" 
                                 alt="UPI QR Code" class="img-fluid rounded">
                        </div>
                        <h5 class="fw-bold mt-2 text-primary font-monospace"><?php echo htmlspecialchars($current_upi_id); ?></h5>
                    <?php
else: ?>
                        <div class="py-5 text-muted opacity-50">
                            <i class="fas fa-qrcode fa-4x mb-3 text-secondary"></i>
                            <h5 class="fw-bold">No UPI ID Configured</h5>
                            <p class="small">Enter a UPI ID on the left to generate the live QR code.</p>
                        </div>
                    <?php
endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
