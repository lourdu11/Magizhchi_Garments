<?php
require_once __DIR__ . '/api/config.php';

// 1. Create payment_settings table
$sql1 = "CREATE TABLE IF NOT EXISTS `payment_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `upi_id` varchar(100) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

if (mysqli_query($conn, $sql1)) {
    echo "Table 'payment_settings' created successfully.\n";
}
else {
    echo "Error creating table 'payment_settings': " . mysqli_error($conn) . "\n";
}

// Pre-fill a default UPI ID if empty
$check_sql = "SELECT COUNT(*) as count FROM `payment_settings`";
$result = mysqli_query($conn, $check_sql);
$row = mysqli_fetch_assoc($result);
if ($row['count'] == 0) {
    mysqli_query($conn, "INSERT INTO `payment_settings` (`upi_id`) VALUES ('merchant@upi')");
    echo "Inserted default UPI ID.\n";
}

// 2. Create upi_transactions table
$sql2 = "CREATE TABLE IF NOT EXISTS `upi_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `transaction_id` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `screenshot_path` varchar(255) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaction_id` (`transaction_id`),
  KEY `user_id` (`user_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `upi_trans_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `upi_trans_order_fk` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

if (mysqli_query($conn, $sql2)) {
    echo "Table 'upi_transactions' created successfully.\n";
}
else {
    echo "Error creating table 'upi_transactions': " . mysqli_error($conn) . "\n";
}

echo "Database migrations completed.";
?>
