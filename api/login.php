<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Make sure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isUserLoggedIn()) {
    if (isAdminLoggedIn()) {
        header('Location: ../admin/admin_dashboard.php');
    }
    else {
        header('Location: ../index.php');
    }
    exit();
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate empty fields
    if (empty(trim($_POST['email'])) || empty(trim($_POST['password']))) {
        header('Location: ../views/login.php?error=' . urlencode('Please fill in all fields.'));
        exit();
    }

    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = trim($_POST['password']);

    // Check user in database
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    // Verify password (supports both traditional hashed passwords and legacy plain text)
    if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
        // Regenerate session ID for security
        session_regenerate_id(true);

        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user_role'] = $user['role']; // Added exact mapping per prompt request

        // Redirect based on role
        if ($user['role'] === 'admin') {
            header('Location: ../admin/admin_dashboard.php');
        }
        else {
            header('Location: ../index.php');
        }
        exit();
    }
    else {
        // Generic error message for both wrong email and wrong password
        header('Location: ../views/login.php?error=' . urlencode('Invalid email or password.'));
        exit();
    }
}
else {
    header('Location: ../views/login.php');
    exit();
}
