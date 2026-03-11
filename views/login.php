<?php include '../includes/header.php';


// Error handling through GET parameters
if (isset($_GET['error'])) {
    $error = htmlspecialchars($_GET['error']);
}
if (isset($_GET['success'])) {
    $success = htmlspecialchars($_GET['success']);
}
?>

<!-- Use a min-vh container so the card is perfectly centered -->
<div class="container d-flex align-items-center justify-content-center" style="min-height: 80vh;">
    <div class="row w-100 justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card glass-card shadow-lg border-0">
                <div class="card-header bg-primary text-white text-center py-3 border-0 rounded-top" style="border-radius: 22px 22px 0 0 !important;">
                    <h4 class="mb-0 fw-bold"><i class="fas fa-sign-in-alt me-2"></i>Login to Your Account</h4>
                </div>
                <div class="card-body p-4 p-md-5">
                    <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php
endif; ?>
                    
                    <form method="POST" action="../api/login.php">
                        <div class="mb-4">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0 bg-transparent">
                                    <i class="fas fa-envelope text-muted"></i>
                                </span>
                                <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0 bg-transparent">
                                    <i class="fas fa-lock text-muted"></i>
                                </span>
                                <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 btn-lg mt-2 mb-3 fw-bold rounded-pill">
                            Login <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p class="text-muted">Don't have an account? <a href="register.php" class="fw-semibold">Register here</a></p>
                        <p class="text-muted">Admin? <a href="../admin/admin_login.php" class="fw-semibold">Login to Admin Panel</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
