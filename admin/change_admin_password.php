<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

$error = '';
$success = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    // Get current admin data
    $admin_sql = "SELECT * FROM users WHERE id = ? AND role = 'admin'";
    $stmt = mysqli_prepare($conn, $admin_sql);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['admin_id']);
    mysqli_stmt_execute($stmt);
    $admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    // Check current password (PLAIN TEXT COMPARISON - FOR DEMO ONLY)
    if ($current_password !== $admin['password']) {
        $error = "Current password is incorrect!";
    }
    elseif ($new_password !== $confirm_new_password) {
        $error = "New passwords do not match!";
    }
    else {
        // Update password (STORING PLAIN TEXT - FOR DEMO ONLY)
        $update_sql = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "si", $new_password, $_SESSION['admin_id']);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Password updated successfully!";
        }
        else {
            $error = "Failed to update password. Please try again.";
        }
    }
}
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="row justify-content-center pt-5">
        <div class="col-lg-5 col-md-8">
            <div class="card glass-card border-0 shadow-lg">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4 text-center">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h4 class="fw-bold mb-0 text-primary">Change Password</h4>
                    <p class="text-muted small mt-1">Update your administrator security credentials</p>
                </div>
                <div class="card-body px-5 pb-5 pt-3">
                    <?php if ($error): ?>
                    <div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?></div>
                    <?php
endif; ?>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div>
                    <?php
endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label for="current_password" class="form-label text-muted small fw-bold">Current Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-key text-muted"></i></span>
                                <input type="password" class="form-control border-start-0" id="current_password" name="current_password" required placeholder="Enter current password">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label text-muted small fw-bold">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-shield-alt text-muted"></i></span>
                                <input type="password" class="form-control border-start-0" id="new_password" name="new_password" required placeholder="Create new password">
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="confirm_new_password" class="form-label text-muted small fw-bold">Confirm New Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-check-double text-muted"></i></span>
                                <input type="password" class="form-control border-start-0" id="confirm_new_password" name="confirm_new_password" required placeholder="Repeat new password">
                            </div>
                        </div>
                        
                        <hr class="my-4 text-muted">
                        
                        <div class="d-flex flex-column flex-sm-row gap-3">
                            <a href="admin_dashboard.php" class="btn btn-light rounded-pill px-4 fw-bold w-100 shadow-sm order-2 order-sm-1">Cancel</a>
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold w-100 shadow-sm order-1 order-sm-2">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
