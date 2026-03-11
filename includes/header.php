<?php
// Prevent back-button caching after logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Start session + include config & common functions
require_once __DIR__ . '/../api/config.php';
require_once __DIR__ . '/functions.php';

// Are we inside /admin/ folder or root?
$isRoot = (strpos($_SERVER['PHP_SELF'], '/views/') === false && strpos($_SERVER['PHP_SELF'], '/admin/') === false);
$isAdminPage = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);

$baseRoot = $isRoot ? '' : '../';
$baseViews = $isRoot ? 'views/' : ($isAdminPage ? '../views/' : '');
$baseAdmin = $isAdminPage ? '' : ($isRoot ? 'admin/' : '../admin/');
$baseAssets = $isRoot ? 'assets/' : '../assets/';
$baseApi = $isRoot ? 'api/' : '../api/';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Magizhchi Garments – Premium Fashion</title>

    <!-- Google Fonts: Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3.2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Custom CSS -->
    <link href="<?php echo $baseAssets; ?>css/style.css?v=<?php echo time(); ?>" rel="stylesheet">

    <!-- Theme init (runs before paint to prevent flash) -->
    <script>
    (function() {
        var saved = localStorage.getItem('mgTheme') || 'light';
        document.documentElement.setAttribute('data-bs-theme', saved);
    })();
    </script>
</head>
<body>

    <!-- Inject CONFIG for JS use -->
    <script>
    const CONFIG = {
        baseApi:  '<?php echo $baseApi; ?>',
        baseRoot: '<?php echo $baseRoot; ?>'
    };
    </script>

    <?php
// Include navbar
include __DIR__ . '/navbar.php';
?>

    <main>
