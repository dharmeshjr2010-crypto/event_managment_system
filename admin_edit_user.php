<?php 
session_start();
require_once 'config/db.php';

// Auth check
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$current_role = $stmt->get_result()->fetch_assoc()['role'];

if($current_role !== 'admin') {
    header('Location: index.php');
    exit();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: admin_users.php');
    exit();
}

$edit_id = (int)$_GET['id'];
$msg = "";
$msg_type = "";

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $is_verified = isset($_POST['is_verified']) ? 1 : 0;
    
    if (empty($name) || empty($email)) {
        $msg = "Name and email are required.";
        $msg_type = "danger";
    } else {
        // Check if email belongs to someone else
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_stmt->bind_param("si", $email, $edit_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $msg = "Email is already in use by another account.";
            $msg_type = "danger";
        } else {
            // Self-demotion protection
            if ($edit_id === $_SESSION['user_id'] && $role !== 'admin') {
                $msg = "You cannot remove your own admin privileges.";
                $msg_type = "danger";
            } else {
                $upd_stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, is_verified = ? WHERE id = ?");
                $upd_stmt->bind_param("sssii", $name, $email, $role, $is_verified, $edit_id);
                if ($upd_stmt->execute()) {
                    $_SESSION['admin_user_msg'] = "User details updated successfully!";
                    $_SESSION['admin_user_msg_type'] = "success";
                    header('Location: admin_users.php');
                    exit();
                } else {
                    $msg = "Failed to update profile.";
                    $msg_type = "danger";
                }
                $upd_stmt->close();
            }
        }
        $check_stmt->close();
    }
}

// Fetch User Data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $edit_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data) {
    header('Location: admin_users.php');
    exit();
}

include 'includes/header.php'; 
?>

<div class="container" style="max-width: 600px; margin-top: 2rem;">
    <div class="dashboard-header" style="text-align: left; margin-bottom: 2rem;">
        <h1 style="color: var(--primary-color);">✏️ Edit User</h1>
        <p>Update credentials and permissions for this account.</p>
    </div>

    <?php if($msg): ?>
        <div class="alert alert-danger" style="background: rgba(231, 76, 60, 0.1); border: 1px solid #e74c3c; color: #e74c3c; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
            <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <div class="form-container" style="margin: 0;">
        <form method="POST">
            <div class="form-group" style="margin-bottom: 1rem;">
                <label>User ID</label>
                <input type="text" class="form-control" value="#<?php echo $user_data['id']; ?>" disabled style="background: rgba(255,255,255,0.1); cursor: not-allowed;">
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label>Full Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user_data['name']); ?>" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 1rem;">
                <label>Account Role</label>
                <select name="role" class="form-control" style="background: var(--glass-bg); color: var(--text-color); border: 1px solid var(--glass-border); border-radius: 6px; padding: 0.8rem; width: 100%;">
                    <option value="user" <?php echo $user_data['role'] === 'user' ? 'selected' : ''; ?>>Normal User</option>
                    <option value="admin" <?php echo $user_data['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                </select>
            </div>
            
            <div class="form-group" style="margin-bottom: 2rem; display: flex; align-items: center; gap: 0.5rem;">
                <input type="checkbox" id="is_verified" name="is_verified" value="1" <?php echo $user_data['is_verified'] ? 'checked' : ''; ?> style="width: auto;">
                <label for="is_verified" style="margin: 0; display: inline; cursor: pointer;">Email Verified</label>
            </div>
            
            <button type="submit" name="update_user" class="btn btn-login" style="width: 100%; border-radius: 6px;">Save Changes</button>
        </form>
    </div>
    
    <div style="margin-top: 2rem; text-align: center;">
        <a href="admin_users.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">← Cancel & Return</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
