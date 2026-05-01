<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.php");
    exit();
}

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';

if (empty($username) || empty($email) || empty($password) || empty($confirm)) {
    $_SESSION['error'] = 'All fields are required!';
    header("Location: register.php");
    exit();
}

if ($password !== $confirm) {
    $_SESSION['error'] = 'Passwords do not match!';
    header("Location: register.php");
    exit();
}

// Check for existing verified account
$stmt = $conn->prepare("SELECT id, is_verified FROM users WHERE email = ?");
if (!$stmt) {
    $_SESSION['error'] = 'Database error. Please run the sync script: ' . $conn->error;
    header("Location: register.php");
    exit();
}
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$existing = $result->fetch_assoc();

if ($existing) {
    if ($existing['is_verified'] == 1) {
        $_SESSION['error'] = 'This email is already registered. Please log in.';
        header("Location: login.php");
        exit();
    }
    // Remove stale unverified registration to allow re-signup
    $conn->query("DELETE FROM users WHERE id = " . $existing['id']);
}

$stmt = $conn->prepare("INSERT INTO users (name, email, password, role, email_verify_token, email_verify_expires, is_verified) VALUES (?, ?, ?, 'user', ?, ?, 0)");

if (!$stmt) {
    $_SESSION['error'] = 'Registration failed: ' . $conn->error;
    header("Location: register.php");
    exit();
}

$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$email_verify_token = bin2hex(random_bytes(32));
$email_verify_expires = (new DateTime())->modify('+24 hours')->format('Y-m-d H:i:s');

$stmt->bind_param("sssss", $username, $email, $hashed_password, $email_verify_token, $email_verify_expires);

if ($stmt->execute()) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $verifyUrl = "{$scheme}://{$host}" . dirname($_SERVER['PHP_SELF']) . "/verify-email.php?token={$email_verify_token}";
    
    // Send email
    require_once 'utils/Mailer.php';
    require_once 'utils/EmailTemplates.php';

    try {
        $subject  = 'Verify It\'s You — Complete Your EventSys Registration';
        $htmlBody = EmailTemplates::getVerificationTemplate($username, $verifyUrl);
        Mailer::fromConfig()->send($email, $username, $subject, $htmlBody);
    } catch (Exception $e) {
        error_log("[register] Email failed: " . $e->getMessage());
        // Still letting user know registration occurred.
    }

    // This forces the user to check their real email inbox
    unset($_SESSION['activation_link']);
    $_SESSION['success'] = 'Registration successful! A verification email has been sent to <strong>' . htmlspecialchars($email) . '</strong>. Please check your inbox.';
    
    header("Location: login.php");
} else {
    $_SESSION['error'] = 'Registration failed: ' . $stmt->error;
    header("Location: register.php");
}

$conn->close();
