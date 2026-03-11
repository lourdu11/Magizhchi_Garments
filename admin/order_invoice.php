<?php
// Admin authentication
require_once __DIR__ . '/../api/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: manage_orders.php');
    exit();
}

$order_id = intval($_GET['id']);

// Get order details
$order_sql = "SELECT o.*, u.name as customer_name, u.email, u.phone, u.address 
              FROM orders o 
              JOIN users u ON o.user_id = u.id 
              WHERE o.id = ?";
$stmt = mysqli_prepare($conn, $order_sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$order) {
    header('Location: manage_orders.php');
    exit();
}

// Get order items
$items_sql = "SELECT oi.*, p.name as product_name 
              FROM order_items oi 
              JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = ?";
$stmt = mysqli_prepare($conn, $items_sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$order_items = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo $order_id; ?> - Magizhchi Garments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 12px; }
            .container { max-width: 100% !important; }
        }
        .invoice-header { border-bottom: 2px solid #000; margin-bottom: 30px; }
        .company-info { background: #f8f9fa; padding: 20px; border-radius: 5px; }
        .invoice-table th { background: #f8f9fa; }
        .total-section { background: #f8f9fa; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container mt-4 mb-4">
        <div class="row mb-3 no-print">
            <div class="col-12">
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print me-2"></i>Print Invoice
                </button>
                <a href="manage_orders.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Orders
                </a>
            </div>
        </div>

        <!-- Invoice -->
        <div class="card">
            <div class="card-body">
                <!-- Header -->
                <div class="row invoice-header mb-4">
                    <div class="col-md-6">
                        <h1 class="text-primary">INVOICE</h1>
                        <p class="mb-0"><strong>Invoice #:</strong> <?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></p>
                        <p class="mb-0"><strong>Date:</strong> <?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                        <p class="mb-0"><strong>Status:</strong> <span class="badge bg-<?php echo getOrderStatusBadge($order['status']); ?>"><?php echo $order['status']; ?></span></p>
                    </div>
                    <div class="col-md-6 text-end">
                        <h2 class="text-primary">Magizhchi Garments</h2>
                        <p class="mb-0">123 Fashion Street</p>
                        <p class="mb-0">Chennai, Tamil Nadu</p>
                        <p class="mb-0">Phone: +91 9876543210</p>
                        <p class="mb-0">Email: info@magizhchigarments.com</p>
                        <p class="mb-0">GSTIN: 07AABCU9603R1ZM</p>
                    </div>
                </div>

                <!-- Customer & Company Info -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="company-info">
                            <h5>Bill To:</h5>
                            <p class="mb-1"><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></p>
                            <p class="mb-1"><?php echo htmlspecialchars($order['email']); ?></p>
                            <p class="mb-1"><?php echo htmlspecialchars($order['phone']); ?></p>
                            <p class="mb-0"><?php echo htmlspecialchars($order['address']); ?></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="company-info">
                            <h5>Order Information:</h5>
                            <p class="mb-1"><strong>Order ID:</strong> #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></p>
                            <p class="mb-1"><strong>Order Date:</strong> <?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></p>
                            <p class="mb-1"><strong>Payment Method:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                            <?php if ($order['transaction_id']): ?>
                            <p class="mb-1"><strong>Transaction ID:</strong> <?php echo htmlspecialchars($order['transaction_id']); ?></p>
                            <?php endif; ?>
                            <?php if ($order['tracking_number']): ?>
                            <p class="mb-0"><strong>Tracking Number:</strong> <?php echo htmlspecialchars($order['tracking_number']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="table-responsive mb-4">
                    <table class="table table-bordered invoice-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product Name</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            $subtotal = 0;
                            while($item = mysqli_fetch_assoc($order_items)): 
                                $item_total = $item['price'] * $item['quantity'];
                                $subtotal += $item_total;
                            ?>
                            <tr>
                                <td><?php echo $counter++; ?></td>
                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                <td class="text-end">₹<?php echo number_format($item['price'], 2); ?></td>
                                <td class="text-end">₹<?php echo number_format($item_total, 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Totals -->
                <div class="row">
                    <div class="col-md-6 offset-md-6">
                        <div class="total-section">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span>₹<?php echo number_format($subtotal, 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Shipping:</span>
                                <span>₹0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tax (0%):</span>
                                <span>₹0.00</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-0">
                                <strong>Total Amount:</strong>
                                <strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Terms & Conditions -->
                <div class="row mt-5">
                    <div class="col-12">
                        <div class="border-top pt-3">
                            <h6>Terms & Conditions:</h6>
                            <ul class="mb-0" style="font-size: 0.9rem;">
                                <li>Goods once sold will not be taken back.</li>
                                <li>All disputes are subject to Chennai jurisdiction only.</li>
                                <li>This is a computer generated invoice and does not require signature.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="row mt-5">
                    <div class="col-md-4 text-center">
                        <p class="mb-1">___________________</p>
                        <p class="mb-0">Customer Signature</p>
                    </div>
                    <div class="col-md-4 text-center">
                        <p class="mb-1">___________________</p>
                        <p class="mb-0">Authorized Signature</p>
                    </div>
                    <div class="col-md-4 text-center">
                        <p class="mb-1">For Magizhchi Garments</p>
                        <p class="mb-0">Thank you for your business!</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto print option
        window.onload = function() {
            <?php if (isset($_GET['print']) && $_GET['print'] == '1'): ?>
            window.print();
            <?php endif; ?>
        };
    </script>
</body>
</html>
