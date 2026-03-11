<?php
// Include config - FIXED PATH
require_once __DIR__ . '/../api/config.php';

/**
 * Returns the correct image src for a product.
 * Handles both external URLs and local filenames.
 *
 * @param string $image      The value stored in DB (URL or filename)
 * @param string $baseAssets Base path to assets/ (e.g. 'assets/' or '../assets/')
 * @return string            Full src value safe to use in <img>
 */
function getProductImageSrc($image, $baseAssets = '../assets/')
{
    if (empty($image)) {
        return $baseAssets . 'images/placeholder.jpg';
    }
    // If it's an absolute URL, return as-is
    if (filter_var($image, FILTER_VALIDATE_URL)) {
        return htmlspecialchars($image, ENT_QUOTES, 'UTF-8');
    }
    // Otherwise it's a local filename
    return $baseAssets . 'images/' . htmlspecialchars($image, ENT_QUOTES, 'UTF-8');
}

// Get all categories
function getCategories($conn)
{
    $sql = "SELECT * FROM categories ORDER BY name";
    $result = mysqli_query($conn, $sql);
    return $result;
}

// Get all products
function getProducts($conn, $category_id = null)
{
    if (!$conn) {
        return false;
    }

    if ($category_id) {
        $sql = "SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.category_id = ?
                ORDER BY p.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $category_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            return $result;
        }
    }
    else {
        $sql = "SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                ORDER BY p.created_at DESC";
        $result = mysqli_query($conn, $sql);
        return $result;
    }
    return false;
}

// Get product by ID
function getProductById($conn, $id)
{
    if (!$conn) {
        return false;
    }

    $sql = "SELECT p.*, c.name as category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return mysqli_fetch_assoc($result);
    }
    return false;
}

// Check if user is logged in
function isUserLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Check if admin is logged in
function isAdminLoggedIn()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Redirect function
function redirect($url)
{
    header("Location: $url");
    exit();
}

// Get cart count for user
function getCartCount($conn, $user_id)
{
    if (!$conn) {
        return 0;
    }

    $sql = "SELECT SUM(quantity) as total FROM cart WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        return $row['total'] ? $row['total'] : 0;
    }
    return 0;
}

// Get user's order count
function getUserOrderCount($conn, $user_id)
{
    if (!$conn) {
        return 0;
    }

    $sql = "SELECT COUNT(*) as total FROM orders WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        return $row['total'];
    }
    return 0;
}

// Get order status badge color
function getOrderStatusBadge($status)
{
    switch ($status) {
        case 'Pending':
            return 'warning';
        case 'Confirmed':
            return 'info';
        case 'Processing':
            return 'primary';
        case 'Shipped':
            return 'info';
        case 'Delivered':
            return 'success';
        case 'Cancelled':
            return 'danger';
        default:
            return 'secondary';
    }
}

// Format date for display
function formatDate($date, $format = 'M j, Y g:i A')
{
    return date($format, strtotime($date));
}

// Send order status email (FIXED VERSION)
function sendOrderStatusEmail($email, $order_id, $status)
{
    // Email configuration
    $to = $email;
    $subject = "Order #" . str_pad($order_id, 6, '0', STR_PAD_LEFT) . " Status Update - Magizhchi Garments";

    // Email content
    $message = "
    <html>
    <head>
        <title>Order Status Update</title>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; }
            .header { background: #2c3e50; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .status-box { 
                background: #f8f9fa; 
                padding: 15px; 
                border-left: 4px solid #3498db;
                margin: 20px 0;
            }
            .footer { 
                background: #f8f9fa; 
                padding: 15px; 
                text-align: center; 
                font-size: 12px; 
                color: #666;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Magizhchi Garments</h2>
                <p>Order Status Update</p>
            </div>
            
            <div class='content'>
                <h3>Dear Customer,</h3>
                <p>Your order status has been updated:</p>
                
                <div class='status-box'>
                    <h4>Order Details:</h4>
                    <p><strong>Order ID:</strong> #" . str_pad($order_id, 6, '0', STR_PAD_LEFT) . "</p>
                    <p><strong>New Status:</strong> <span style='color: #27ae60; font-weight: bold;'>$status</span></p>
                    <p><strong>Update Time:</strong> " . date('F j, Y g:i A') . "</p>
                </div>
                
                <p>You can track your order by visiting your account dashboard:</p>
                <p><a href='http://localhost/magizhchi_garments/track_order.php?order_id=$order_id' 
                      style='background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>
                    Track Your Order
                </a></p>
                
                <p>Thank you for shopping with us!</p>
                <p>Best regards,<br>Magizhchi Garments Team</p>
            </div>
            
            <div class='footer'>
                <p>This is an automated email. Please do not reply to this message.</p>
                <p>© " . date('Y') . " Magizhchi Garments. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    // Email headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Magizhchi Garments <noreply@magizhchigarments.com>" . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    // Send email
    if (mail($to, $subject, $message, $headers)) {
        return true;
    }
    else {
        // Log error if email fails
        error_log("Failed to send email to: $email for order #$order_id");
        return false;
    }
}

// QR Code generation function
function generateQRCode($text, $size = 150)
{
    // Generate QR code URL using Google Charts API
    $encoded_text = urlencode($text);
    return "https://chart.googleapis.com/chart?chs={$size}x{$size}&cht=qr&chl={$encoded_text}&choe=UTF-8";
}

// Get payment QR code URL
function getPaymentQRCode($amount, $upi_id)
{
    $upi_url = "upi://pay?pa={$upi_id}&pn=Magizhchi%20Garments&am={$amount}&cu=INR&tn=Payment%20for%20Magizhchi%20Garments";
    return generateQRCode($upi_url, 200);
}

// Generate invoice number
function generateInvoiceNumber($order_id)
{
    $prefix = "MAG";
    $year = date('Y');
    $month = date('m');
    $order_num = str_pad($order_id, 6, '0', STR_PAD_LEFT);
    return "{$prefix}{$year}{$month}{$order_num}";
}

// Calculate order statistics
function getOrderStatistics($conn, $user_id = null)
{
    $stats = [
        'total_orders' => 0,
        'total_revenue' => 0,
        'pending_orders' => 0,
        'delivered_orders' => 0
    ];

    $where_clause = $user_id ? "WHERE user_id = $user_id" : "";

    // Get total orders and revenue
    $sql = "SELECT COUNT(*) as total_orders, SUM(total_amount) as total_revenue FROM orders $where_clause";
    $result = mysqli_query($conn, $sql);
    if ($row = mysqli_fetch_assoc($result)) {
        $stats['total_orders'] = $row['total_orders'] ?: 0;
        $stats['total_revenue'] = $row['total_revenue'] ?: 0;
    }

    // Get pending orders
    $sql = "SELECT COUNT(*) as pending FROM orders WHERE status = 'Pending' " . ($user_id ? "AND user_id = $user_id" : "");
    $result = mysqli_query($conn, $sql);
    if ($row = mysqli_fetch_assoc($result)) {
        $stats['pending_orders'] = $row['pending'] ?: 0;
    }

    // Get delivered orders
    $sql = "SELECT COUNT(*) as delivered FROM orders WHERE status = 'Delivered' " . ($user_id ? "AND user_id = $user_id" : "");
    $result = mysqli_query($conn, $sql);
    if ($row = mysqli_fetch_assoc($result)) {
        $stats['delivered_orders'] = $row['delivered'] ?: 0;
    }

    return $stats;
}

// Get popular products
function getPopularProducts($conn, $limit = 5)
{
    $sql = "SELECT p.id, p.name, p.price, p.image, 
                   SUM(oi.quantity) as total_sold
            FROM products p
            LEFT JOIN order_items oi ON p.id = oi.product_id
            GROUP BY p.id, p.name, p.price, p.image
            ORDER BY total_sold DESC
            LIMIT $limit";

    return mysqli_query($conn, $sql);
}

// Get recent orders
function getRecentOrders($conn, $limit = 5)
{
    $sql = "SELECT o.*, u.name as customer_name, 
                   COUNT(oi.id) as item_count
            FROM orders o
            JOIN users u ON o.user_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            GROUP BY o.id, o.user_id, o.total_amount, o.payment_method, o.status, 
                     o.transaction_id, o.tracking_number, o.created_at, o.updated_at, u.name
            ORDER BY o.created_at DESC
            LIMIT $limit";

    return mysqli_query($conn, $sql);
}
