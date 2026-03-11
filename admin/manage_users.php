<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

// Handle Search Filter safely
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, trim($_GET['search'])) : '';

$query = "SELECT * FROM users WHERE role = 'customer'";
if ($search !== '') {
    $query .= " AND (name LIKE '%$search%' OR email LIKE '%$search%')";
}
$query .= " ORDER BY created_at DESC";

$users = mysqli_query($conn, $query);
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
        <h1 class="section-title h2 text-start mb-0"><i class="fas fa-users text-primary me-2"></i>Manage Customers</h1>
    </div>

    <!-- Filter Card -->
    <div class="card glass-card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="manage_users.php" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label text-muted small fw-bold">Search Customers</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 shadow-sm fw-bold">Search</button>
                    <?php if ($search): ?>
                        <a href="manage_users.php" class="btn btn-outline-secondary w-100">Clear</a>
                    <?php
endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="card glass-card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">Customer Directory <span class="badge bg-primary rounded-pill ms-2"><?php echo mysqli_num_rows($users); ?></span></h5>
        </div>
        <div class="card-body px-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-muted text-uppercase small" style="background: transparent;">
                        <tr>
                            <th>ID</th>
                            <th>Customer Info</th>
                            <th>Contact Details</th>
                            <th>Registered On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = mysqli_fetch_assoc($users)): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?php echo str_pad($user['id'], 5, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3 fw-bold" style="width: 45px; height: 45px; font-size: 1.2rem;">
                                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($user['name']); ?></div>
                                        <?php if (!empty($user['address'])): ?>
                                            <div class="small text-muted text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($user['address']); ?>"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($user['address']); ?></div>
                                        <?php
    endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small">
                                    <div class="mb-1"><i class="fas fa-envelope text-muted me-2"></i><?php echo htmlspecialchars($user['email']); ?></div>
                                    <?php if (!empty($user['phone'])): ?>
                                        <div><i class="fas fa-phone text-muted me-2"></i><?php echo htmlspecialchars($user['phone']); ?></div>
                                    <?php
    endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2">
                                    <i class="fas fa-calendar-alt me-1"></i><?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                </span>
                            </td>
                        </tr>
                        <?php
endwhile; ?>
                        
                        <?php if (mysqli_num_rows($users) == 0): ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="fas fa-users fa-3x mb-3 op-5"></i>
                                    <h5>No customers found</h5>
                                    <?php if ($search): ?>
                                        <p>No customers matching "<?php echo htmlspecialchars($search); ?>"</p>
                                    <?php
    endif; ?>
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
