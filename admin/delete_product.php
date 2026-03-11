<?php
// Admin authentication
require_once '../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: manage_products.php');
    exit();
}

$product_id = intval($_GET['id']);

// Get product data to delete image
$product_sql = "SELECT image FROM products WHERE id = ?";
$stmt = mysqli_prepare($conn, $product_sql);
mysqli_stmt_bind_param($stmt, "i", $product_id);
mysqli_stmt_execute($stmt);
$product = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($product) {
    // Delete product from database
    $delete_sql = "DELETE FROM products WHERE id = ?";
    $stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    
    if (mysqli_stmt_execute($stmt)) {
        // Delete image file if exists
        if ($product['image'] && file_exists('../assets/images/' . $product['image'])) {
            unlink('../assets/images/' . $product['image']);
        }
        $_SESSION['success'] = "Product deleted successfully!";
    } else {
        $_SESSION['error'] = "Failed to delete product.";
    }
} else {
    $_SESSION['error'] = "Product not found.";
}

header('Location: manage_products.php');
exit();
?>
