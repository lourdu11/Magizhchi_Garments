<?php include '../includes/header.php';


// Error/Success handling through GET parameters
$error = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
$success = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
?>

<!-- Use a min-vh container so the card is perfectly centered -->
<div class="container d-flex align-items-center justify-content-center py-5" style="min-height: 80vh;">
    <div class="row w-100 justify-content-center">
        <div class="col-lg-7">
            <div class="card glass-card shadow-lg border-0">
                <div class="card-header bg-success text-white text-center py-3 border-0 rounded-top" style="border-radius: 22px 22px 0 0 !important;">
                    <h4 class="mb-0 fw-bold"><i class="fas fa-user-plus me-2"></i>Create New Account</h4>
                </div>
                <div class="card-body p-4 p-md-5">
                    <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php
endif; ?>
                    
                    <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php
endif; ?>
                    
                    <form method="POST" action="../api/register.php">
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="name" class="form-label fw-semibold">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 bg-transparent"><i class="fas fa-user text-muted"></i></span>
                                    <input type="text" class="form-control border-start-0 ps-0" id="name" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label for="email" class="form-label fw-semibold">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 bg-transparent"><i class="fas fa-envelope text-muted"></i></span>
                                    <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="password" class="form-label fw-semibold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 bg-transparent"><i class="fas fa-lock text-muted"></i></span>
                                    <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label for="confirm_password" class="form-label fw-semibold">Confirm Password</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 bg-transparent"><i class="fas fa-lock text-muted"></i></span>
                                    <input type="password" class="form-control border-start-0 ps-0" id="confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="phone" class="form-label fw-semibold">Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 bg-transparent"><i class="fas fa-phone text-muted"></i></span>
                                    <input type="text" class="form-control border-start-0 ps-0" id="phone" name="phone" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label for="address" class="form-label fw-semibold">Address</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 bg-transparent"><i class="fas fa-map-marker-alt text-muted"></i></span>
                                    <textarea class="form-control border-start-0 ps-0" id="address" name="address" rows="1" required></textarea>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success w-100 btn-lg mt-2 mb-3 fw-bold rounded-pill">
                            Register <i class="fas fa-chevron-right ms-2"></i>
                        </button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <p class="text-muted">Already have an account? <a href="login.php" class="fw-semibold text-success">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
