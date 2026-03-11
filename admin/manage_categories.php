<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

$error = '';
$success = '';

// Handle add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    $sql = "INSERT INTO categories (name, description) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $name, $description);

    if (mysqli_stmt_execute($stmt)) {
        $success = "Category added successfully!";
    }
    else {
        $error = "Failed to add category. Category name might already exist.";
    }
}

// Handle delete category
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    // Check if category has products
    $check_sql = "SELECT COUNT(*) as count FROM products WHERE category_id = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, "i", $delete_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($result['count'] > 0) {
        $error = "Cannot delete category. There are products associated with this category.";
    }
    else {
        $delete_sql = "DELETE FROM categories WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($stmt, "i", $delete_id);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Category deleted successfully!";
        }
        else {
            $error = "Failed to delete category.";
        }
    }
}

// Get all categories
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
        <h1 class="section-title h2 text-start mb-0"><i class="fas fa-tags text-primary me-2"></i>Manage Categories</h1>
    </div>
    <div class="row">
    <div class="row g-4">
        <!-- Add Category Form -->
        <div class="col-lg-4">
            <div class="card glass-card border-0 shadow-sm mb-4 h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4">
                    <h5 class="fw-bold mb-0 text-primary">Add New Category</h5>
                </div>
                <div class="card-body px-4">
                    <?php if ($error && isset($_POST['add_category'])): ?>
                    <div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?></div>
                    <?php
endif; ?>
                    
                    <?php if ($success && isset($_POST['add_category'])): ?>
                    <div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div>
                    <?php
endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="name" class="form-label text-muted small fw-bold">Category Name</label>
                            <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. T-Shirts">
                        </div>
                        <div class="mb-4">
                            <label for="description" class="form-label text-muted small fw-bold">Description <span class="text-secondary fw-normal">(Optional)</span></label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Brief description of category..."></textarea>
                        </div>
                        <button type="submit" name="add_category" class="btn btn-primary w-100 rounded-pill fw-bold shadow-sm py-2">
                            <i class="fas fa-plus me-2"></i>Add Category
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Categories List -->
        <div class="col-lg-8">
            <div class="card glass-card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">All Categories <span class="badge bg-primary rounded-pill ms-2"><?php echo mysqli_num_rows($categories); ?></span></h5>
                </div>
                <div class="card-body px-4">
                    <?php if ($error && isset($_GET['delete_id'])): ?>
                    <div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?></div>
                    <?php
endif; ?>
                    
                    <?php if ($success && isset($_GET['delete_id'])): ?>
                    <div class="alert alert-success border-0 shadow-sm"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div>
                    <?php
endif; ?>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="text-muted text-uppercase small" style="background: transparent;">
                                <tr>
                                    <th>ID</th>
                                    <th>Category Details</th>
                                    <th>Created At</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($category = mysqli_fetch_assoc($categories)): ?>
                                <tr>
                                    <td class="fw-bold text-muted">#<?php echo str_pad($category['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($category['name']); ?></div>
                                        <?php if (!empty($category['description'])): ?>
                                            <div class="small text-muted text-truncate" style="max-width: 250px;" title="<?php echo htmlspecialchars($category['description']); ?>">
                                                <?php echo htmlspecialchars($category['description']); ?>
                                            </div>
                                        <?php
    endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2">
                                            <i class="fas fa-calendar-alt me-1"></i><?php echo date('M j, Y', strtotime($category['created_at'])); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="manage_categories.php?delete_id=<?php echo $category['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger rounded-circle" data-bs-toggle="tooltip" title="Delete Category"
                                           onclick="return confirm('Are you sure you want to delete this category?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php
endwhile; ?>
                                <?php if (mysqli_num_rows($categories) == 0): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="fas fa-tags fa-3x mb-3 op-5"></i>
                                            <h5>No categories created</h5>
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
