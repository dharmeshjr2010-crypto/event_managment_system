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

// Handle Forms
$msg = "";
$msg_type = "";

if (isset($_SESSION['admin_events_msg'])) {
    $msg = $_SESSION['admin_events_msg'];
    $msg_type = $_SESSION['admin_events_msg_type'];
    unset($_SESSION['admin_events_msg']);
    unset($_SESSION['admin_events_msg_type']);
}

// Ensure table exists to prevent fatal error if database was reset
$conn->query("CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_event'])) {
    $title = trim($_POST['title']);
    
    $ins = $conn->prepare("INSERT INTO events (title) VALUES (?)");
    $ins->bind_param("s", $title);
    if($ins->execute()) {
        $_SESSION['admin_events_msg'] = "add new event successfully";
        $_SESSION['admin_events_msg_type'] = "success";
        header("Location: admin_events.php");
        exit();
    }
}

if(isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    $del = $conn->prepare("DELETE FROM events WHERE id = ?");
    $del->bind_param("i", $del_id);
    if($del->execute()) {
        $_SESSION['admin_events_msg'] = "Event removed successfully!";
        $_SESSION['admin_events_msg_type'] = "danger";
        header("Location: admin_events.php");
        exit();
    }
}

$events_result = $conn->query("SELECT * FROM events ORDER BY title ASC");
$events = ($events_result) ? $events_result : null;

include 'includes/header.php'; 
?>

<div class="container" style="max-width: 1200px; margin: 0 auto; padding-top: 0;">
    <div class="dashboard-header" style="text-align: left; margin-bottom: 2rem;">
        <h1 style="color: var(--primary-color); text-align: center; margin-top:0;">🎭 Event Manager</h1><br>
        <p style="text-align: center;">Define and manage the types of events you offer to user.</p><br>
    </div>

    <?php if($msg): ?>
        <?php 
            $alert_bg = ($msg_type == 'danger') ? 'rgba(231, 76, 60, 0.1)' : 'rgba(123, 44, 191, 0.1)';
            $alert_border = ($msg_type == 'danger') ? '#e74c3c' : 'var(--primary-color)';
            $alert_color = ($msg_type == 'danger') ? '#e74c3c' : 'var(--primary-color)';
        ?>
        <div id="status-message" class="alert alert-<?php echo $msg_type; ?>" style="background: <?php echo $alert_bg; ?>; border: 1px solid <?php echo $alert_border; ?>; color: <?php echo $alert_color; ?>; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; transition: opacity 0.5s ease;">
            <?php echo $msg; ?>
        </div>
        <script>
            setTimeout(function() {
                var el = document.getElementById('status-message');
                if (el) {
                    el.style.opacity = '0';
                    setTimeout(function() { el.style.display = 'none'; }, 500);
                }
            }, 2000);
        </script>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem;">
        <!-- Add Event Form -->
        <div class="form-container" style="margin: 0; padding: 1.5rem;">
            <h3 style="text-align: center;">Add New Event Type</h3><br>
            <form method="POST">
                <div class="form-group">
                    <label for="title">Event Name</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Dream Wedding" data-validation="required">
                    <span class="validation-icon valid">✅</span>
                    <span class="validation-icon invalid">❌</span>
                    <div class="invalid-feedback" id="title_error"></div>
                    <br>
                    <br>
                </div>
                <button type="submit" name="add_event" class="btn btn-register" style="width: 100%;">Add Event Type</button>
            </form>
        </div>

        <!-- Events List -->
        <div class="bookings-table-container" style="margin: 0;">
            <table class="bookings-table">
                <thead>
                    <tr>
                        <th>Event Type</th>
                        <th>Action</th>
                    </tr>
                </thead>
                    <?php if($events && $events->num_rows > 0): ?>
                        <?php while($row = $events->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['title']); ?></strong></td>
                            <td>
                                <a href="?delete_id=<?php echo $row['id']; ?>" 
                                   onclick="return confirm('Remove this event type?')"
                                   class="table-action-btn" style="background: #e74c3c;">Remove</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="2" style="text-align: center; padding: 2rem;">No custom event types added yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top: 2rem;">
        <a href="admin_dashboard.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">← Back to Dashboard</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>


