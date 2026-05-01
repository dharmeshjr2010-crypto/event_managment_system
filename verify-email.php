<?php
/**
 * verify-email.php
 * Handles email verification token link clicks.
 * Ported from movie-booking-system logic.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'db.php';
require_once 'utils/Mailer.php';
require_once 'utils/EmailTemplates.php';

$token  = trim($_GET['token'] ?? '');
$status = 'error';
$msg    = '';

if (empty($token)) {
    $_SESSION['error'] = 'No verification token was provided.';
    header("Location: index.php");
    exit();
}

$stmt = $conn->prepare("SELECT id, name, email, is_verified, email_verify_expires, role FROM users WHERE email_verify_token = ? LIMIT 1");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    $_SESSION['error'] = 'The verification link is invalid or has already been used.';
    header("Location: login.php");
} elseif ($user['is_verified'] == 1) {
    $_SESSION['success'] = 'Your email is already verified. Please log in.';
    header("Location: login.php");
} elseif (new DateTime() > new DateTime($user['email_verify_expires'])) {
    $_SESSION['error'] = 'Your verification link has expired (24h). Please register again.';
    // Clean up the expired unverified user
    $conn->query("DELETE FROM users WHERE id = " . $user['id']);
    header("Location: register.php");
} else {
    // Mark verified, clear token
    $update = $conn->prepare("UPDATE users SET is_verified = 1, email_verify_token = NULL, email_verify_expires = NULL WHERE id = ?");
    $update->bind_param("i", $user['id']);
    
    if ($update->execute()) {
        // Send welcome email
        try {
            $subject  = 'Welcome to EventSys — You\'re in!';
            $htmlBody = EmailTemplates::getWelcomeTemplate($user['name']);
            Mailer::fromConfig()->send($user['email'], $user['name'], $subject, $htmlBody);
        } catch (Exception $e) {
            error_log("[verify-email] Welcome email failed: " . $e->getMessage());
        }

        $_SESSION['success'] = 'Account activated successfully! Please log in to continue.';
        header("Location: login.php");
    } else {
        $_SESSION['error'] = 'Something went wrong during activation. Please try again.';
        header("Location: login.php");
    }
}
$conn->close();
exit();