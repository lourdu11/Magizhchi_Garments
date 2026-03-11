<?php
// Start session and include config
require_once '../api/config.php';

// Make sure session is started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in as admin
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header('Location: admin_dashboard.php');
    exit();
}

$error = '';

// Handle admin login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    // Check admin in database
    $sql = "SELECT * FROM users WHERE email = ? AND role = 'admin'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $admin = mysqli_fetch_assoc($result);

    if ($admin && $password === $admin['password']) {
        // Set session variables
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['role'] = 'admin';
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['user_name'] = $admin['name'];
        $_SESSION['user_email'] = $admin['email'];

        header('Location: admin_dashboard.php');
        exit();
    }
    else {
        $error = "Invalid admin credentials!";
    }
}
?>

<?php include '../includes/header.php'; ?>

<!-- Use a min-vh container so the login card is perfectly centered -->
<div class="container d-flex align-items-center justify-content-center" style="min-height: 80vh;">
    <div class="row w-100 justify-content-center">
        <div class="col-md-6 col-lg-5">
            <!-- Added glass-card class -->
            <div class="card glass-card shadow-lg border-0">
                <!-- Using Primary global gradient -->
                <div class="card-header bg-primary text-white text-center py-3 border-0 rounded-top" style="border-radius: 22px 22px 0 0 !important;">
                    <h4 class="mb-0 fw-bold">
                        <i class="fas fa-shield-alt me-2"></i>Admin Vault
                    </h4>
                </div>
                
                <div class="card-body p-4 p-md-5">
                    <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center mb-4">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <div><?php echo $error; ?></div>
                    </div>
                    <?php
endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label for="email" class="form-label fw-semibold">Admin Identifier</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0 bg-transparent">
                                    <i class="fas fa-envelope text-muted"></i>
                                </span>
                                <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" placeholder="admin@magizhchi.com" required autocomplete="email">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold">Passphrase</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0 bg-transparent">
                                    <i class="fas fa-lock text-muted"></i>
                                </span>
                                <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                            </div>
                        </div>
                        
                        <!-- Using animated base primary button -->
                        <button type="submit" class="btn btn-primary w-100 btn-lg mt-2 mb-3 fw-bold rounded-pill">
                            Authenticate <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </form>
                    
                    <div class="text-center mt-3">
                        <a href="../index.php" class="text-muted text-decoration-none small fw-medium transition-colors">
                            <i class="fas fa-arrow-left me-1"></i> Return to Site
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
