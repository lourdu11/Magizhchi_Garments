<?php
require_once __DIR__ . '/api/config.php';

$sql = "CREATE TABLE IF NOT EXISTS upi_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_id INT NOT NULL,
    transaction_id VARCHAR(100) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    screenshot_path VARCHAR(255) NULL,
    status VARCHAR(50) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);";

if (mysqli_query($conn, $sql)) {
    echo "Table upi_transactions created successfully.\n";
}
else {
    echo "Error creating table: " . mysqli_error($conn) . "\n";
}
?>
