<?php
// No session_start() here — already done in config.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isUserLoggedIn()) {
    // Remember where they wanted to go, then send to login
    header('Location: ../views/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// -------------------------------------------------------
// POST handler: "Add to Cart" button from shop/product pages
// -------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $redirect = isset($_POST['redirect']) ? $_POST['redirect'] : '../views/shop.php';

    if ($product_id > 0) {
        // Check if item already exists in cart
        $check_sql = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
        $stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            // Product already in cart — increase quantity
            $existing = mysqli_fetch_assoc($result);
            $new_qty = $existing['quantity'] + $quantity;
            $update_sql = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "iii", $new_qty, $user_id, $product_id);
            mysqli_stmt_execute($stmt);
        }
        else {
            // New item — insert
            $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt, "iii", $user_id, $product_id, $quantity);
            mysqli_stmt_execute($stmt);
        }

        $_SESSION['success_message'] = "Product added to cart successfully!";
    }

    // Redirect back to the page the user came from (shop / product details / home)
    header('Location: ' . $redirect);
    exit();
}

// -------------------------------------------------------
// GET handler: update quantity / remove (used from cart page)
// -------------------------------------------------------
if (isset($_GET['action']) && isset($_GET['product_id'])) {
    $action = $_GET['action'];
    $product_id = intval($_GET['product_id']);

    switch ($action) {
        case 'add':
            $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
            $check_sql = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
            $stmt = mysqli_prepare($conn, $check_sql);
            mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) > 0) {
                $existing = mysqli_fetch_assoc($result);
                $new_qty = $existing['quantity'] + $quantity;
                $update_sql = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
                $stmt = mysqli_prepare($conn, $update_sql);
                mysqli_stmt_bind_param($stmt, "iii", $new_qty, $user_id, $product_id);
            }
            else {
                $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
                $stmt = mysqli_prepare($conn, $insert_sql);
                mysqli_stmt_bind_param($stmt, "iii", $user_id, $product_id, $quantity);
            }
            mysqli_stmt_execute($stmt);
            $_SESSION['success_message'] = "Product added to cart successfully!";
            break;

        case 'update':
            $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
            if ($quantity > 0) {
                $update_sql = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
                $stmt = mysqli_prepare($conn, $update_sql);
                mysqli_stmt_bind_param($stmt, "iii", $quantity, $user_id, $product_id);
                mysqli_stmt_execute($stmt);
                $_SESSION['success_message'] = "Cart updated successfully.";
            }
            break;

        case 'remove':
            $delete_sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
            $stmt = mysqli_prepare($conn, $delete_sql);
            mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
            mysqli_stmt_execute($stmt);
            $_SESSION['error_message'] = "Product removed from cart.";
            break;
    }
}

// Default redirect: back to cart page
header('Location: ../views/cart.php');
exit();
