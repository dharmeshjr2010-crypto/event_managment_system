<?php
ob_start();
session_start();
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST['token'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($password !== $confirm_password) {
        echo "<script>alert('Passwords do not match.'); window.history.back();</script>";
        exit();
    }
    
    $token_hash = hash("sha256", $token);
    
    // Check if token is valid and not expired
    $sql = "SELECT id FROM users WHERE reset_token_hash = ? AND reset_token_expires_at > NOW()";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $user_id = $user['id'];
        
        // Hash new password
        $new_password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Update password and clear token
        $update_sql = "UPDATE users SET password = ?, reset_token_hash = NULL, reset_token_expires_at = NULL WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $new_password_hash, $user_id);
        
        if ($update_stmt->execute()) {
            echo "<script>alert('Password updated successfully! You can now login.'); window.location.href='login.php';</script>";
        } else {
            echo "<script>alert('Error updating password.'); window.history.back();</script>";
        }
        $update_stmt->close();
    } else {
        echo "<script>alert('Invalid or expired token.'); window.location.href='forgot_password.php';</script>";
    }
    
    $stmt->close();
    $conn->close();
} else {
    header("Location: login.php");
    exit();
}
?>
