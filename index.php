<?php 
require_once 'config/db.php';

// Fetch dynamic content
$stmt = $conn->prepare("SELECT setting_key, setting_value FROM page_settings WHERE page_name = 'index'");
$stmt->execute();
$result = $stmt->get_result();
$settings = [];
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$stmt->close();

include 'includes/header.php'; 
?>
<br><br>
<div class="hero">
    <h1><?php echo htmlspecialchars($settings['hero_title'] ?? 'Create Unforgettable Moments'); ?></h1>
    <p><?php echo nl2br(htmlspecialchars($settings['hero_desc'] ?? 'Your one-stop solution for planning, managing, and executing world-class events. From corporate conferences to intimate gatherings, we make it happen.')); ?></p><br>
    <?php if(!isset($_SESSION['user_id'])): ?>
        <br>
        <a href="login.php" class="btn btn-register" style="padding: 1rem 2rem; font-size: 1.2rem;">Get Started</a>
    <?php else: 
        // Check if admin
        $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        if($user_data && $user_data['role'] === 'admin'):
    ?>
        <a href="admin_dashboard.php" class="btn btn-register" style="padding: 1rem 2rem; font-size: 1.2rem;">Go to Dashboard</a>
    <?php else: ?>
        <a href="book_event.php" class="btn btn-register" style="padding: 1rem 2rem; font-size: 1.2rem;">Book Your Event</a>
    <?php endif; endif; ?>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; padding: 2rem 0;">
    <div class="form-container" style="margin: 0;">
        <h2><?php echo htmlspecialchars($settings['service_1_title'] ?? 'Corporate Events'); ?></h2>
        <p style font-size="2rem"><?php echo htmlspecialchars($settings['service_1_desc'] ?? 'Professional planning for meetings, conferences, and team building activities.'); ?></p>
    </div>
    <div class="form-container" style="margin: 0;">
        <h2><?php echo htmlspecialchars($settings['service_2_title'] ?? 'Weddings'); ?></h2>
        <p><?php echo htmlspecialchars($settings['service_2_desc'] ?? 'Making your special day magical with our meticulous attention to detail.'); ?></p>
    </div>
    <div class="form-container" style="margin: 0;">
        <h2><?php echo htmlspecialchars($settings['service_3_title'] ?? 'Social Gatherings'); ?></h2>
        <p><?php echo htmlspecialchars($settings['service_3_desc'] ?? 'Birthdays, anniversaries, and parties that will be the talk of the town.'); ?></p>
    </div>
</div>

<!-- Testimonials Section -->
<section class="testimonials">
    <div class="container section-header" style="text-align: center; margin-top: 4rem;">
        <h2 style="font-size: 2.5rem; margin-bottom: 1rem;">What Our Clients Say</h2>
        <p style="opacity: 0.7; max-width: 600px; margin: 0 auto 3rem;">Real experiences from people who planned their perfect events with us.</p>
    </div>

    <div class="testimonials-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; padding-bottom: 4rem;">
        <?php
        try {
            $stmt = $conn->prepare("SELECT r.*, u.name as user_name, b.event_type 
                                  FROM reviews r 
                                  JOIN users u ON r.user_id = u.id 
                                  JOIN bookings b ON r.booking_id = b.id 
                                  WHERE r.rating >= 4 
                                  ORDER BY r.created_at DESC 
                                  LIMIT 3");
            if ($stmt) {
                $stmt->execute();
                $reviews = $stmt->get_result();
                
                if ($reviews->num_rows > 0) {
                    while ($review = $reviews->fetch_assoc()) {
                        ?>
                        <div class="testimonial-card">
                            <div class="quote-icon">“</div>
                            <p class="review-text">"<?php echo htmlspecialchars($review['review_text']); ?>"</p>
                            <div class="review-meta">
                                <div class="rating-display">
                                    <?php for($i=1; $i<=5; $i++) echo ($i <= $review['rating']) ? '★' : '☆'; ?>
                                </div>
                                <h4><?php echo htmlspecialchars($review['user_name']); ?></h4>
                                <span><?php echo htmlspecialchars($review['event_type']); ?> client</span>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo "<p style='text-align:center; grid-column: 1/-1; opacity: 0.5;'>Our clients' reviews will appear here soon.</p>";
                }
                $stmt->close();
            }
        } catch (Exception $e) {
            // Table might not exist yet
            echo "<p style='text-align:center; grid-column: 1/-1; opacity: 0.5;'>Testimonials coming soon!</p>";
        }
        ?>
    </div>
</section>

<style>
.testimonial-card {
    background: var(--glass-bg, rgba(255,255,255,0.05));
    border: 1px solid var(--glass-border, rgba(255,255,255,0.1));
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2.5rem;
    position: relative;
    transition: all 0.3s ease;
}

.testimonial-card:hover {
    transform: translateY(-10px);
    border-color: #9d4edd;
}

.quote-icon {
    position: absolute;
    top: -10px;
    left: 20px;
    font-size: 5rem;
    color: #9d4edd;
    opacity: 0.3;
    font-family: serif;
}

.review-text {
    font-style: italic;
    line-height: 1.6;
    margin-bottom: 2rem;
    font-size: 1.1rem;
    position: relative;
    z-index: 1;
}

.review-meta h4 {
    margin: 0.5rem 0 0.2rem;
    color: #fff;
}

.review-meta span {
    font-size: 0.85rem;
    opacity: 0.6;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.rating-display {
    color: #ffa502;
    font-size: 1.2rem;
    margin-bottom: 0.5rem;
}
</style>

<?php include 'includes/footer.php'; ?>


