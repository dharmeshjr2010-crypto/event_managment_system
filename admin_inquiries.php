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

// Handle Delete
if(isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $del = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
    $del->bind_param("i", $delete_id);
    if($del->execute()) {
        $_SESSION['msg'] = "Inquiry deleted successfully!";
    }
    header('Location: admin_inquiries.php');
    exit();
}

// Ensure table exists
$conn->query("CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$inquiries_result = $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
$inquiries = ($inquiries_result) ? $inquiries_result : null;

include 'includes/header.php'; 
?>

<div class="container" style="max-width: 1200px; margin-top: 2rem;">
    <div class="dashboard-header" style="text-align: left; margin-bottom: 2rem;">
        <h1 style="color: var(--primary-color);">📩 Customer Inquiries</h1>
        <p>Manage messages sent from the contact form.</p>
    </div>

    <?php if(isset($_SESSION['msg'])): ?>
        <div class="alert alert-success" style="background: rgba(40, 167, 69, 0.1); border: 1px solid #28a745; color: #28a745; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
            <?php echo $_SESSION['msg']; unset($_SESSION['msg']); ?>
        </div>
    <?php endif; ?>

    <div class="bookings-table-container">
        <table class="bookings-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Message</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if($inquiries && $inquiries->num_rows > 0): ?>
                    <?php while($row = $inquiries->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td style="max-width: 400px;"><?php echo nl2br(htmlspecialchars($row['message'])); ?></td>
                        <td>
                            <a href="?delete_id=<?php echo $row['id']; ?>" 
                               onclick="return confirm('Delete this inquiry?')"
                               class="table-action-btn" style="background: #e74c3c;">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 3rem;">No inquiries found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div style="margin-top: 2rem;">
        <a href="admin_dashboard.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">← Back to Dashboard</a>
    </div>
</div>

<script>
// Logic for respondToInquiry removed as per request
</script>

<?php include 'includes/footer.php'; ?>


