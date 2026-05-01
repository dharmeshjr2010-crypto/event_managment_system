<?php $hide_navbar = true; $form_page = true; include 'includes/header.php'; ?>
<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/db.php';

$token = "";
if (isset($_GET['token'])) {
    $token = $_GET['token'];
} else {
    header("Location: login.php");
    exit();
}

$error   = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>

<div class="form-container">
    <h2>Reset Password</h2>
    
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
                <?php echo $success; ?>
            </div>
        </div>
    <?php endif; ?>

    <form id="resetPasswordForm" action="processors/process_reset_password.php" method="POST">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
        
        <div class="form-group">
            <label for="password">New Password</label>
            <input type="password" id="password" name="password" class="form-control"
                   data-validation="required strongPassword"
                   placeholder="Enter new password">
            <div class="invalid-feedback" id="password_error"></div>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                   data-validation="required confirmPassword" data-match="password"
                   placeholder="Confirm new password">
            <div class="invalid-feedback" id="confirm_password_error"></div>
        </div>
        
        <button type="submit" class="btn btn-register" style="width: 100%; margin-top: 1rem;">Update Password</button>
    </form>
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


