<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isUserLoggedIn()) {
    header('Location: ../views/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transaction_id = mysqli_real_escape_string($conn, $_POST['transaction_id']);
    $paid_amount = floatval($_POST['paid_amount']);
    $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

    // Handle File Upload
    $screenshot_path = null;
    if (isset($_FILES['screenshot']) && $_FILES['screenshot']['error'] === 0) {
        $upload_dir = '../assets/uploads/transactions/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_ext = strtolower(pathinfo($_FILES['screenshot']['name'], PATHINFO_EXTENSION));
        $file_name = 'tx_' . time() . '_' . uniqid() . '.' . $file_ext;
        $target_file = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['screenshot']['tmp_name'], $target_file)) {
            $screenshot_path = 'assets/uploads/transactions/' . $file_name;
        }
    }

    if (!$order_id && isset($_SESSION['pending_order'])) {
        // Create new order
        $pending = $_SESSION['pending_order'];
        $total_amount = $pending['total_amount'];
        $address = mysqli_real_escape_string($conn, $pending['address']);

        $order_sql = "INSERT INTO orders (user_id, total_amount, payment_method, status, transaction_id) 
                      VALUES (?, ?, 'UPI', 'Pending', ?)";
        $stmt = mysqli_prepare($conn, $order_sql);
        mysqli_stmt_bind_param($stmt, "ids", $user_id, $total_amount, $transaction_id);
        mysqli_stmt_execute($stmt);
        $order_id = mysqli_insert_id($conn);

        // Create order items
        foreach ($pending['cart_items'] as $item) {
            $order_item_sql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $order_item_sql);
            mysqli_stmt_bind_param($stmt, "iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
            mysqli_stmt_execute($stmt);

            // Update product stock
            $update_stock_sql = "UPDATE products SET stock = stock - ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_stock_sql);
            mysqli_stmt_bind_param($stmt, "ii", $item['quantity'], $item['product_id']);
            mysqli_stmt_execute($stmt);
        }

        // Clear cart
        $clear_cart_sql = "DELETE FROM cart WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $clear_cart_sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);

        unset($_SESSION['pending_order']);
    }
    else if ($order_id) {
        // Update existing order with transaction ID
        $update_order_sql = "UPDATE orders SET transaction_id = ? WHERE id = ? AND user_id = ?";
        $stmt = mysqli_prepare($conn, $update_order_sql);
        mysqli_stmt_bind_param($stmt, "sii", $transaction_id, $order_id, $user_id);
        mysqli_stmt_execute($stmt);
    }

    if ($order_id) {
        // Insert into upi_transactions table
        $upi_sql = "INSERT INTO upi_transactions (user_id, order_id, transaction_id, amount, screenshot_path, status) 
                    VALUES (?, ?, ?, ?, ?, 'Pending')";
        $stmt = mysqli_prepare($conn, $upi_sql);
        mysqli_stmt_bind_param($stmt, "iisds", $user_id, $order_id, $transaction_id, $paid_amount, $screenshot_path);
        mysqli_stmt_execute($stmt);

        header('Location: ../views/order_success.php?order_id=' . $order_id);
        exit();
    }
    else {
        header('Location: ../views/cart.php?error=Failed to process order');
        exit();
    }
}
