<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

$error = '';
$success = '';

// Handle add admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    }
    else {
        // Check if email already exists
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $error = "Email already registered!";
        }
        else {
            // Insert admin (STORING PLAIN TEXT PASSWORD - FOR DEMO ONLY)
            $insert_sql = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')";
            $stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt, "sss", $name, $email, $password);

            if (mysqli_stmt_execute($stmt)) {
                $success = "Admin added successfully!";
            }
            else {
                $error = "Failed to add admin. Please try again.";
            }
        }
    }
}

// Handle reset password
if (isset($_POST['reset_password'])) {
    $admin_id = intval($_POST['admin_id']);
    $new_password = "Admin@123"; // Default reset password

    $update_sql = "UPDATE users SET password = ? WHERE id = ? AND role = 'admin'";
    $stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt, "si", $new_password, $admin_id);

    if (mysqli_stmt_execute($stmt)) {
        $success = "Password reset to 'Admin@123' successfully!";
    }
    else {
        $error = "Failed to reset password.";
    }
}

// Handle delete admin
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    // Prevent self-deletion
    if ($delete_id == $_SESSION['admin_id']) {
        $error = "You cannot delete your own account!";
    }
    else {
        $delete_sql = "DELETE FROM users WHERE id = ? AND role = 'admin'";
        $stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($stmt, "i", $delete_id);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Admin deleted successfully!";
        }
        else {
            $error = "Failed to delete admin.";
        }
    }
}

// Get all admins
$admins = mysqli_query($conn, "SELECT * FROM users WHERE role = 'admin' ORDER BY created_at DESC");
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
        <h1 class="section-title h2 text-start mb-0"><i class="fas fa-user-shield text-primary me-2"></i>Manage Admins</h1>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php
endif; ?>
    
    <?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
    <?php
endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="fw-bold mb-0 text-primary">Add New Admin</h5>
                </div>
                <div class="card-body px-4 pb-4">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="name" class="form-label text-muted small fw-bold">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. John Doe">
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label text-muted small fw-bold">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" required placeholder="admin@example.com">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label text-muted small fw-bold">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="••••••••">
                        </div>
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label text-muted small fw-bold">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                        </div>
                        <button type="submit" name="add_admin" class="btn btn-primary w-100 rounded-pill fw-bold shadow-sm py-2">
                            <i class="fas fa-user-plus me-2"></i>Create Admin
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">System Administrators <span class="badge bg-primary rounded-pill ms-2"><?php echo mysqli_num_rows($admins); ?></span></h5>
                </div>
                <div class="card-body px-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="text-muted text-uppercase small" style="background: transparent;">
                                <tr>
                                    <th>Admin Profile</th>
                                    <th>Registered On</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($admin = mysqli_fetch_assoc($admins)): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold" style="width: 45px; height: 45px; font-size: 1.2rem;">
                                                <?php echo strtoupper(substr($admin['name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark d-flex align-items-center">
                                                    <?php echo htmlspecialchars($admin['name']); ?>
                                                    <?php if ($admin['id'] == $_SESSION['admin_id']): ?>
                                                    <span class="badge bg-info rounded-pill ms-2" style="font-size: 0.70rem;">You</span>
                                                    <?php
    endif; ?>
                                                </div>
                                                <div class="small text-muted"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($admin['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2">
                                            <i class="fas fa-calendar-alt me-1"></i><?php echo date('M j, Y', strtotime($admin['created_at'])); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            <form method="POST" action="" class="d-inline">
                                                <input type="hidden" name="admin_id" value="<?php echo $admin['id']; ?>">
                                                <button type="submit" name="reset_password" 
                                                        class="btn btn-sm btn-outline-warning rounded-pill px-3"
                                                        data-bs-toggle="tooltip" title="Reset Password"
                                                        onclick="return confirm('Reset password for this admin to \'Admin@123\'?')">
                                                    <i class="fas fa-key me-1"></i>Reset
                                                </button>
                                            </form>
                                            
                                            <?php if ($admin['id'] != $_SESSION['admin_id']): ?>
                                            <a href="manage_admins.php?delete_id=<?php echo $admin['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger rounded-circle" data-bs-toggle="tooltip" title="Delete Admin"
                                               onclick="return confirm('Are you sure you want to permanently delete this admin access?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <?php
    endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php
endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
