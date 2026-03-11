<?php
// Make sure session + functions exist (already done in header, so this is safe)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/functions.php';

// Are we inside /admin/ folder or root?
$isRoot = (strpos($_SERVER['PHP_SELF'], '/views/') === false && strpos($_SERVER['PHP_SELF'], '/admin/') === false);
$isAdminPage = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);

$baseRoot = $isRoot ? '' : '../';
$baseViews = $isRoot ? 'views/' : ($isAdminPage ? '../views/' : '');
$baseAdmin = $isAdminPage ? '' : ($isRoot ? 'admin/' : '../admin/');
$baseApi = $isRoot ? 'api/' : '../api/';
$baseAssets = $isRoot ? 'assets/' : '../assets/';

// Cart count
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $cart_count = getCartCount($conn, $_SESSION['user_id']);
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-expand-lg" id="mainNavbar">
    <div class="container">
        <!-- Brand -->
        <a class="navbar-brand" href="<?php echo $baseRoot; ?>index.php">
            <i class="fas fa-tshirt me-2"></i>Magizhchi Garments
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- LEFT MENU -->
            <ul class="navbar-nav me-auto gap-1">
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseRoot; ?>index.php">
                        <i class="fas fa-home me-1"></i>Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'shop.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseViews; ?>shop.php">
                        <i class="fas fa-store me-1"></i>Shop
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'about.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseViews; ?>about.php">
                        <i class="fas fa-info-circle me-1"></i>About
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'contact.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseViews; ?>contact.php">
                        <i class="fas fa-envelope me-1"></i>Contact
                    </a>
                </li>

                <?php if (isUserLoggedIn()): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'cart.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseViews; ?>cart.php">
                        <i class="fas fa-shopping-cart me-1"></i>Cart
                        <?php if ($cart_count > 0): ?>
                        <span class="badge rounded-pill ms-1"
                              style="background: var(--bs-primary); color:#fff; font-size:0.7rem;">
                            <?php echo $cart_count; ?>
                        </span>
                        <?php
    endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'my_orders.php' ? 'active' : ''; ?>"
                       href="<?php echo $baseViews; ?>my_orders.php">
                        <i class="fas fa-box me-1"></i>My Orders
                    </a>
                </li>
                <?php
endif; ?>
            </ul>

            <!-- RIGHT MENU -->
            <div class="d-flex align-items-center gap-2 flex-wrap">

                <!-- ✅ Dark / Light Mode Toggle -->
                <button id="themeToggleBtn" onclick="mgToggleTheme()" title="Toggle theme" type="button">
                    <i id="themeIcon" class="fas fa-moon"></i>
                    <span id="themeLabel">Dark</span>
                </button>

                <?php if (!isUserLoggedIn()): ?>
                <!-- Not logged in -->
                <a class="nav-link <?php echo $currentPage == 'login.php' ? 'active' : ''; ?>"
                   href="<?php echo $baseViews; ?>login.php">
                    <i class="fas fa-sign-in-alt me-1"></i>Login
                </a>
                <a class="nav-link <?php echo $currentPage == 'register.php' ? 'active' : ''; ?>"
                   href="<?php echo $baseViews; ?>register.php">
                    <i class="fas fa-user-plus me-1"></i>Register
                </a>
                <a class="btn btn-sm px-3 py-1"
                   style="background:var(--bs-primary);color:#fff;border-radius:50px;"
                   href="<?php echo $baseAdmin; ?>admin_login.php">
                    <i class="fas fa-shield-alt me-1"></i>Admin
                </a>

                <?php
else: ?>
                <!-- Logged in -->
                <span class="text-muted small fw-semibold">
                    <i class="fas fa-user-circle me-1" style="color:var(--bs-primary)"></i>
                    <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </span>

                <?php if (isAdminLoggedIn()): ?>
                <!-- Admin Dropdown -->
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold" href="#"
                       role="button" data-bs-toggle="dropdown" id="adminDropdown">
                        <i class="fas fa-cog me-1"></i>Admin
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminDropdown">
                        <li>
                            <a class="dropdown-item" href="<?php echo $baseAdmin; ?>admin_dashboard.php">
                                <i class="fas fa-tachometer-alt me-2 text-primary"></i>Dashboard
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">Payment</h6></li>
                        <li>
                            <a class="dropdown-item" href="<?php echo $baseAdmin; ?>view_upi_payments.php">
                                <i class="fas fa-qrcode me-2 text-success"></i>UPI Verifications
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?php echo $baseAdmin; ?>manage_upi_qr.php">
                                <i class="fas fa-cogs me-2 text-info"></i>UPI Configuration
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">Management</h6></li>
                        <li>
                            <a class="dropdown-item" href="<?php echo $baseAdmin; ?>manage_orders.php">
                                <i class="fas fa-shopping-bag me-2 text-warning"></i>Manage Orders
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?php echo $baseAdmin; ?>manage_products.php">
                                <i class="fas fa-tshirt me-2 text-primary"></i>Manage Products
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?php echo $baseAdmin; ?>manage_users.php">
                                <i class="fas fa-users me-2 text-secondary"></i>Manage Users
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?php echo $baseAdmin; ?>change_admin_password.php">
                                <i class="fas fa-key me-2 text-danger"></i>Change Password
                            </a>
                        </li>
                    </ul>
                </div>
                <?php
    endif; ?>

                <a class="btn btn-sm px-3 py-1"
                   style="background:rgba(239,68,68,0.12);color:#ef4444;border:1px solid rgba(239,68,68,0.3);border-radius:50px;"
                   href="<?php echo $baseApi; ?>logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
                <?php
endif; ?>

            </div>
        </div>
    </div>
</nav>

<!-- =====================================================
     Global Theme Toggle Script
     ===================================================== -->
<script>
(function() {
    // Apply saved theme on load (without flash)
    var saved = localStorage.getItem('mgTheme') || 'light';
    document.documentElement.setAttribute('data-bs-theme', saved);
    updateToggleUI(saved);

    function updateToggleUI(theme) {
        var btn   = document.getElementById('themeToggleBtn');
        var icon  = document.getElementById('themeIcon');
        var label = document.getElementById('themeLabel');
        if (!btn) return;
        if (theme === 'dark') {
            icon.className  = 'fas fa-sun';
            label.textContent = 'Light';
            btn.title = 'Switch to Light Mode';
        } else {
            icon.className  = 'fas fa-moon';
            label.textContent = 'Dark';
            btn.title = 'Switch to Dark Mode';
        }
    }

    window.mgToggleTheme = function() {
        var html    = document.documentElement;
        var current = html.getAttribute('data-bs-theme') || 'light';
        var next    = current === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-bs-theme', next);
        localStorage.setItem('mgTheme', next);
        updateToggleUI(next);
    };
})();
</script>
