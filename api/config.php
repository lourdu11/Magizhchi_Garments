<?php
// Production Error Handling - Hide raw warnings/errors from users
error_reporting(0);
ini_set('display_errors', 0);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'magizhchi_db');

// Payment Configuration
define('UPI_ID', 'magizhchigarments@upi');
define('UPI_QR_CODE', 'assets/images/upi_qr_code.png');

// Website Configuration
define('SITE_NAME', 'Magizhchi Garments');
define('SITE_URL', 'http://localhost/magizhchi_garments/');

// UPI Configuration - ADD THESE CONSTANTS
define('UPI_NAME', 'Magizhchi Garments');
define('UPI_BUSINESS_NAME', 'Magizhchi Fashion Private Limited');
define('UPI_MERCHANT_CODE', 'MAGIZH123');
define('UPI_CURRENCY', 'INR');

// Start session at the beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create database connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    // Log error internally if needed, but show generic message to user
    error_log("Database connection failed: " . mysqli_connect_error());
    die("A system error occurred. Please try again later.");
}

// Set charset
mysqli_set_charset($conn, 'utf8');

// Function to get absolute path
function getBaseUrl()
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    return $protocol . '://' . $host . '/magizhchi_garments/';
}
