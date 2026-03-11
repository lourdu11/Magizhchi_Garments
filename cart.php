<?php
// Legacy cart.php wrapper for compatibility with older cart action URLs
if (isset($_GET['action'])) {
    $queryString = $_SERVER['QUERY_STRING'];
    header("Location: api/cart_actions.php?" . $queryString);
    exit();
}
// Default redirect to cart page
header("Location: views/cart.php");
exit();
?>
