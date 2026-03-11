<?php include '../includes/header.php';


// Check if user is logged in
if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get cart items
$cart_sql = "SELECT c.*, p.name, p.price, p.image, p.stock 
             FROM cart c 
             JOIN products p ON c.product_id = p.id 
             WHERE c.user_id = ?";
$stmt = mysqli_prepare($conn, $cart_sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$cart_items = mysqli_stmt_get_result($stmt);

$total_amount = 0;
?>

<div class="container py-5">
    <?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($_SESSION['success_message']);
    unset($_SESSION['success_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php
endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($_SESSION['error_message']);
    unset($_SESSION['error_message']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php
endif; ?>

    <h2 class="mb-4">Shopping Cart</h2>

    <?php if (mysqli_num_rows($cart_items) > 0): ?>
    <div class="row">
        <div class="col-lg-8">
            <?php while ($item = mysqli_fetch_assoc($cart_items)):
        $subtotal = $item['price'] * $item['quantity'];
        $total_amount += $subtotal;
?>
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-2">
                            <img src="<?php echo getProductImageSrc($item['image'], $baseAssets); ?>"
                                class="img-fluid rounded" alt="<?php echo htmlspecialchars($item['name']); ?>"
                                onerror="this.src='<?php echo $baseAssets; ?>images/placeholder.jpg'">
                        </div>
                        <div class="col-md-4">
                            <h5 class="card-title">
                                <?php echo htmlspecialchars($item['name']); ?>
                            </h5>
                            <p class="text-primary h5">₹
                                <?php echo number_format($item['price'], 2); ?>
                            </p>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group">
                                <input type="number" class="form-control quantity-input"
                                    value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>"
                                    onchange="updateCart(<?php echo $item['product_id']; ?>, this.value)">
                            </div>
                            <small class="text-muted">Max:
                                <?php echo $item['stock']; ?>
                            </small>
                        </div>
                        <div class="col-md-2">
                            <p class="h6">₹
                                <?php echo number_format($subtotal, 2); ?>
                            </p>
                        </div>
                        <div class="col-md-1">
                            <a href="../api/cart_actions.php?action=remove&product_id=<?php echo $item['product_id']; ?>"
                                class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Remove this item from cart?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php
    endwhile; ?>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span>Subtotal:</span>
                        <span>₹
                            <?php echo number_format($total_amount, 2); ?>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span>Shipping:</span>
                        <span>₹0.00</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Total:</strong>
                        <strong>₹
                            <?php echo number_format($total_amount, 2); ?>
                        </strong>
                    </div>
                    <a href="checkout.php" class="btn btn-primary w-100 btn-lg">Proceed to Checkout</a>
                    <a href="shop.php" class="btn btn-outline-secondary w-100 mt-2">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
    <?php
else: ?>
    <div class="text-center py-5">
        <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
        <h3>Your cart is empty</h3>
        <p class="text-muted mb-4">Add some products to your cart to continue shopping.</p>
        <a href="shop.php" class="btn btn-primary btn-lg">Start Shopping</a>
    </div>
    <?php
endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
