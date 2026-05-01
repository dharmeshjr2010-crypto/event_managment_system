<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$hide_navbar = true; 
$form_page = true; 
include 'includes/header.php'; 

$error   = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>

<div class="form-container">
    <h2>Forgot Password</h2>
    <p style="text-align: center; margin-bottom: 1.5rem; color: #666;">Enter your email address and we'll send you a link to reset your password.</p>
    
    <?php if ($error): ?>
        <div class="alert alert-error">
            <span class="alert-icon">⚠️</span>
            <div class="alert-content"><?php echo htmlspecialchars($error); ?></div>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <div class="alert-icon-wrapper">
                <span class="alert-icon">✓</span>
            </div>
            <div class="alert-content">
                <?php echo $success; // Allow HTML for <strong> tags from processors ?>
            </div>
        </div>
    <?php endif; ?>

    <form id="forgotPasswordForm" action="processors/send_password_reset.php" method="POST">
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control"
                   data-validation="required email"
                   placeholder="Enter your registered email">
            <div class="invalid-feedback" id="email_error"></div>
        </div>
        <button type="submit" class="btn btn-register" style="width: 100%; margin-top: 1rem;">Send Reset Link</button>
    </form>
    
    <p style="text-align: center; margin-top: 1rem; font-size: 0.9rem;">
        Remembered your password? <a href="login.php" style="color: var(--accent-color);">Login here</a>
    </p>
</div>

<style>
.alert { display: flex; align-items: center; gap: 1.25rem; padding: 1.25rem 1.5rem; border-radius: 12px; margin-bottom: 2rem; font-size: 0.95rem; line-height: 1.5; animation: slideDown 0.5s cubic-bezier(0.16, 1, 0.3, 1); box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1); }
@keyframes slideDown { from { opacity: 0; transform: translateY(-15px); } to { opacity: 1; transform: translateY(0); } }
.alert-icon-wrapper { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 50%; flex-shrink: 0; }
.alert-icon { font-size: 1.2rem; font-weight: 800; }
.alert-content { flex: 1; }
.alert-error { background: rgba(255, 71, 87, 0.08); color: #ff4757; border: 1px solid rgba(255, 71, 87, 0.25); }
.alert-success { background: rgba(46, 213, 115, 0.08); color: #2ed573; border: 1px solid rgba(46, 213, 115, 0.25); }
.alert-success .alert-icon-wrapper { background: rgba(46, 213, 115, 0.2); animation: pulseIcon 2s infinite; }
@keyframes pulseIcon { 0% { box-shadow: 0 0 0 0 rgba(46, 213, 115, 0.4); } 70% { box-shadow: 0 0 0 10px rgba(46, 213, 115, 0); } 100% { box-shadow: 0 0 0 0 rgba(46, 213, 115, 0); } }
</style>

<?php include 'includes/footer.php'; ?>


