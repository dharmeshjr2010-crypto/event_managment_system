<?php
// ============================================================
// LOGIN PAGE — handles its own form submission
// ============================================================
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// If already logged in, redirect away
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

require_once 'config/db.php';

$error   = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);

// ── Handle POST ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    // Basic validation
    if (empty($email) || empty($password)) {
        $error = 'Both email and password are required.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';

    } else {
        // Look up user in DB
        $stmt = $conn->prepare("SELECT id, name, password, role, is_verified, profile_picture FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if ($user['is_verified'] == 0) {
                $error = 'Your account is not activated. Please check your email for the activation link.';
            } else {
                $passwordMatched = false;
                $needsUpgrade = false;

                if (password_verify($password, $user['password'])) {
                    // Password is a bcrypt hash
                    $passwordMatched = true;
                } elseif (md5($password) === $user['password']) {
                    // Password stored as MD5
                    $passwordMatched = true;
                    $needsUpgrade = true;
                } elseif (password_verify(md5($password), $user['password'])) {
                    // Accidental double hash (bcrypt of MD5)
                    $passwordMatched = true;
                    $needsUpgrade = true;
                }

                if ($passwordMatched && $needsUpgrade) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $upd->bind_param("si", $newHash, $user['id']);
                    $upd->execute();
                    $upd->close();
                }

            if ($passwordMatched) {
                // ✅ Credentials valid — create session
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['name'];
                $_SESSION['role']     = $user['role'];
                $_SESSION['profile_picture'] = $user['profile_picture'];

                $stmt->close();
                $conn->close();

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header('Location: admin_dashboard.php');
                } else {
                    header('Location: index.php');
                }
                exit();

            } else {
                $error = 'Incorrect password. Please try again.';
            }
            } // End of is_verified check
        } else {
            $error = 'No account found with that email address.';
        }

        $stmt->close();
    }

    $conn->close();
}
// ── End POST handling ────────────────────────────────────────
?>
<?php $hide_navbar = true; $form_page = true; include 'includes/header.php'; ?>

<div class="form-container">
    <h2>Welcome Back</h2>
    <p style="text-align:center; color:var(--text-muted, #453c3cff); margin-bottom:1.5rem; font-size:0.95rem;">
        Sign in to your account
    </p>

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

    <!-- Inbox simulator removed to enforce actual SMTP email verification -->

    <form id="loginForm" action="login.php" method="POST" novalidate>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                placeholder="you@example.com"
                required
                autofocus
                data-validation="required email"
            >
            <div id="email_error"></div>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div style="position:relative;">
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="Enter your password"
                    required
                    style="padding-right:3rem;"
                    data-validation="required"
                >
                <span
                    id="togglePassword"
                    onclick="togglePwd('password','togglePassword')"
                    style="position:absolute;right:0.9rem;top:50%;transform:translateY(-50%);cursor:pointer;font-size:1.1rem;user-select:none;"
                    title="Show/hide password"
                >👁️</span>
            </div>
            <div id="password_error"></div>
        </div>

        <div style="text-align: right; margin-bottom: 1rem;">
            <a href="forgot_password.php" style="color:var(--accent-color); font-size:0.85rem; text-decoration:none; font-weight:500;">Forgot Password?</a>
        </div>

        <button type="submit" class="btn btn-register" style="width:100%; margin-top:0.75rem; padding:0.8rem;">
            Login
        </button>
    </form>

    <p style="text-align:center; margin-top:1.25rem; font-size:0.9rem;">
        Don't have an account?
        <a href="register.php" style="color:var(--accent-color); font-weight:600;">Register here</a>
    </p>

    <div style="display:flex; align-items:center; gap:0.75rem; margin-top:1rem;">
        <hr style="flex:1; border:none; border-top:1px solid var(--glass-border);">
        <span style="font-size:0.75rem; color:#999; white-space:nowrap;">or</span>
        <hr style="flex:1; border:none; border-top:1px solid var(--glass-border);">
    </div>

    <a href="index.php" style="
        display:flex;
        align-items:center;
        justify-content:center;
        gap:0.5rem;
        margin-top:0.85rem;
        padding:0.6rem 1rem;
        border-radius:8px;
        border:1px solid var(--glass-border);
        background:transparent;
        color:var(--text-color);
        text-decoration:none;
        font-size:0.85rem;
        font-weight:500;
        opacity:0.8;
        transition:all 0.25s;
    "
    onmouseover="this.style.opacity='1'; this.style.background='var(--glass-bg)';"
    onmouseout="this.style.opacity='0.8'; this.style.background='transparent';">
        🏠 Continue as Guest &nbsp;→
    </a>
</div>

<style>
.alert {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    padding: 1.25rem 1.5rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    font-size: 0.95rem;
    line-height: 1.5;
    animation: slideDown 0.5s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
}
@keyframes slideDown {
    from { opacity: 0; transform: translateY(-15px); }
    to   { opacity: 1; transform: translateY(0); }
}
.alert-icon-wrapper {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    flex-shrink: 0;
}
.alert-icon {
    font-size: 1.2rem;
    font-weight: 800;
}
.alert-content {
    flex: 1;
}
.alert-title {
    font-weight: 700;
    font-size: 1.05rem;
    margin-bottom: 0.2rem;
}
.alert-error {
    background: rgba(255, 71, 87, 0.08);
    color: #ff4757;
    border: 1px solid rgba(255, 71, 87, 0.25);
}
.alert-error .alert-icon-wrapper {
    background: rgba(255, 71, 87, 0.15);
}
.alert-success {
    background: rgba(46, 213, 115, 0.08);
    color: #2ed573;
    border: 1px solid rgba(46, 213, 115, 0.25);
}
.alert-success .alert-icon-wrapper {
    background: rgba(46, 213, 115, 0.2);
    animation: pulseIcon 2s infinite;
}
@keyframes pulseIcon {
    0% { box-shadow: 0 0 0 0 rgba(46, 213, 115, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(46, 213, 115, 0); }
    100% { box-shadow: 0 0 0 0 rgba(46, 213, 115, 0); }
}
.alert-success strong {
    color: #48f795;
    font-weight: 700;
}
.alert-success .alert-title {
    color: #2ed573;
}
</style>

<script>
function togglePwd(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = '🙈';
    } else {
        input.type = 'password';
        icon.textContent = '👁️';
    }
}
</script>



<?php include 'includes/footer.php'; ?>


