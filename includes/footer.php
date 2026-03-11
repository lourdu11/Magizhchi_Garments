<?php
$isRoot = (strpos($_SERVER['PHP_SELF'], '/views/') === false && strpos($_SERVER['PHP_SELF'], '/admin/') === false);
$isAdminPage = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);
$baseAssets = $isRoot ? 'assets/' : '../assets/';
$baseViews = $isRoot ? 'views/' : ($isAdminPage ? '../views/' : '');
?>

    </main>

    <!-- Footer -->
    <footer class="mt-auto py-4">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <h6 class="fw-bold mb-2">
                        <i class="fas fa-tshirt me-2" style="color:var(--bs-primary)"></i>Magizhchi Garments
                    </h6>
                    <p class="small mb-0" style="color:var(--text-muted)">
                        Your one-stop destination for fashionable and comfortable clothing.
                    </p>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold mb-2">Quick Links</h6>
                    <ul class="list-unstyled small mb-0">
                        <li><a href="<?php echo $baseViews; ?>shop.php" style="color:var(--text-muted);text-decoration:none;">Shop</a></li>
                        <li><a href="<?php echo $baseViews; ?>about.php" style="color:var(--text-muted);text-decoration:none;">About Us</a></li>
                        <li><a href="<?php echo $baseViews; ?>contact.php" style="color:var(--text-muted);text-decoration:none;">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4 text-md-end">
                    <h6 class="fw-bold mb-2">Follow Us</h6>
                    <div class="d-flex gap-3 justify-content-md-end">
                        <a href="#" style="color:var(--bs-primary);font-size:1.3rem;"><i class="fab fa-instagram"></i></a>
                        <a href="#" style="color:var(--bs-primary);font-size:1.3rem;"><i class="fab fa-facebook"></i></a>
                        <a href="#" style="color:var(--bs-primary);font-size:1.3rem;"><i class="fab fa-whatsapp"></i></a>
                    </div>
                    <p class="small mt-2 mb-0" style="color:var(--text-muted)">@magizhchi_garments_official</p>
                </div>
            </div>
            <hr style="border-color:var(--bs-border-color)">
            <div class="text-center small" style="color:var(--text-muted)">
                &copy; <?php echo date('Y'); ?> Magizhchi Garments. All rights reserved.
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5.3.2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="<?php echo $baseAssets; ?>js/main.js"></script>
</body>
</html>
