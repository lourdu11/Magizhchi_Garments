<?php

if (isset($_FILES['screenshot'])) {
    $tmp = $_FILES['screenshot']['tmp_name'];
    file_put_contents('../assets/receipts/test.jpg', file_get_contents($tmp));
}
?>
