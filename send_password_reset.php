<?php
ob_start();
session_start();
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Generate Token
        $token = bin2hex(random_bytes(16));
        $token_hash = hash("sha256", $token);
        $expiry = date("Y-m-d H:i:s", time() + 60 * 30); // 30 minutes expiry

        // Update User with Token
        $update_stmt = $conn->prepare("UPDATE users SET reset_token_hash = ?, reset_token_expires_at = ? WHERE email = ?");
        $update_stmt->bind_param("sss", $token_hash, $expiry, $email);
        
        if ($update_stmt->execute()) {
            // Send Email (Simulated for Localhost)
            $resetLink = "http://localhost/Event_Manager/reset_password.php?token=" . $token;
            
            // In a real production environment, you would use mail() or PHPMailer here.
            // mail($email, "Password Reset", "Click here to reset: " . $resetLink);
            
            // For Localhost/Development: Show the link directly
            // We'll use a session message to display it on a success page or just echo it for now
            // To make it look professional, we'll suggest checking email but also provide a "Debug Link"
            
            echo "<!DOCTYPE html>
            <html lang='en'>
            <head>
                <meta charset='UTF-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                <title>Password Reset Sent</title>
                <!-- Include main CSS for fonts/vars if available -->
                <link rel='stylesheet' href='css/style.css'>
                <style>
                    body {
                        margin: 0;
                        padding: 0;
                        min-height: 100vh;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        /* Fallback gradient if vars not loaded */
                        background: linear-gradient(135deg, #10002b 0%, #240046 50%, #3c096c 100%);
                        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    }
                    
                    .message-container {
                        background: rgba(255, 255, 255, 0.95);
                        padding: 3rem;
                        border-radius: 20px;
                        box-shadow: 0 15px 35px rgba(0,0,0,0.2);
                        text-align: center;
                        max-width: 500px;
                        width: 90%;
                        animation: slideUp 0.5s ease-out;
                    }

                    @keyframes slideUp {
                        from { opacity: 0; transform: translateY(20px); }
                        to { opacity: 1; transform: translateY(0); }
                    }

                    .icon-box {
                        width: 80px;
                        height: 80px;
                        background: #e0aaff;
                        color: #5a189a;
                        font-size: 40px;
                        line-height: 80px;
                        border-radius: 50%;
                        margin: 0 auto 20px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    }

                    h2 {
                        color: #3c096c;
                        margin-bottom: 15px;
                        font-size: 1.8rem;
                    }

                    p {
                        color: #555;
                        line-height: 1.6;
                        margin-bottom: 15px;
                    }

                    strong {
                        color: #240046;
                    }

                    /* Debug Box Styling */
                    .debug-box {
                        background: #f8f9fa;
                        border-left: 4px solid #ffc107;
                        padding: 15px;
                        margin: 20px 0;
                        text-align: left;
                        border-radius: 4px;
                        font-size: 0.9rem;
                        word-break: break-all;
                    }

                    .debug-title {
                        display: block;
                        font-weight: bold;
                        color: #d63384;
                        margin-bottom: 5px;
                        text-transform: uppercase;
                        font-size: 0.75rem;
                        letter-spacing: 1px;
                    }
                    
                    .debug-box a {
                        color: #0d6efd;
                        text-decoration: none;
                    }
                    .debug-box a:hover {
                        text-decoration: underline;
                    }

                    .btn-back {
                        display: inline-block;
                        padding: 12px 30px;
                        background: linear-gradient(45deg, #7b2cbf, #9d4edd);
                        color: white;
                        text-decoration: none;
                        border-radius: 50px;
                        font-weight: 600;
                        margin-top: 10px;
                        transition: transform 0.2s, box-shadow 0.2s;
                        box-shadow: 0 4px 15px rgba(123, 44, 191, 0.3);
                    }


                    .btn-reset {
                        display: inline-block;
                        padding: 15px 40px;
                        background: linear-gradient(135deg, #7b2cbf, #9d4edd);
                        color: white;
                        text-decoration: none;
                        border-radius: 50px;
                        font-weight: bold;
                        font-size: 1.2rem;
                        margin: 25px 0;
                        transition: all 0.3s cubic-bezier(0.68, -0.55, 0.27, 1.55);
                        box-shadow: 0 10px 20px rgba(123, 44, 191, 0.3);
                        border: 2px solid transparent;
                    }
                    
                    .btn-reset:hover {
                        transform: translateY(-5px);
                        box-shadow: 0 15px 30px rgba(123, 44, 191, 0.5);
                        background: linear-gradient(135deg, #9d4edd, #7b2cbf);
                    }

                    .small-note {
                        font-size: 0.85rem;
                        color: #888;
                        margin-top: 20px;
                    }
                </style>
            </head>
            <body>
                <div class='message-container'>
                    <div class='icon-box'>✉️</div>
                    <h2>Password Reset Request</h2>
                    <p>We received a request to reset your password for the account associated with <strong>" . htmlspecialchars($email) . "</strong>.</p>
                    <p>Click the button below to set a new password:</p>
                    
                    <!-- Simulating the Email Action Button -->
                    <a href='" . $resetLink . "' class='btn-reset'>Reset My Password</a>
                    
                    <p class='small-note'>If you didn't request this, you can safely ignore this email.</p>
                    
                    <hr style='margin: 30px 0; border: 0; border-top: 1px solid #eee;'>
                    
                    <a href='login.php' style='color: #7b2cbf; text-decoration: none; font-weight: 600;'>Back to Login</a>
                </div>
            </body>
            </html>";
            
        } else {
             echo "Error updating database: " . $conn->error;
        }
        $update_stmt->close();
    } else {
        // Security: Don't reveal if email exists or not, but for this project prompt we can be clear
        // Or act like we sent it.
        // Let's be user friendly
        echo "<script>alert('No account found with that email address.'); window.location.href='forgot_password.php';</script>";
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: forgot_password.php");
    exit();
}
?>
