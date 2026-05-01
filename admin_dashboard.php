<?php 
session_start();
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'config/db.php';

// Check if user is admin
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if($user['role'] !== 'admin') {
    echo "<script>alert('Access Denied! Admin only.'); window.location.href='index.php';</script>";
    exit();
}

// Get statistics
$stats = [];

// Total users
$users_result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
$stats['total_users'] = $users_result->fetch_assoc()['total'];

// Total bookings with error handling
try {
    $bookings_result = $conn->query("SELECT COUNT(*) as total FROM bookings");
    $stats['total_bookings'] = $bookings_result ? $bookings_result->fetch_assoc()['total'] : 0;
} catch (Exception $e) {
    $stats['total_bookings'] = 0;
}

// Pending bookings
try {
    $pending_result = $conn->query("SELECT COUNT(*) as total FROM bookings WHERE status = 'Pending'");
    $stats['pending_bookings'] = $pending_result ? $pending_result->fetch_assoc()['total'] : 0;
} catch (Exception $e) {
    $stats['pending_bookings'] = 0;
}

// Total quotations with error handling
try {
    $quotations_result = $conn->query("SELECT COUNT(*) as total FROM quotations");
    $stats['total_quotations'] = $quotations_result ? $quotations_result->fetch_assoc()['total'] : 0;
} catch (Exception $e) {
    $stats['total_quotations'] = 0;
}

// Total inquiries
try {
    $inquiries_result = $conn->query("SELECT COUNT(*) as total FROM contact_messages");
    $stats['total_inquiries'] = $inquiries_result ? $inquiries_result->fetch_assoc()['total'] : 0;
} catch (Exception $e) {
    $stats['total_inquiries'] = 0;
}
// Total reviews
try {
    $reviews_result = $conn->query("SELECT COUNT(*) as total FROM reviews");
    $stats['total_reviews'] = $reviews_result ? $reviews_result->fetch_assoc()['total'] : 0;
} catch (Exception $e) {
    $stats['total_reviews'] = 0;
}

// Recent bookings (latest 5)
$recent_bookings = [];
try {
    $recent_query = "SELECT b.*, u.name as user_name 
                     FROM bookings b 
                     JOIN users u ON b.user_id = u.id 
                     ORDER BY b.created_at DESC 
                     LIMIT 5";
    $recent_result = $conn->query($recent_query);
    if ($recent_result) {
        while($row = $recent_result->fetch_assoc()) {
            $recent_bookings[] = $row;
        }
    }
} catch (Exception $e) {
    $recent_bookings = [];
}

include 'includes/header.php';
?>

    <div class="dashboard-header">
        <h1>🎯 Admin Dashboard</h1><br>
        <h2>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! Here's your overview.</h2>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card stat-users">
            <div class="stat-icon">👥</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_users']); ?></h3>
                <p>Total Users</p>
            </div>
        </div>

        <div class="stat-card stat-bookings">
            <div class="stat-icon">📅</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_bookings']); ?></h3>
                <p>Total Bookings</p>
            </div>
        </div>

        <div class="stat-card stat-pending">
            <div class="stat-icon">⏳</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['pending_bookings']); ?></h3>
                <p>Pending Bookings</p>
            </div>
        </div>

        <div class="stat-card stat-quotations">
            <div class="stat-icon">💼</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_quotations']); ?></h3>
                <p>Total Quotations</p>
            </div>
        </div>

        <div class="stat-card stat-inquiries" style="border-bottom: 4px solid var(--primary-color);">
            <div class="stat-icon">📩</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_inquiries']); ?></h3>
                <p>New Inquiries</p>
            </div>
        </div>
        <div class="stat-card stat-reviews">
            <div class="stat-icon">⭐</div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_reviews']); ?></h3>
                <p>Client Reviews</p>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions-section">
        <h2>⚡ Quick Actions</h2>
        <div class="quick-actions-grid">
           

            <a href="admin_events.php" class="action-card action-events" style="border-left: 5px solid var(--primary-color);">
                <div class="action-icon">🎭</div>
                <h3>Event Manager</h3>
                <p>Add/Edit event categories & types</p>
            </a>

            <a href="admin_inquiries.php" class="action-card action-inquiries" style="border-left: 5px solid var(--secondary-color);">
                <div class="action-icon">📩</div>
                <h3>Manage Inquiries</h3>
                <p>Respond to customer messages</p>
            </a>

            <a href="admin_bookings.php" class="action-card action-manage">
                <div class="action-icon">📋</div>
                <h3>Manage Bookings</h3>
                <p>View and update all event bookings</p>
            </a>

            <a href="admin_bookings.php" class="action-card action-quotations">
                <div class="action-icon">💰</div>
                <h3>Add Quotations</h3>
                <p>Provide quotations for bookings</p>
            </a>

            <a href="admin_pages.php" class="action-card action-pages" style="border-left: 5px solid #e67e22;">
                <div class="action-icon">📝</div>
                <h3>Manage Pages</h3>
                <p>Edit website text and content</p>
            </a>

            <a href="admin_users.php" class="action-card action-users" style="border-left: 5px solid #28a745;">
                <div class="action-icon">👤</div>
                <h3>Manage Users</h3>
                <p>View and manage user accounts</p>
            </a>

            <a href="admin_reviews.php" class="action-card action-reviews" style="border-left: 5px solid #ffa502;">
                <div class="action-icon">⭐</div>
                <h3>Manage Reviews</h3>
                <p>Monitor and delete client feedback</p>
            </a>


        </div>
    </div>

    <!-- Recent Bookings -->
    <?php if(count($recent_bookings) > 0): ?>
    <div class="recent-bookings-section">
        <h2>📌 Recent Bookings</h2>
        <div class="bookings-table-container">
            <table class="bookings-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Event Type</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($recent_bookings as $booking): ?>
                    <tr>
                        <td>#<?php echo $booking['id']; ?></td>
                        <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                        <td><?php echo htmlspecialchars($booking['event_type']); ?></td>
                        <td><?php echo date('M j, Y', strtotime($booking['event_date'])); ?></td>
                        <td>
                            <span class="table-status-badge status-<?php echo strtolower($booking['status']); ?>">
                                <?php echo htmlspecialchars($booking['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!in_array($booking['status'], ['Confirmed', 'Completed'])): ?>
                                <a href="admin_add_quotation.php?booking_id=<?php echo $booking['id']; ?>" class="table-action-btn" title="Add Price Quotation">
                                    Add Quote
                                </a>
                            <?php else: ?>
                                <span style="color: var(--text-muted); font-size: 0.85rem; font-style: italic;">No actions needed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="view-all-link">
            <a href="admin_bookings.php">View All Bookings →</a>
        </div>
    </div>
    <?php endif; ?>

    <!-- System Info -->
    <div class="system-info-section">
        <h2>ℹ️ System Information</h2>
        <div class="info-cards">
            <div class="info-card">
                <strong>Database Status:</strong>
                <span class="status-online">● Online</span>
            </div>
            <div class="info-card">
                <strong>Last Login:</strong>
                <span><?php echo date('M j, Y - g:i A'); ?></span>
            </div>
            <div class="info-card">
                <strong>Admin Version:</strong>
                <span>v1.0.0</span>
            </div>
        </div>
    </div>
</div>

<style>
.dashboard-header {
    text-align: center;
    margin-bottom: 3rem;
    padding: 2rem 0;
}

.dashboard-header h1 {
    font-size: 2.8rem;
    background: -webkit-linear-gradient(45deg, var(--primary-color), var(--secondary-color));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 0.5rem;
}

.dashboard-header p {
    color: var(--text-color);
    opacity: 0.7;
    font-size: 1.1rem;
}

/* Statistics Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.stat-card {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 20px;
    padding: 2rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    backdrop-filter: blur(15px);
    box-shadow: 0 8px 32px var(--shadow-color);
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    position: relative;
    overflow: hidden;
}

.stat-card::after {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 100px;
    height: 100px;
    background: radial-gradient(circle, var(--accent-color, transparent) 0%, transparent 70%);
    opacity: 0.1;
    pointer-events: none;
}

.stat-card:hover {
    transform: translateY(-8px);
    border-color: var(--accent-color, var(--primary-color));
    box-shadow: 0 15px 45px var(--shadow-color);
}

/* Individual Card Themes */
.stat-users { --accent-color: #00d2ff; }
.stat-bookings { --accent-color: #9d4edd; }
.stat-pending { --accent-color: #ff9f43; }
.stat-quotations { --accent-color: #2ed573; }
.stat-inquiries { --accent-color: #ff4757; }
.stat-reviews { --accent-color: #ffa502; }

.stat-icon {
    font-size: 2.5rem;
    width: 70px;
    height: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: inset 0 0 15px rgba(255, 255, 255, 0.05);
    transition: 0.3s;
}

.stat-card:hover .stat-icon {
    background: var(--accent-color);
    transform: scale(1.1) rotate(5deg);
    color: #fff;
}

.stat-content h3 {
    font-size: 3rem;
    margin: 0;
    font-weight: 900;
    line-height: 1;
    background: linear-gradient(135deg, #ffffff 0%, var(--accent-color) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    filter: drop-shadow(0 5px 15px rgba(0,0,0,0.3));
}

.stat-content p {
    margin: 0.5rem 0 0 0;
    color: rgba(255, 255, 255, 0.5);
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-weight: 600;
}

/* Quick Actions */
.quick-actions-section,
.recent-bookings-section,
.system-info-section {
    margin-bottom: 3rem;
}

.quick-actions-section h2,
.recent-bookings-section h2,
.system-info-section h2 {
    color: var(--primary-color);
    margin-bottom: 1.5rem;
    font-size: 1.5rem;
}

.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 1.5rem;
}

.action-card {
    background: var(--glass-bg);
    border: 2px solid var(--glass-border);
    border-radius: 12px;
    padding: 2rem;
    text-align: center;
    text-decoration: none;
    transition: all 0.3s ease;
    cursor: pointer;
}

.action-card:hover {
    transform: translateY(-5px);
    border-color: var(--primary-color);
    box-shadow: 0 10px 30px rgba(123, 44, 191, 0.3);
}

.action-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
}

.action-card h3 {
    color: var(--text-color);
    margin: 0 0 0.5rem 0;
    font-size: 1.2rem;
}

.action-card p {
    color: var(--text-color);
    opacity: 0.6;
    margin: 0;
    font-size: 0.9rem;
}

.view-all-link a:hover {
    text-decoration: underline;
}

/* System Info */
.info-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;    
}

.info-card {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    padding: 1.5rem;
    border-radius: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.info-card strong {
    color: var(--text-color);
}

.info-card span {
    color: var(--text-color);
    opacity: 0.8;
}

.status-online {
    color: #28a745;
    font-weight: bold;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .quick-actions-grid {
        grid-template-columns: 1fr;
    }
    
    .bookings-table {
        font-size: 0.85rem;
    }
    
    .bookings-table th,
    .bookings-table td {
        padding: 0.75rem 0.5rem;
    }
}
</style>

<?php 
$conn->close();
include 'includes/footer.php'; 
?>


