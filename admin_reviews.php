<?php
session_start();
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check admin role
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$role = $stmt->get_result()->fetch_assoc()['role'];

if ($role !== 'admin') {
    header('Location: index.php');
    exit();
}

include 'includes/header.php';

// Fetch all reviews
$query = "SELECT r.*, u.name as user_name, b.event_type 
          FROM reviews r 
          JOIN users u ON r.user_id = u.id 
          JOIN bookings b ON r.booking_id = b.id 
          ORDER BY r.created_at DESC";
$reviews_result = $conn->query($query);
?>

<div class="container" style="max-width: 1200px; margin-top: 2rem;">
    <div class="dashboard-header" style="text-align: left; margin-bottom: 2rem;">
        <h1 style="color: var(--primary-color);">⭐ Manage Customer Reviews</h1><br>
        <p>Monitor and manage feedback from your clients. Delete inappropriate content to keep your testimonials professional.</p>
    </div>

    <div class="bookings-table-container">
        <?php if($reviews_result && $reviews_result->num_rows > 0): ?>
            <table class="bookings-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Event</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($review = $reviews_result->fetch_assoc()): ?>
                        <tr id="review-row-<?php echo $review['id']; ?>">
                            <td><?php echo date('M d, Y', strtotime($review['created_at'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($review['user_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($review['event_type']); ?></td>
                            <td>
                                <div style="color: #ffa502; font-size: 1.1rem; letter-spacing: 2px;">
                                    <?php for($i=1; $i<=5; $i++) echo ($i <= $review['rating']) ? '★' : '☆'; ?>
                                </div>
                            </td>
                            <td style="max-width: 300px; font-style: italic; opacity: 0.8; font-size: 0.9rem;">
                                "<?php echo htmlspecialchars($review['review_text']); ?>"
                            </td>
                            <td>
                                <button class="table-action-btn" style="background: #e74c3c;" onclick="deleteReview(<?php echo $review['id']; ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div style="text-align: center; padding: 5rem; background: var(--glass-bg); border-radius: 15px; border: 1px solid var(--glass-border);">
                <div style="font-size: 4rem; margin-bottom: 1rem;">⭐</div>
                <h3 style="color: var(--primary-color);">No Reviews Yet</h3>
                <p style="opacity: 0.7;">Customer feedback will appear here once they start rating their completed events.</p>
            </div>
        <?php endif; ?>
    </div>

    <div style="margin-top: 2rem;">
        <a href="admin_dashboard.php" style="color: var(--primary-color); text-decoration: none; font-weight: 600;">← Back to Dashboard</a>
    </div>
</div>

<script>
function deleteReview(reviewId) {
    Swal.fire({
        title: 'Delete Review?',
        text: "This feedback will be permanently removed from the website.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#2f3542',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'processors/delete_review.php',
                type: 'POST',
                data: { review_id: reviewId },
                success: function(response) {
                    if (response.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            $(`#review-row-${reviewId}`).fadeOut(500, function() {
                                $(this).remove();
                                if ($('tbody tr').length === 0) {
                                    location.reload();
                                }
                            });
                        });
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error!', 'Could not connect to the server.', 'error');
                }
            });
        }
    })
}
</script>

<?php include 'includes/footer.php'; ?>
