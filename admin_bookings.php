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

include 'includes/header.php';

// Fetch all bookings with user information
$query = "SELECT b.*, u.name as user_name, u.email as user_email 
          FROM bookings b 
          JOIN users u ON b.user_id = u.id 
          ORDER BY b.created_at DESC";
$bookings_result = $conn->query($query);
?>

<div class="container" style="max-width: 1400px;">
    <div class="page-header">
        <h1>📋 Manage Event Bookings</h1>
        <p>Review and update booking statuses for all events</p>
    </div>
    
    <?php if($bookings_result->num_rows > 0): ?>
        <div class="bookings-container">
            <?php while($booking = $bookings_result->fetch_assoc()): ?>
                <div class="admin-booking-card">
                    <!-- Header Section -->
                    <div class="booking-card-header">
                        <div class="header-left">
                            <h3><?php echo htmlspecialchars($booking['event_type']); ?></h3>
                            <span class="booking-id">Booking #<?php echo $booking['id']; ?></span>
                        </div>
                        <div class="header-right">
                            <span class="status-badge status-<?php echo strtolower($booking['status']); ?>">
                                <?php echo htmlspecialchars($booking['status']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- User Information -->
                    <div class="user-info-section">
                        <div class="info-item">
                            <span class="info-icon">👤</span>
                            <div class="info-content">
                                <span class="info-label">Customer</span>
                                <span class="info-value"><?php echo htmlspecialchars($booking['user_name']); ?></span>
                            </div>
                        </div>
                        <div class="info-item">
                            <span class="info-icon">✉️</span>
                            <div class="info-content">
                                <span class="info-label">Email</span>
                                <span class="info-value"><?php echo htmlspecialchars($booking['user_email']); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Event Details Grid -->
                    <div class="event-details-grid">
                        <div class="detail-box">
                            <span class="detail-icon">📅</span>
                            <div class="detail-content">
                                <span class="detail-label">Date</span>
                                <span class="detail-value"><?php echo date('M j, Y', strtotime($booking['event_date'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="detail-box">
                            <span class="detail-icon">🕒</span>
                            <div class="detail-content">
                                <span class="detail-label">Time</span>
                                <span class="detail-value"><?php echo date('g:i A', strtotime($booking['event_time'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="detail-box">
                            <span class="detail-icon">📍</span>
                            <div class="detail-content">
                                <span class="detail-label">Location</span>
                                <span class="detail-value"><?php echo htmlspecialchars($booking['location']); ?></span>
                            </div>
                        </div>
                        
                        <div class="detail-box">
                            <span class="detail-icon">👥</span>
                            <div class="detail-content">
                                <span class="detail-label">Guests</span>
                                <span class="detail-value"><?php echo number_format($booking['number_of_guests']); ?></span>
                            </div>
                        </div>
                        
                        <div class="detail-box">
                            <span class="detail-icon">💰</span>
                            <div class="detail-content">
                                <span class="detail-label">Budget</span>
                                <span class="detail-value">₹<?php echo number_format($booking['budget'], 2); ?></span>
                            </div>
                        </div>
                        
                        <div class="detail-box">
                            <span class="detail-icon">🗓️</span>
                            <div class="detail-content">
                                <span class="detail-label">Booked On</span>
                                <span class="detail-value"><?php echo date('M j, Y', strtotime($booking['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if(!empty($booking['special_requirements'])): ?>
                    <div class="special-requirements">
                        <span class="req-label">📝 Special Requirements:</span>
                        <p class="req-text"><?php echo htmlspecialchars($booking['special_requirements']); ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Action Section -->
                    <div class="action-section">
                        <?php
                        // Get quotation count for this booking (with error handling)
                        $quot_count = 0;
                        try {
                            $quot_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM quotations WHERE booking_id = ?");
                            if ($quot_count_stmt) {
                                $quot_count_stmt->bind_param("i", $booking['id']);
                                $quot_count_stmt->execute();
                                $quot_count_result = $quot_count_stmt->get_result();
                                $quot_data = $quot_count_result->fetch_assoc();
                                $quot_count = $quot_data['count'];
                                $quot_count_stmt->close();
                            }
                        } catch (Exception $e) {
                            // Table doesn't exist - set count to 0
                            $quot_count = 0;
                        }
                        ?>
                        
                        <?php if (!in_array($booking['status'], ['Confirmed', 'Completed'])): ?>
                        <a href="admin_add_quotation.php?booking_id=<?php echo $booking['id']; ?>" class="btn-add-quotation" title="Click to add more quotations for this booking">
                            💼 Add Quotations
                            <?php if($quot_count > 0): ?>
                                <span class="quotation-count-badge"><?php echo $quot_count; ?></span>
                            <?php endif; ?>
                        </a>
                        <?php endif; ?>
                        
                        <div class="status-update-section">
                            <label for="status-<?php echo $booking['id']; ?>" class="action-label">Update Status:</label>
                            <select class="status-update-dropdown" id="status-<?php echo $booking['id']; ?>" data-booking-id="<?php echo $booking['id']; ?>">
                                <option value="">-- Select Action --</option>
                                <option value="Pending" <?php echo $booking['status'] == 'Pending' ? 'disabled' : ''; ?>>Set to Pending</option>
                                <option value="Confirmed" <?php echo $booking['status'] == 'Confirmed' ? 'disabled' : ''; ?>>✓ Confirm Booking</option>
                                <option value="Completed" <?php echo $booking['status'] == 'Completed' ? 'disabled' : ''; ?>>✓ Mark as Completed</option>
                                <option value="Cancelled" <?php echo $booking['status'] == 'Cancelled' ? 'disabled' : ''; ?>>✗ Cancel Booking</option>
                            </select>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">📋</div>
            <h3>No Bookings Yet</h3>
            <p>There are no event bookings in the system yet.</p>
        </div>
    <?php endif; ?>
</div>

<style>
.page-header {
    text-align: center;
    margin-bottom: 3rem;
    padding: 2rem 0;
}

.page-header h1 {
    font-size: 2.5rem;
    background: -webkit-linear-gradient(45deg, var(--primary-color), var(--secondary-color));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 0.5rem;
}

.page-header p {
    color: var(--text-color);
    opacity: 0.7;
    font-size: 1.1rem;
}

.bookings-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
    gap: 2rem;
    margin-bottom: 3rem;
}

.admin-booking-card {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 15px;
    padding: 0;
    backdrop-filter: blur(10px);
    box-shadow: 0 8px 32px var(--shadow-color);
    transition: all 0.3s ease;
    overflow: hidden;
}

.admin-booking-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px var(--shadow-color);
}

.booking-card-header {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    padding: 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header-left h3 {
    color: white;
    margin: 0 0 0.3rem 0;
    font-size: 1.4rem;
}

.booking-id {
    color: rgba(255, 255, 255, 0.8);
    font-size: 0.9rem;
    font-weight: 500;
}

.header-right .status-badge {
    padding: 0.5rem 1rem;
    border-radius: 25px;
    font-size: 0.85rem;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-confirmed {
    background: #d4edda;
    color: #155724;
}

.status-completed {
    background: #d1ecf1;
    color: #0c5460;
}

.status-cancelled {
    background: #f8d7da;
    color: #721c24;
}

.user-info-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    padding: 1.5rem;
    background: rgba(123, 44, 191, 0.05);
    border-bottom: 1px solid var(--glass-border);
}

.info-item {
    display: flex;
    align-items: center;
    gap: 0.8rem;
}

.info-icon {
    font-size: 1.5rem;
}

.info-content {
    display: flex;
    flex-direction: column;
}

.info-label {
    font-size: 0.75rem;
    color: var(--text-color);
    opacity: 0.6;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-value {
    font-size: 0.95rem;
    color: var(--text-color);
    font-weight: 600;
}

.event-details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1rem;
    padding: 1.5rem;
}

.detail-box {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    padding: 1rem;
    background: rgba(255, 255, 255, 0.5);
    border-radius: 10px;
    border: 1px solid var(--glass-border);
}

[data-theme="dark"] .detail-box {
    background: rgba(0, 0, 0, 0.2);
}

.detail-icon {
    font-size: 1.5rem;
}

.detail-content {
    display: flex;
    flex-direction: column;
}

.detail-label {
    font-size: 0.75rem;
    color: var(--text-color);
    opacity: 0.6;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.2rem;
}

.detail-value {
    font-size: 1rem;
    color: var(--text-color);
    font-weight: 600;
}

.special-requirements {
    padding: 1.5rem;
    background: rgba(123, 44, 191, 0.08);
    border-top: 1px solid var(--glass-border);
    border-bottom: 1px solid var(--glass-border);
}

.req-label {
    font-weight: 600;
    color: var(--primary-color);
    display: block;
    margin-bottom: 0.5rem;
    font-size: 0.95rem;
}

.req-text {
    color: var(--text-color);
    line-height: 1.6;
    margin: 0;
    font-size: 0.95rem;
}

.action-section {
    padding: 1.5rem;
    background: rgba(255, 255, 255, 0.3);
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

[data-theme="dark"] .action-section {
    background: rgba(0, 0, 0, 0.2);
}

.btn-add-quotation {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.9rem 1.5rem;
    background: linear-gradient(135deg, #7b2cbf, #c77dff);
    color: white;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    position: relative;
}

.btn-add-quotation:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(123, 44, 191, 0.4);
}

.quotation-count-badge {
    background: #ffc107;
    color: #000;
    padding: 0.2rem 0.5rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
}

.status-update-section {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.action-label {
    font-weight: 600;
    color: var(--text-color);
    white-space: nowrap;
}

.status-update-dropdown {
    flex: 1;
    padding: 0.8rem 1rem;
    border-radius: 8px;
    border: 2px solid var(--input-border);
    background: var(--input-bg);
    color: var(--text-color);
    cursor: pointer;
    font-size: 0.95rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.status-update-dropdown:hover {
    border-color: var(--primary-color);
    box-shadow: 0 0 10px rgba(123, 44, 191, 0.2);
}

.status-update-dropdown:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 15px rgba(123, 44, 191, 0.3);
}

.empty-state {
    text-align: center;
    padding: 5rem 2rem;
    background: var(--glass-bg);
    border-radius: 15px;
    border: 1px solid var(--glass-border);
    max-width: 600px;
    margin: 0 auto;
}

.empty-icon {
    font-size: 5rem;
    margin-bottom: 1.5rem;
}

.empty-state h3 {
    color: var(--primary-color);
    font-size: 1.8rem;
    margin-bottom: 0.8rem;
}

.empty-state p {
    color: var(--text-color);
    opacity: 0.7;
    font-size: 1.1rem;
}

@media (max-width: 1200px) {
    .bookings-container {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .event-details-grid {
        grid-template-columns: 1fr;
    }
    
    .user-info-section {
        grid-template-columns: 1fr;
    }
    
    .status-update-section {
        flex-direction: column;
        align-items: stretch;
    }
    
    .action-label {
        text-align: left;
    }
}
</style>

<script>
$(document).ready(function() {
    $('.status-update-dropdown').on('change', function() {
        const bookingId = $(this).data('booking-id');
        const newStatus = $(this).val();
        
        if (!newStatus) return;

        Swal.fire({
            title: 'Update Status?',
            text: `Are you sure you want to change this booking to ${newStatus}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#7b2cbf',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, update it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'processors/update_booking_status.php',
                    type: 'POST',
                    data: {
                        booking_id: bookingId,
                        status: newStatus
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Updated!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error!', response.message, 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error!', 'Something went wrong. Please try again.', 'error');
                    }
                });
            } else {
                // Reset dropdown to previous value if cancelled
                location.reload();
            }
        });
    });
});
</script>

<?php 
$conn->close();
include 'includes/footer.php'; 
?>


