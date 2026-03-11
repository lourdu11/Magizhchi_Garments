<?php include '../includes/header.php';


$success = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);

    $sql = "INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $subject, $message);

    if (mysqli_stmt_execute($stmt)) {
        $success = "Thank you for your message! We'll get back to you soon.";
    }
}
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="text-center mb-5">
                <h2 class="section-title">Contact Us</h2>
            </div>
            
            <?php if ($success): ?>
            <div class="alert alert-success text-center"><?php echo $success; ?></div>
            <?php
endif; ?>
            
            <div class="card glass-card shadow-lg border-0 mb-5">
                <div class="card-header bg-info text-white text-center py-3 border-0 rounded-top" style="border-radius: 22px 22px 0 0 !important;">
                    <h4 class="mb-0 fw-bold"><i class="fas fa-paper-plane me-2"></i>Drop Us a Message</h4>
                </div>
                <div class="card-body p-4 p-md-5">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="name" class="form-label fw-semibold">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 bg-transparent"><i class="fas fa-user text-muted"></i></span>
                                    <input type="text" class="form-control border-start-0 ps-0" id="name" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label for="email" class="form-label fw-semibold">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 bg-transparent"><i class="fas fa-envelope text-muted"></i></span>
                                    <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="subject" class="form-label fw-semibold">Subject</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0 bg-transparent"><i class="fas fa-tag text-muted"></i></span>
                                <input type="text" class="form-control border-start-0 ps-0" id="subject" name="subject" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="message" class="form-label fw-semibold">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="5" required placeholder="How can we help you?"></textarea>
                        </div>
                        <button type="submit" class="btn btn-info text-white w-100 btn-lg mt-2 fw-bold rounded-pill">
                            Send Message <i class="fas fa-paper-plane ms-2"></i>
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="row mt-5">
                <div class="col-md-4 text-center mb-4">
                    <div class="card glass-card h-100 border-0 shadow-sm py-4">
                        <i class="fas fa-map-marker-alt fa-2x text-info mb-3"></i>
                        <h5 class="fw-bold">Address</h5>
                        <p class="text-muted mb-0">123 Fashion Street<br>Chennai, Tamil Nadu</p>
                    </div>
                </div>
                <div class="col-md-4 text-center mb-4">
                    <div class="card glass-card h-100 border-0 shadow-sm py-4">
                        <i class="fas fa-phone fa-2x text-info mb-3"></i>
                        <h5 class="fw-bold">Phone</h5>
                        <p class="text-muted mb-0">+91 9876543210</p>
                    </div>
                </div>
                <div class="col-md-4 text-center mb-4">
                    <div class="card glass-card h-100 border-0 shadow-sm py-4">
                        <i class="fas fa-envelope fa-2x text-info mb-3"></i>
                        <h5 class="fw-bold">Email</h5>
                        <p class="text-muted mb-0">info@magizhchigarments.com</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
