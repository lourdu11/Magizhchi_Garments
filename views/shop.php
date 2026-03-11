<?php include '../includes/header.php'; ?>

<div class="container py-5">

    <?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_SESSION['success_message']);
    unset($_SESSION['success_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php
endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($_SESSION['error_message']);
    unset($_SESSION['error_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php
endif; ?>

    <div class="row">
        <!-- Sidebar Filters -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Categories</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="shop.php"
                           class="list-group-item list-group-item-action <?php echo !isset($_GET['category']) ? 'active' : ''; ?>">
                            All Categories
                        </a>
                        <?php
$categories = getCategories($conn);
while ($category = mysqli_fetch_assoc($categories)):
?>
                        <a href="shop.php?category=<?php echo $category['id']; ?>"
                           class="list-group-item list-group-item-action <?php echo(isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </a>
                        <?php
endwhile; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="col-lg-9">
            <h2 class="section-title">
                <?php
if (isset($_GET['category'])) {
    $category_id = intval($_GET['category']);
    $category_result = mysqli_query($conn, "SELECT name FROM categories WHERE id = $category_id");
    if ($category_result && $category_name_row = mysqli_fetch_assoc($category_result)) {
        echo htmlspecialchars($category_name_row['name']) . ' Products';
    }
    else {
        echo 'All Products';
    }
}
else {
    echo 'All Products';
}
?>
            </h2>

            <div class="row">
                <?php
$category_id = isset($_GET['category']) ? intval($_GET['category']) : null;
$products = getProducts($conn, $category_id);

if ($products && mysqli_num_rows($products) > 0):
    while ($product = mysqli_fetch_assoc($products)):
?>
                <div class="col-xl-4 col-lg-6 col-md-6 mb-4">
                    <div class="card product-card h-100">
                        <img src="<?php echo htmlspecialchars((string)getProductImageSrc($product['image'], $baseAssets)); ?>"
                             class="card-img-top product-image"
                             alt="<?php echo htmlspecialchars((string)$product['name']); ?>"
                             onerror="this.src='<?php echo $baseAssets; ?>images/placeholder.jpg'">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="card-text flex-grow-1"><?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...</p>
                            <div class="mt-auto">
                                <p class="h5 text-primary mb-2">&#8377;<?php echo number_format($product['price'], 2); ?></p>
                                <p class="text-muted small mb-2">Category: <?php echo htmlspecialchars($product['category_name']); ?></p>
                                <p class="text-muted small mb-3">Stock: <?php echo $product['stock']; ?> available</p>
                                <div class="d-grid gap-2">
                                    <a href="product_details.php?id=<?php echo $product['id']; ?>"
                                       class="btn btn-outline-primary btn-sm">View Details</a>

                                    <?php if (isUserLoggedIn()): ?>
                                    <form method="POST" action="../api/cart_actions.php">
                                        <input type="hidden" name="add_to_cart" value="1">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <input type="hidden" name="redirect" value="<?php echo htmlspecialchars('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>">
                                        <button type="submit" class="btn btn-primary btn-sm w-100"
                                                <?php echo($product['stock'] <= 0) ? 'disabled' : ''; ?>>
                                            <i class="fas fa-cart-plus me-1"></i>
                                            <?php echo($product['stock'] <= 0) ? 'Out of Stock' : 'Add to Cart'; ?>
                                        </button>
                                    </form>
                                    <?php
        else: ?>
                                    <a href="login.php" class="btn btn-primary btn-sm">
                                        <i class="fas fa-sign-in-alt me-1"></i>Login to Buy
                                    </a>
                                    <?php
        endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
    endwhile;
else:
?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <h4>No products found</h4>
                        <p>Please check back later for new arrivals.</p>
                    </div>
                </div>
                <?php
endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
