<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <h1 class="display-4 fw-bold mb-4">Welcome to Magizhchi Garments</h1>
        <p class="lead mb-4">Discover the latest fashion trends with quality and style</p>
        <a href="views/shop.php" class="btn btn-light btn-lg">Shop Now</a>
    </div>
</section>

<!-- Flash Messages -->
<div class="container mt-3">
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
</div>

<!-- Featured Products -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Featured Products</h2>
        </div>
        <div class="row">
            <?php
$products = getProducts($conn);
$count = 0;
if ($products && mysqli_num_rows($products) > 0):
    while ($product = mysqli_fetch_assoc($products)):
        if ($count >= 6)
            break;
?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card product-card h-100">
                    <img src="<?php echo htmlspecialchars((string)getProductImageSrc($product['image'], $baseAssets)); ?>"
                        class="card-img-top product-image" alt="<?php echo htmlspecialchars((string)$product['name']); ?>"
                        onerror="this.src='<?php echo $baseAssets; ?>images/placeholder.jpg'">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </h5>
                        <p class="card-text flex-grow-1">
                            <?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>...
                        </p>
                        <div class="mt-auto">
                            <p class="h5 text-primary mb-3">₹
                                <?php echo number_format($product['price'], 2); ?>
                            </p>
                            <a href="views/product_details.php?id=<?php echo $product['id']; ?>"
                                class="btn btn-outline-primary btn-sm">View Details</a>
                            <?php if (isUserLoggedIn()): ?>
                            <form method="POST" action="api/cart_actions.php">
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
                            <a href="views/login.php" class="btn btn-primary btn-sm">Login to Buy</a>
                            <?php
        endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        $count++;
    endwhile;
else:
?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <h4>No products available</h4>
                    <p>Please check back later for new arrivals.</p>
                </div>
            </div>
            <?php
endif; ?>
        </div>
        <?php if ($count > 0): ?>
        <div class="text-center mt-4">
            <a href="views/shop.php" class="btn btn-primary btn-lg">View All Products</a>
        </div>
        <?php
endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
