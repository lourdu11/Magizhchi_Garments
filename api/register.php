<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isUserLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));

    // Validation
    if ($password !== $confirm_password) {
        header('Location: ../views/register.php?error=' . urlencode('Passwords do not match!'));
        exit();
    }
    else {
        // Check if email already exists
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            header('Location: ../views/register.php?error=' . urlencode('Email already registered!'));
            exit();
        }
        else {
            // Insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_sql = "INSERT INTO users (name, email, password, phone, address, role) VALUES (?, ?, ?, ?, ?, 'customer')";
            $stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $hashed_password, $phone, $address);

            if (mysqli_stmt_execute($stmt)) {
                header('Location: ../views/register.php?success=' . urlencode('Registration successful! Please login.'));
                exit();
            }
            else {
                header('Location: ../views/register.php?error=' . urlencode('Registration failed. Please try again.'));
                exit();
            }
        }
    }
}
else {
    header('Location: ../views/register.php');
    exit();
}
