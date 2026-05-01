<?php 
session_start();
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
include 'includes/header.php';
require_once 'config/db.php';

$user_id = $_SESSION['user_id'];
$bookings = array();
$has_error = false;
$error_message = '';

// Check if bookings table exists and fetch data with selected quotation info
try {
    $query = "SELECT b.*, 
                     q.provider_name as selected_provider, 
                     q.quoted_price as selected_price,
                     q.services_included as selected_services,
                     (SELECT COUNT(*) FROM quotations WHERE booking_id = b.id) as quotation_count
              FROM bookings b
              LEFT JOIN quotations q ON b.id = q.booking_id AND q.is_selected = 1
              WHERE b.user_id = ? 
              ORDER BY b.created_at DESC";
              
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while($row = $result->fetch_assoc()) {
            $bookings[] = $row;
        }
        $stmt->close();
    } else {
        $has_error = true;
        $error_message = "Database configuration issue. Please ensure all tables exist.";
    }
} catch (Exception $e) {
    $has_error = true;
    $error_message = "Database error: " . $e->getMessage();
}
?>

<div class="bookings-container">
    <div class="page-header">
        <h1>My Bookings</h1>
        <p>Track your event planning progress and manage your bookings</p>
    </div>
    
    <?php if($has_error): ?>
        <div class="error-card">
            <div class="error-icon">⚠️</div>
            <h3>Something went wrong</h3>
            <p><?php echo htmlspecialchars($error_message); ?></p>
            <a href="index.php" class="btn-primary">Return Home</a>
        </div>
    <?php elseif(count($bookings) > 0): ?>
        <div class="bookings-list">
            <?php foreach($bookings as $booking): 
                $status = $booking['status'];
                $is_paid = (isset($booking['payment_status']) && $booking['payment_status'] === 'Paid');
                $is_confirmed = ($status === 'Confirmed' || $status === 'Completed');
                $has_quotation = (isset($booking['selected_provider']) && !empty($booking['selected_provider']));
                
                // Determine step for progress tracker
                $current_step = 1; // Pending
                if($is_confirmed) $current_step = 2; // Confirmed
                if($has_quotation) $current_step = 3; // Quotation Picked
                if($is_paid) $current_step = 4; // Paid
                if($status === 'Completed') $current_step = 5; // Completed
            ?>
                <div class="premium-booking-card">
                    <div class="card-side-info">
                        <div class="booking-id">#BK-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></div>
                        <div class="status-indicator">
                            <span class="status-dot dot-<?php echo strtolower($status); ?>"></span>
                            <span class="status-name"><?php echo htmlspecialchars($status); ?></span>
                        </div>
                    </div>
                    
                    <div class="card-main-content">
                        <div class="content-header">
                            <div class="event-title-group">
                                <h2><?php echo htmlspecialchars($booking['event_type']); ?></h2>
                                <div class="event-meta">
                                    <span><i class="icon">📅</i> <?php echo date('F j, Y', strtotime($booking['event_date'])); ?></span>
                                    <span><i class="icon">🕒</i> <?php echo date('g:i A', strtotime($booking['event_time'])); ?></span>
                                    <span><i class="icon">📍</i> <?php echo htmlspecialchars($booking['location']); ?></span>
                                </div>
                            </div>
                            <div class="confirmation-badge <?php echo $is_confirmed ? 'confirmed' : 'waiting'; ?>">
                                <?php echo $is_confirmed ? '✅ Confirmed by Admin' : '⏳ Awaiting Confirmation'; ?>
                            </div>
                        </div>

                        <!-- Progress Tracker -->
                        <div class="progress-tracker">
                            <div class="step <?php echo $current_step >= 1 ? 'active' : ''; ?>">
                                <div class="step-circle">1</div>
                                <div class="step-label">Booked</div>
                            </div>
                            <div class="step-line <?php echo $current_step >= 2 ? 'active' : ''; ?>"></div>
                            <div class="step <?php echo $current_step >= 2 ? 'active' : ''; ?>">
                                <div class="step-circle">2</div>
                                <div class="step-label">Confirmed</div>
                            </div>
                            <div class="step-line <?php echo $current_step >= 3 ? 'active' : ''; ?>"></div>
                            <div class="step <?php echo $current_step >= 3 ? 'active' : ''; ?>">
                                <div class="step-circle">3</div>
                                <div class="step-label">Package Info</div>
                            </div>
                            <div class="step-line <?php echo $current_step >= 4 ? 'active' : ''; ?>"></div>
                            <div class="step <?php echo $current_step >= 4 ? 'active' : ''; ?>">
                                <div class="step-circle">4</div>
                                <div class="step-label">Payment</div>
                            </div>
                        </div>

                        <div class="card-grid">
                            <div class="info-group">
                                <label>Guest Count</label>
                                <p><?php echo number_format($booking['number_of_guests']); ?> Guests</p>
                            </div>
                            <div class="info-group">
                                <label>Initial Budget</label>
                                <p>₹<?php echo number_format($booking['budget']); ?></p>
                            </div>
                            <div class="info-group">
                                <label>Payment Status</label>
                                <p class="<?php echo $is_paid ? 'text-success' : 'text-warning'; ?>">
                                    <?php echo $is_paid ? 'Paid' : 'Pending'; ?>
                                </p>
                            </div>
                        </div>

                        <!-- Quotation/Package Section -->
                        <div class="quotation-summary-card">
                            <?php if($has_quotation): ?>
                                <div class="selected-package">
                                    <div class="package-header">
                                        <h4><i class="icon">💼</i> Selected Package</h4>
                                        <span class="package-price">₹<?php echo number_format($booking['selected_price']); ?></span>
                                    </div>
                                    <p class="provider-info">Provider: <strong><?php echo htmlspecialchars($booking['selected_provider']); ?></strong></p>
                                    <div class="services-list">
                                        <?php 
                                            $services = explode("\n", $booking['selected_services']);
                                            foreach(array_slice($services, 0, 3) as $service): if(empty(trim($service))) continue;
                                        ?>
                                            <span class="service-pill"><?php echo htmlspecialchars($service); ?></span>
                                        <?php endforeach; ?>
                                        <?php if(count($services) > 3): ?>
                                            <span class="service-pill">+ more</span>
                                        <?php endif; ?>
                                    </div>
                                    <a href="view_quotations.php?booking_id=<?php echo $booking['id']; ?>" class="action-link">View Full Details</a>
                                </div>
                            <?php else: ?>
                                <div class="no-package">
                                    <p>Quotations received: <strong><?php echo $booking['quotation_count']; ?></strong></p>
                                    <?php if($booking['quotation_count'] > 0): ?>
                                        <a href="view_quotations.php?booking_id=<?php echo $booking['id']; ?>" class="btn-action">Pick a Package</a>
                                    <?php else: ?>
                                        <span class="status-note">Awaiting admin to add quotations...</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Bottom Actions -->
                        <div class="card-footer">
                            <div class="booked-date">Booked on <?php echo date('M d, Y', strtotime($booking['created_at'])); ?></div>
                            <div class="footer-btns">
                                <?php 
                                    // Check if already reviewed (with error handling for first run)
                                    $has_reviewed = false;
                                    try {
                                        $rev_stmt = $conn->prepare("SELECT id FROM reviews WHERE booking_id = ?");
                                        if ($rev_stmt) {
                                            $rev_stmt->bind_param("i", $booking['id']);
                                            $rev_stmt->execute();
                                            $has_reviewed = $rev_stmt->get_result()->num_rows > 0;
                                            $rev_stmt->close();
                                        }
                                    } catch (Exception $e) { $has_reviewed = false; }
                                ?>

                                <?php 
                                    $event_date = strtotime($booking['event_date']);
                                    $current_date = time();
                                    $can_review = ($event_date <= $current_date);
                                ?>

                                <?php if(!$has_reviewed && ($status === 'Completed' || $is_paid) && $can_review): ?>
                                    <a href="javascript:void(0)" class="btn-review" onclick="openReviewModal(<?php echo $booking['id']; ?>, '<?php echo htmlspecialchars($booking['event_type']); ?>')">⭐ Rate & Review</a>
                                <?php elseif($has_reviewed): ?>
                                    <span class="reviewed-badge">✅ Reviewed</span>
                                <?php elseif(!$can_review && ($status === 'Completed' || $is_paid)): ?>
                                    <span class="status-note" style="margin-left: 10px;">Review available after event</span>
                                <?php endif; ?>

                                <?php if($status !== 'Cancelled' && !$is_paid && $is_confirmed && $has_quotation): ?>
                                    <a href="payment.php?booking_id=<?php echo $booking['id']; ?>" class="btn-pay">Pay Now</a>
                                <?php endif; ?>
                                <a href="contact.php" class="btn-ghost">Need Help?</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state-modern">
            <div class="empty-icon-wrap">
                <div class="calendar-icon">
                    <div class="cal-plus">+</div>
                </div>
            </div>
            <h2>Start Your Journey</h2>
            <p>You haven't made any event bookings yet. Let's plan something extraordinary together!</p>
            <a href="book_event.php" class="btn-launch">Book Your First Event</a>
        </div>
    <?php endif; ?>
</div>

<script>
function openReviewModal(bookingId, eventType) {
    Swal.fire({
        title: 'Rate your ' + eventType,
        html: `
            <div class="rating-stars" style="font-size: 2rem; margin-bottom: 1rem; cursor: pointer;">
                <span class="star" data-value="1">☆</span>
                <span class="star" data-value="2">☆</span>
                <span class="star" data-value="3">☆</span>
                <span class="star" data-value="4">☆</span>
                <span class="star" data-value="5">☆</span>
            </div>
            <textarea id="review-text" class="swal2-textarea" placeholder="Share your experience..." style="margin-top: 5px;"></textarea>
            <input type="hidden" id="rating-value" value="0">
        `,
        showCancelButton: true,
        confirmButtonText: 'Submit Review',
        preConfirm: () => {
            const rating = document.getElementById('rating-value').value;
            const reviewText = document.getElementById('review-text').value;
            if (rating === "0") {
                Swal.showValidationMessage('Please select a rating!');
                return false;
            }
            return { rating: rating, reviewText: reviewText };
        },
        didOpen: () => {
            const stars = document.querySelectorAll('.star');
            const ratingInput = document.getElementById('rating-value');
            stars.forEach(star => {
                star.addEventListener('click', function() {
                    const value = this.getAttribute('data-value');
                    ratingInput.value = value;
                    stars.forEach(s => {
                        if(s.getAttribute('data-value') <= value) {
                            s.innerHTML = '★';
                            s.style.color = '#ffa502';
                        } else {
                            s.innerHTML = '☆';
                            s.style.color = 'inherit';
                        }
                    });
                });
            });
        }
    }).then((result) => {
        if (result.isConfirmed) {
            submitReview(bookingId, result.value.rating, result.value.reviewText);
        }
    });
}

function submitReview(bookingId, rating, reviewText) {
    $.ajax({
        url: 'processors/process_review.php',
        type: 'POST',
        data: {
            booking_id: bookingId,
            rating: rating,
            review_text: reviewText
        },
        success: function(response) {
            if (response.status === 'success') {
                Swal.fire('Success!', response.message, 'success').then(() => {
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
}
</script>

<style>
:root {
    --primary-gradient: linear-gradient(135deg, #7b2cbf, #9d4edd);
    --secondary-gradient: linear-gradient(135deg, #240046, #3c096c);
    --success-color: #2ed573;
    --warning-color: #ffa502;
    --glass-white: rgba(255, 255, 255, 0.05);
    --glass-border: rgba(255, 255, 255, 0.1);
}

.btn-review {
    background: transparent;
    border: 1px solid #ffa502;
    color: #ffa502;
    text-decoration: none;
    padding: 0.7rem 1.5rem;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
    transition: 0.3s;
}

.btn-review:hover {
    background: rgba(255, 165, 2, 0.1);
    transform: scale(1.05);
}

.reviewed-badge {
    background: rgba(255, 255, 255, 0.05);
    color: rgba(255,255,255,0.4);
    padding: 0.7rem 1.5rem;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 600;
}

.bookings-container {
    max-width: 1100px;
    margin: 2rem auto;
    padding: 0 1rem;
    animation: fadeIn 0.8s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.page-header {
    text-align: center;
    margin-bottom: 3rem;
}

.page-header h1 {
    font-size: 2.5rem;
    background: linear-gradient(to right, #fff, #9d4edd);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 0.5rem;
}

.page-header p {
    color: rgba(255,255,255,0.6);
    font-size: 1.1rem;
}

.bookings-list {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.premium-booking-card {
    display: grid;
    grid-template-columns: 80px 1fr;
    background: var(--glass-white);
    border: 1px solid var(--glass-border);
    border-radius: 20px;
    overflow: hidden;
    backdrop-filter: blur(15px);
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
}

.premium-booking-card:hover {
    transform: translateX(10px);
    border-color: rgba(157, 78, 221, 0.4);
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
}

.card-side-info {
    background: rgba(0,0,0,0.2);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    gap: 2rem;
    writing-mode: vertical-rl;
    transform: rotate(180deg);
}

.booking-id {
    font-family: 'Courier New', monospace;
    font-weight: bold;
    color: rgba(255,255,255,0.3);
    font-size: 0.9rem;
}

.status-indicator {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.status-name {
    font-weight: 800;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 2px;
}

.status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.dot-pending { background: var(--warning-color); box-shadow: 0 0 10px var(--warning-color); }
.dot-confirmed { background: var(--success-color); box-shadow: 0 0 10px var(--success-color); }
.dot-completed { background: #1e90ff; box-shadow: 0 0 10px #1e90ff; }

.card-main-content {
    padding: 2rem;
}

.content-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 2rem;
}

.event-title-group h2 {
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
    color: #fff;
}

.event-meta {
    display: flex;
    gap: 1.5rem;
    color: rgba(255,255,255,0.5);
    font-size: 0.9rem;
}

.confirmation-badge {
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-size: 0.85rem;
    font-weight: 600;
}

.confirmation-badge.confirmed {
    background: rgba(46, 213, 115, 0.15);
    color: var(--success-color);
    border: 1px solid rgba(46, 213, 115, 0.3);
}

.confirmation-badge.waiting {
    background: rgba(255, 165, 2, 0.15);
    color: var(--warning-color);
    border: 1px solid rgba(255, 165, 2, 0.3);
}

/* Progress Tracker */
.progress-tracker {
    display: flex;
    align-items: center;
    margin-bottom: 2.5rem;
    padding: 0 1rem;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
    position: relative;
    z-index: 1;
}

.step-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #1a1a1a;
    border: 2px solid rgba(255,255,255,0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    font-weight: bold;
    color: rgba(255,255,255,0.3);
    transition: all 0.3s;
}

.step.active .step-circle {
    background: var(--primary-gradient);
    border-color: transparent;
    color: #fff;
    box-shadow: 0 0 15px rgba(157, 78, 221, 0.4);
}

.step-label {
    font-size: 0.75rem;
    color: rgba(255,255,255,0.4);
    font-weight: 600;
    white-space: nowrap;
}

.step.active .step-label {
    color: #fff;
}

.step-line {
    flex: 1;
    height: 2px;
    background: rgba(255,255,255,0.05);
    margin: 0 0.5rem;
    margin-top: -1.5rem;
}

.step-line.active {
    background: var(--primary-gradient);
}

.card-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 2rem;
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: rgba(255,255,255,0.02);
    border-radius: 12px;
}

.info-group label {
    display: block;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: rgba(255,255,255,0.4);
    margin-bottom: 0.3rem;
}

.info-group p {
    font-weight: 600;
    font-size: 1.1rem;
}

.text-success { color: var(--success-color); }
.text-warning { color: var(--warning-color); }

/* Quotation Summary Card */
.quotation-summary-card {
    border-top: 1px solid var(--glass-border);
    padding-top: 2rem;
    margin-bottom: 2rem;
}

.selected-package {
    background: rgba(157, 78, 221, 0.08);
    border: 1px dashed rgba(157, 78, 221, 0.3);
    border-radius: 15px;
    padding: 1.5rem;
}

.package-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.package-header h4 {
    color: #9d4edd;
    font-size: 1.1rem;
}

.package-price {
    font-size: 1.4rem;
    font-weight: 800;
    color: #fff;
}

.provider-info {
    margin-bottom: 1rem;
    opacity: 0.8;
}

.services-list {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.service-pill {
    background: rgba(255,255,255,0.05);
    padding: 0.3rem 0.8rem;
    border-radius: 50px;
    font-size: 0.8rem;
    border: 1px solid var(--glass-border);
}

.action-link {
    color: #9d4edd;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
}

.no-package {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: rgba(255,255,255,0.03);
    padding: 1.2rem 1.5rem;
    border-radius: 15px;
}

.btn-action {
    background: var(--primary-gradient);
    color: #fff;
    text-decoration: none;
    padding: 0.6rem 1.2rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.9rem;
    transition: 0.3s;
}

.btn-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(157, 78, 221, 0.3);
}

.status-note {
    font-style: italic;
    color: rgba(255,255,255,0.4);
    font-size: 0.9rem;
}

.card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 1.5rem;
    border-top: 1px solid var(--glass-border);
}

.booked-date {
    font-size: 0.85rem;
    color: rgba(255,255,255,0.3);
}

.footer-btns {
    display: flex;
    gap: 1rem;
}

.btn-pay {
    background: var(--success-color);
    color: #000;
    text-decoration: none;
    padding: 0.7rem 1.5rem;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.9rem;
    transition: 0.3s;
}

.btn-pay:hover {
    background: #25c065;
    transform: scale(1.05);
}

.btn-ghost {
    background: transparent;
    border: 1px solid var(--glass-border);
    color: #fff;
    text-decoration: none;
    padding: 0.7rem 1.5rem;
    border-radius: 8px;
    font-size: 0.9rem;
    transition: 0.3s;
}

.btn-ghost:hover {
    background: var(--glass-white);
}

/* Empty State Modern */
.empty-state-modern {
    background: var(--glass-white);
    border: 1px solid var(--glass-border);
    border-radius: 30px;
    padding: 5rem 2rem;
    text-align: center;
    backdrop-filter: blur(20px);
}

.empty-icon-wrap {
    margin-bottom: 2rem;
}

.calendar-icon {
    width: 100px;
    height: 100px;
    background: var(--primary-gradient);
    border-radius: 20px;
    margin: 0 auto;
    position: relative;
    box-shadow: 0 20px 40px rgba(157, 78, 221, 0.3);
}

.cal-plus {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 3rem;
    font-weight: bold;
    color: #fff;
}

.empty-state-modern h2 {
    font-size: 2rem;
    margin-bottom: 1rem;
}

.empty-state-modern p {
    color: rgba(255,255,255,0.5);
    max-width: 400px;
    margin: 0 auto 2rem;
    line-height: 1.6;
}

.btn-launch {
    display: inline-block;
    background: var(--primary-gradient);
    color: #fff;
    text-decoration: none;
    padding: 1.2rem 2.5rem;
    border-radius: 12px;
    font-weight: 800;
    font-size: 1.1rem;
    transition: 0.4s;
}

.btn-launch:hover {
    transform: scale(1.05) translateY(-5px);
    box-shadow: 0 15px 30px rgba(157, 78, 221, 0.4);
}

@media (max-width: 992px) {
    .premium-booking-card {
        grid-template-columns: 1fr;
    }
    .card-side-info {
        writing-mode: horizontal-tb;
        transform: rotate(0);
        flex-direction: row;
        justify-content: space-between;
    }
    .card-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 600px) {
    .content-header {
        flex-direction: column;
        gap: 1rem;
    }
    .card-grid {
        grid-template-columns: 1fr;
    }
    .footer-btns {
        flex-direction: column;
        width: 100%;
    }
    .footer-btns a {
        text-align: center;
    }
}
</style>

<?php 
$conn->close();
include 'includes/footer.php'; 
?>
