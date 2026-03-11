<?php include '../includes/header.php';

if (!isset($_GET['id'])) {
    header('Location: shop.php');
    exit();
}

$product_id = intval($_GET['id']);
$product = getProductById($conn, $product_id);

if (!$product) {
    echo '<div class="alert alert-danger">Product not found!</div>';
    include '../includes/footer.php';
    exit();
}
?>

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
        <div class="col-md-6">
            <img src="<?php echo getProductImageSrc($product['image'], $baseAssets); ?>"
                 class="img-fluid rounded"
                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                 onerror="this.src='<?php echo $baseAssets; ?>images/placeholder.jpg'">
        </div>
        <div class="col-md-6">
            <h1 class="mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
            <p class="h3 text-primary mb-3">&#8377;<?php echo number_format($product['price'], 2); ?></p>

            <div class="mb-3">
                <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category_name']); ?></span>
                <span class="badge bg-<?php echo $product['stock'] > 0 ? 'success' : 'danger'; ?> ms-2">
                    <?php echo $product['stock'] > 0 ? 'In Stock' : 'Out of Stock'; ?>
                </span>
            </div>

            <p class="mb-4"><?php echo htmlspecialchars($product['description']); ?></p>

            <?php if ($product['stock'] > 0): ?>

            <?php if (isUserLoggedIn()): ?>
            <!-- ✅ Proper POST form — quantity input is inside the form -->
            <form method="POST" action="../api/cart_actions.php">
                <input type="hidden" name="add_to_cart" value="1">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>">

                <div class="row mb-4">
                    <div class="col-md-4">
                        <label for="quantity" class="form-label">Quantity:</label>
                        <input type="number" id="quantity" name="quantity"
                               class="form-control" value="1" min="1" max="<?php echo $product['stock']; ?>">
                    </div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                    </button>
                    <a href="shop.php" class="btn btn-outline-secondary btn-lg">Continue Shopping</a>
                </div>
            </form>
            <?php
    else: ?>
            <a href="login.php" class="btn btn-primary btn-lg">
                <i class="fas fa-sign-in-alt me-2"></i>Login to Purchase
            </a>
            <a href="shop.php" class="btn btn-outline-secondary btn-lg ms-2">Continue Shopping</a>
            <?php
    endif; ?>

            <?php
else: ?>
            <div class="alert alert-warning">
                <h5>Out of Stock</h5>
                <p class="mb-0">This product is currently out of stock. Please check back later.</p>
            </div>
            <a href="shop.php" class="btn btn-outline-secondary btn-lg">Continue Shopping</a>
            <?php
endif; ?>

            <div class="mt-4">
                <h5>Product Details</h5>
                <ul>
                    <li>Category: <?php echo htmlspecialchars($product['category_name']); ?></li>
                    <li>Available Stock: <?php echo $product['stock']; ?> units</li>
                    <li>Price: &#8377;<?php echo number_format($product['price'], 2); ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
