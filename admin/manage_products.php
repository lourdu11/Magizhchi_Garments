<?php
// Admin authentication - FIXED PATH
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

// Get all products with category names
// Handle search/filter inputs safely
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, trim($_GET['search'])) : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : '';
$price_filter = isset($_GET['price_filter']) ? $_GET['price_filter'] : '';

// Build Base Query
$query = "SELECT p.*, c.name as category_name 
         FROM products p 
         LEFT JOIN categories c ON p.category_id = c.id 
         WHERE 1=1";

// Append Filters
if ($search !== '') {
    $query .= " AND p.name LIKE '%$search%'";
}
if ($category_filter !== '') {
    $query .= " AND p.category_id = '$category_filter'";
}
if ($price_filter === 'under_1000') {
    $query .= " AND p.price < 1000";
}
elseif ($price_filter === 'over_1000') {
    $query .= " AND p.price >= 1000";
}

$query .= " ORDER BY p.created_at DESC";
$products = mysqli_query($conn, $query);

// Fetch categories for the filter dropdown
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4 min-vh-100">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mb-4 gap-3">
        <h1 class="section-title h2 text-start mb-0"><i class="fas fa-boxes text-primary me-2"></i>Manage Products</h1>
        <a href="add_product.php" class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold">
            <i class="fas fa-plus me-2"></i>Add Product
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card glass-card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <form method="GET" action="manage_products.php" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label text-muted small fw-bold">Search Products</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Product name..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted small fw-bold">Category</label>
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php if ($category_filter == $cat['id'])
        echo 'selected'; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php
endwhile; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-muted small fw-bold">Price Range</label>
                    <select name="price_filter" class="form-select">
                        <option value="">Any Price</option>
                        <option value="under_1000" <?php if ($price_filter == 'under_1000')
    echo 'selected'; ?>>Under ₹1,000</option>
                        <option value="over_1000" <?php if ($price_filter == 'over_1000')
    echo 'selected'; ?>>₹1,000 & Above</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary w-100 shadow-sm">Filter</button>
                    <?php if ($search || $category_filter || $price_filter): ?>
                        <a href="manage_products.php" class="btn btn-outline-secondary w-100">Clear</a>
                    <?php
endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Products Table Card -->
    <div class="card glass-card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom-0 pt-4 pb-2 px-4">
            <h5 class="fw-bold mb-0">Inventory List <span class="badge bg-primary rounded-pill ms-2"><?php echo mysqli_num_rows($products); ?></span></h5>
        </div>
        <div class="card-body px-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="text-muted text-uppercase small" style="background: transparent;">
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock Status</th>
                            <th>Added On</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($product = mysqli_fetch_assoc($products)): ?>
                        <tr>
                            <td>
                                <?php $imgSrc = getProductImageSrc($product['image'], '../assets/'); ?>
                                <img src="<?php echo $imgSrc; ?>"
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     class="rounded shadow-sm"
                                     style="width: 50px; height: 50px; object-fit: cover;"
                                     onerror="this.src='../assets/images/placeholder.jpg'">
                            </td>
                            <td class="fw-bold"><?php echo htmlspecialchars($product['name']); ?></td>
                            <td class="text-muted"><?php echo htmlspecialchars($product['category_name']); ?></td>
                            <td class="fw-semibold">₹<?php echo number_format($product['price'], 2); ?></td>
                            <td>
                                <?php
    if ($product['stock'] > 10) {
        echo '<span class="badge bg-success bg-opacity-10 py-2 px-3 text-success rounded-pill border border-success border-opacity-25"><i class="fas fa-check-circle me-1"></i>In Stock (' . $product['stock'] . ')</span>';
    }
    elseif ($product['stock'] > 0) {
        echo '<span class="badge bg-warning bg-opacity-10 py-2 px-3 text-warning rounded-pill border border-warning border-opacity-25"><i class="fas fa-exclamation-triangle me-1"></i>Low Stock (' . $product['stock'] . ')</span>';
    }
    else {
        echo '<span class="badge bg-danger bg-opacity-10 py-2 px-3 text-danger rounded-pill border border-danger border-opacity-25"><i class="fas fa-times-circle me-1"></i>Out of Stock</span>';
    }
?>
                            </td>
                            <td class="text-muted small"><?php echo date('M j, Y', strtotime($product['created_at'])); ?></td>
                            <td class="text-end">
                                <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-primary rounded-circle" data-bs-toggle="tooltip" title="Edit">
                                    <i class="fas fa-pen"></i>
                                </a>
                                <a href="delete_product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-outline-danger rounded-circle ms-1" onclick="return confirm('Are you sure you want to delete this product?')" data-bs-toggle="tooltip" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php
endwhile; ?>
                        <?php if (mysqli_num_rows($products) == 0): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-folder-open fa-3x mb-3 op-5"></i>
                                    <h5>No products found</h5>
                                    <p>Try adjusting your search or filters.</p>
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
