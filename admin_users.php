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
$role = $stmt->get_result()->fetch_assoc()['role'];

if($role !== 'admin') {
    header('Location: index.php');
    exit();
}

// Handle Delete User
if(isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    
    // Prevent self-deletion
    if ($delete_id === (int)$_SESSION['user_id']) {
        $_SESSION['admin_user_msg'] = "You cannot delete your own admin account!";
        $_SESSION['admin_user_msg_type'] = "danger";
    } else {
        $del = $conn->prepare("DELETE FROM users WHERE id = ?");
        $del->bind_param("i", $delete_id);
        if($del->execute()) {
            $_SESSION['admin_user_msg'] = "User deleted successfully!";
            $_SESSION['admin_user_msg_type'] = "success";
        } else {
            $_SESSION['admin_user_msg'] = "Error deleting user.";
            $_SESSION['admin_user_msg_type'] = "danger";
        }
    }
    header('Location: admin_users.php');
    exit();
}

// Fetch all users
$users_result = $conn->query("SELECT id, name, email, role, is_verified, created_at FROM users ORDER BY created_at DESC");

// Messages
$msg = "";
$msg_type = "";
if (isset($_SESSION['admin_user_msg'])) {
    $msg = $_SESSION['admin_user_msg'];
    $msg_type = $_SESSION['admin_user_msg_type'];
    unset($_SESSION['admin_user_msg']);
    unset($_SESSION['admin_user_msg_type']);
}

include 'includes/header.php'; 
?>

<div class="container" style="max-width: 1200px; margin-top: 2rem;">
    <div class="dashboard-header" style="text-align: left; margin-bottom: 2rem;">
        <h1 style="color: var(--primary-color);">👥 User Management</h1>
        <p>View, edit, and remove user accounts.</p>
    </div>

    <?php if($msg): ?>
        <?php 
            $alert_bg = ($msg_type == 'danger') ? 'rgba(231, 76, 60, 0.1)' : 'rgba(40, 167, 69, 0.1)';
            $alert_border = ($msg_type == 'danger') ? '#e74c3c' : '#28a745';
            $alert_color = ($msg_type == 'danger') ? '#e74c3c' : '#28a745';
        ?>
        <div id="status-message" class="alert alert-<?php echo $msg_type; ?>" style="background: <?php echo $alert_bg; ?>; border: 1px solid <?php echo $alert_border; ?>; color: <?php echo $alert_color; ?>; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
            <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <div class="bookings-table-container">
        <table class="bookings-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Registered On</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($users_result && $users_result->num_rows > 0): ?>
                    <?php while($row = $users_result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $row['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td>
                            <span style="padding: 0.3rem 0.6rem; border-radius: 4px; font-size: 0.85rem; background: <?php echo $row['role'] == 'admin' ? 'rgba(123, 44, 191, 0.2)' : 'rgba(100,100,100,0.1)'; ?>; color: <?php echo $row['role'] == 'admin' ? 'var(--primary-color)' : 'var(--text-color)'; ?>;">
                                <?php echo ucfirst($row['role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($row['is_verified']): ?>
                                <span style="color: #28a745; font-weight: 600;">Verified</span>
                            <?php else: ?>
                                <span style="color: #e74c3c;">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <a href="admin_edit_user.php?id=<?php echo $row['id']; ?>" class="table-action-btn" style="background: var(--primary-color);">Edit</a>
                            
                            <?php if ($row['id'] != $_SESSION['user_id']): ?>
                            <a href="?delete_id=<?php echo $row['id']; ?>" 
                               onclick="return confirm('WARNING: Are you sure you want to delete this user? All their bookings and data will be permanently removed.')"
                               class="table-action-btn" style="background: #e74c3c; margin-left: 0.5rem;">Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem;">No users found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div style="margin-top: 2rem;">
        <a href="admin_dashboard.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">← Back to Dashboard</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
