<?php
require_once '../api/config.php';
require_once '../includes/functions.php';
// Check if user is logged in
if (!isUserLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$pending_order = null;

// The user arrived here with an active pending_order session object or they have an explicit ?order_id=X in the URL (when returning)
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : null;

// Fetch the UPI ID from DB
// Fetch the UPI ID from DB safely
$upi_id = '';
$fetch_upi = mysqli_query($conn, "SELECT upi_id FROM payment_settings LIMIT 1");
if ($fetch_upi && mysqli_num_rows($fetch_upi) > 0) {
    if ($row = mysqli_fetch_assoc($fetch_upi)) {
        $upi_id = $row['upi_id'];
    }
}
if (empty($upi_id)) {
    $upi_id = ''; // Fallback
}

$total_amount = 0.00;

// Rehydrate the context
if ($order_id) {
    // Already placed the order, just need to pay
    $q = mysqli_prepare($conn, "SELECT total_amount FROM orders WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($q, "ii", $order_id, $user_id);
    mysqli_stmt_execute($q);
    $res = mysqli_stmt_get_result($q);
    if ($ord = mysqli_fetch_assoc($res)) {
        $total_amount = $ord['total_amount'];
        $pending_order = [
            'total_amount' => $total_amount
        ];
    }
    else {
        echo "<div class='container py-5'><div class='alert alert-danger'>Order not found.</div></div>";
        include '../includes/footer.php';
        exit();
    }
}
else if (isset($_SESSION['pending_order'])) {
    // Coming directly from checkout (pre-order creation)
    $pending_order = $_SESSION['pending_order'];
    $total_amount = $pending_order['total_amount'];
}
else {
    // Cannot proceed without context
    header('Location: cart.php');
    exit();
}

// Generate QR Code String
$store_name = 'Magizhchi_Garments';
$qr_string = "upi://pay?pa=" . urlencode($upi_id) . "&pn=" . urlencode($store_name) . "&cu=INR";
// $qr_string_verified is used if they just want to send 1 rupee for verification
$qr_string_verification = "upi://pay?pa=" . urlencode($upi_id) . "&pn=" . urlencode($store_name) . "&cu=INR&am=1.00";

// For the view=1 parameter, let users just look at their receipt (this is handled smoothly below)
$view_only = isset($_GET['view']) && $_GET['view'] == 1;

// Include header now that all redirects and session contexts are verified
include '../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h2 class="mb-4 text-center border-bottom pb-2"><i class="fas fa-qrcode text-primary me-2"></i> UPI Payment
            </h2>

            <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
            <?php
endif; ?>

            <div class="row g-4">
                <!-- QR Code Display -->
                <div class="col-md-6">
                    <div class="card shadow h-100 border-0">
                        <div class="card-body text-center d-flex flex-column justify-content-center py-5">

                            <!-- Payment Amount Warning -->
                            <div class="alert alert-info py-2 mx-3">
                                <h4 class="mb-0 text-dark fw-bold">Total: ₹
                                    <?php echo number_format($total_amount, 2); ?>
                                </h4>
                            </div>

                            <p class="text-muted mb-2 mb-3">Scan with any UPI App (GPay, PhonePe, Paytm)</p>

                            <!-- Main QR Code (Full Amount) -->
                            <div class="bg-light p-3 rounded d-inline-block border mb-3 mx-auto">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=<?php echo urlencode($qr_string); ?>"
                                    alt="Scan to Pay Full Amount" class="img-fluid">
                            </div>

                            <h5 class="fw-bold mb-1 border rounded py-2 mx-4 bg-light text-primary">
                                <?php echo htmlspecialchars($upi_id); ?>
                            </h5>
                            <small class="text-muted d-block mt-2">Scan QR and pay ₹1 for verification, or pay the full
                                amount.</small>

                        </div>
                    </div>
                </div>

                <!-- Proof Submission Form -->
                <div class="col-md-6">
                    <div class="card shadow h-100 border-0">
                        <div class="card-header bg-dark text-white py-3">
                            <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Submit Transaction Proof</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($view_only): ?>
                            <div class="alert alert-info">
                                <h5 class="alert-heading">Transaction Submitted</h5>
                                <p class="mb-0">Your payment proof for this order is currently being reviewed by the
                                    admin.</p>
                            </div>
                            <a class="btn btn-outline-primary w-100" href="my_orders.php">Back to Orders</a>
                            <?php
else: ?>
                            <form action="../api/submit_upi_transaction.php" method="POST"
                                enctype="multipart/form-data">
                                <?php if ($order_id): ?>
                                <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                                <?php
    endif; ?>

                                <div class="mb-3">
                                    <label for="transaction_id" class="form-label fw-bold">Transaction / Ref ID <span
                                            class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="transaction_id" name="transaction_id"
                                        placeholder="e.g. 312345678901" required>
                                    <div class="form-text">You can find this 12-digit number in your UPI app receipt.
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="paid_amount" class="form-label fw-bold">Amount Paid (₹) <span
                                            class="text-danger">*</span></label>
                                    <select class="form-select" id="paid_amount" name="paid_amount" required>
                                        <option value="<?php echo $total_amount; ?>">Full Amount (₹
                                            <?php echo $total_amount; ?>)
                                        </option>
                                        <option value="1.00">Verification Amount (₹1.00)</option>
                                    </select>
                                </div>

                                <div class="mb-4">
                                    <label for="screenshot" class="form-label fw-bold">Upload Screenshot <span
                                            class="text-danger">*</span></label>
                                    <input class="form-control" type="file" id="screenshot" name="screenshot"
                                        accept="image/png, image/jpeg, image/jpg" required>
                                    <div class="form-text">A screenshot is required for admin verification.</div>
                                </div>

                                <div class="d-grid mt-auto">
                                    <button type="submit" class="btn btn-primary btn-lg"><i
                                            class="fas fa-paper-plane me-2"></i>Submit for Verification</button>
                                </div>
                            </form>
                            <?php
endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
