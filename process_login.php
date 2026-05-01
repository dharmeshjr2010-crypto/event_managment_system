<?php
ob_start();
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$response = array('status' => 'error', 'message' => 'Invalid credentials.');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Use Prepared Statement — select role too
    $stmt = $conn->prepare("SELECT id, name, password, role, is_verified FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();

        if ($row['is_verified'] == 0) {
            $response['message'] = 'Please verify your email address to log in.';
            echo json_encode($response);
            $stmt->close();
            $conn->close();
            ob_end_flush();
            exit();
        }

        $passwordMatched = false;
        $needsUpgrade = false;

        if (password_verify($password, $row['password'])) {
            // Password is a valid bcrypt hash
            $passwordMatched = true;
        } elseif (md5($password) === $row['password']) {
            // Password is an MD5 hash
            $passwordMatched = true;
            $needsUpgrade = true;
        } elseif (password_verify(md5($password), $row['password'])) {
            // User accidentally logged in with the md5 hash previously, and it got bcrypted
            $passwordMatched = true;
            $needsUpgrade = true;
        }

        if ($passwordMatched && $needsUpgrade) {
            // Auto-upgrade password to standard bcrypt hash
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->bind_param("si", $newHash, $row['id']);
            $upd->execute();
            $upd->close();
        }

        if ($passwordMatched) {
            $_SESSION['user_id']   = $row['id'];
            $_SESSION['username']  = $row['name'];
            $_SESSION['role']      = $row['role'];

            $response['status']  = 'success';
            $response['message'] = 'Login successful! Redirecting...';

            // Redirect admin to dashboard, regular users to homepage
            $response['redirect'] = ($row['role'] === 'admin') ? 'admin_dashboard.php' : 'index.php';
        } else {
            $response['message'] = 'Incorrect password. Please try again.';
        }
    } else {
        $response['message'] = 'No account found with this email.';
    }

    $stmt->close();
    $conn->close();
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);
ob_end_flush();
?>
