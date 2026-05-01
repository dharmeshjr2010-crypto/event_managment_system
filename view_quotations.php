<?php 
session_start();
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'config/db.php';

// Get booking ID from URL
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
$user_id = $_SESSION['user_id'];

// Verify this booking belongs to this user
$booking_stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
$booking_stmt->bind_param("ii", $booking_id, $user_id);
$booking_stmt->execute();
$booking_result = $booking_stmt->get_result();
$booking = $booking_result->fetch_assoc();

if(!$booking) {
    echo "<script>alert('Booking not found or access denied!'); window.location.href='my_bookings.php';</script>";
    exit();
}

// Fetch quotations for this booking
$quot_stmt = $conn->prepare("SELECT * FROM quotations WHERE booking_id = ? ORDER BY quoted_price ASC");
$quot_stmt->bind_param("i", $booking_id);
$quot_stmt->execute();
$quotations_result = $quot_stmt->get_result();
$quotations = [];
while($row = $quotations_result->fetch_assoc()) {
    $quotations[] = $row;
}

include 'includes/header.php';
?>

<div class="container" style="max-width: 1400px;">
    <div class="page-header">
        <h1>💼 Compare Quotations</h1>
        <p>Review and select the best quotation for your event</p>
    </div>

    <!-- Booking Summary -->
    <div class="booking-info-card">
        <h3>Your Booking: <?php echo htmlspecialchars($booking['event_type'] ?? 'Event'); ?></h3>
        <div class="info-row">
            <span>📅 <?php echo date('F j, Y', strtotime($booking['event_date'])); ?></span>
            <span>📍 <?php echo htmlspecialchars($booking['location'] ?? 'Location TBD'); ?></span>
            <span>👥 <?php echo number_format($booking['number_of_guests'] ?? 0); ?> guests</span>
            <span>💰 Budget: ₹<?php echo number_format($booking['budget'] ?? 0, 2); ?></span>
        </div>
    </div>

    <?php if(count($quotations) > 0): ?>
        <!-- Quotations Comparison -->
        <div class="quotations-comparison">
            <h3 style="color: var(--primary-color); margin-bottom: 1.5rem; text-align: center;">
                Available Quotations (<?php echo count($quotations); ?>)
            </h3>
            
            <div class="quotations-grid">
                <?php foreach($quotations as $index => $quot): ?>
                <div class="quotation-card <?php echo $quot['is_selected'] ? 'selected-card' : ''; ?>" data-quotation-id="<?php echo $quot['id']; ?>">
                    <?php if($quot['is_selected']): ?>
                        <div class="selected-ribbon">✓ Selected</div>
                    <?php endif; ?>
                    
                    <?php if($index == 0): ?>
                        <div class="best-price-badge">Best Price</div>
                    <?php endif; ?>

                    <!-- Provider Header -->
                    <div class="provider-header">
                        <h4><?php echo htmlspecialchars($quot['provider_name']); ?></h4>
                        <div class="rating-display">
                            <?php 
                            $full_stars = floor($quot['rating']);
                            $half_star = ($quot['rating'] - $full_stars) >= 0.5;
                            for($i = 0; $i < $full_stars; $i++) echo '⭐';
                            if($half_star) echo '⭐';
                            ?>
                            <span class="rating-value"><?php echo $quot['rating']; ?></span>
                            <span class="reviews-count">(<?php echo $quot['reviews_count']; ?> reviews)</span>
                        </div>
                    </div>

                    <!-- Price Section -->
                    <div class="price-section">
                        <div class="price-label">Total Price</div>
                        <div class="price-value">₹<?php echo number_format($quot['quoted_price'], 2); ?></div>
                        <?php if($quot['quoted_price'] <= $booking['budget']): ?>
                            <span class="within-budget">✓ Within Budget</span>
                        <?php else: ?>
                            <span class="above-budget">⚠ Above Budget</span>
                        <?php endif; ?>
                    </div>

                    <!-- Contact Info -->
                    <div class="contact-info">
                        <div class="contact-item">
                            <span class="contact-icon">✉️</span>
                            <span><?php echo htmlspecialchars($quot['provider_email']); ?></span>
                        </div>
                        <?php if(!empty($quot['provider_phone'])): ?>
                        <div class="contact-item">
                            <span class="contact-icon">📞</span>
                            <span><?php echo htmlspecialchars($quot['provider_phone']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if($quot['delivery_days']): ?>
                        <div class="contact-item">
                            <span class="contact-icon">⏱️</span>
                            <span><?php echo $quot['delivery_days']; ?> days delivery</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Services Included -->
                    <div class="services-section">
                        <h5>Services Included</h5>
                        <p><?php echo nl2br(htmlspecialchars($quot['services_included'])); ?></p>
                    </div>

                    <!-- Terms & Conditions -->
                    <?php if(!empty($quot['terms_conditions'])): ?>
                    <div class="terms-section">
                        <h5>Terms & Conditions</h5>
                        <p><?php echo nl2br(htmlspecialchars($quot['terms_conditions'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Action Button -->
                    <div class="card-actions">
                        <?php if($quot['is_selected']): ?>
                            <button class="btn btn-selected" disabled>✓ Selected</button>
                        <?php else: ?>
                            <button class="btn btn-register select-quotation-btn" data-quotation-id="<?php echo $quot['id']; ?>" data-booking-id="<?php echo $booking_id; ?>">
                                Select This Quotation
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon">📋</div>
            <h3>No Quotations Yet</h3>
            <p>Our team is working on getting quotations from service providers. You'll be notified once they're available.</p>
            <a href="my_bookings.php" class="btn btn-register" style="margin-top: 1.5rem;">Back to My Bookings</a>
        </div>
    <?php endif; ?>
</div>

<style>
.page-header {
    text-align: center;
    margin-bottom: 2rem;
}

.page-header h1 {
    font-size: 2.5rem;
    background: -webkit-linear-gradient(45deg, var(--primary-color), var(--secondary-color));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 0.5rem;
}

.booking-info-card {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    padding: 1.5rem;
    border-radius: 12px;
    color: white;
    margin-bottom: 3rem;
    text-align: center;
}

.booking-info-card h3 {
    margin: 0 0 1rem 0;
    font-size: 1.5rem;
}

.info-row {
    display: flex;
    justify-content: center;
    gap: 2rem;
    flex-wrap: wrap;
    font-size: 0.95rem;
}

.quotations-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
    gap: 2rem;
}

.quotation-card {
    background: var(--glass-bg);
    border: 2px solid var(--glass-border);
    border-radius: 15px;
    padding: 0;
    backdrop-filter: blur(10px);
    box-shadow: 0 8px 32px var(--shadow-color);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.quotation-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 40px var(--shadow-color);
    border-color: var(--primary-color);
}

.selected-card {
    border-color: #28a745;
    border-width: 3px;
}

.selected-ribbon {
    position: absolute;
    top: 15px;
    right: -35px;
    background: #28a745;
    color: white;
    padding: 0.4rem 3rem;
    transform: rotate(45deg);
    font-weight: bold;
    font-size: 0.85rem;
    z-index: 10;
}

.best-price-badge {
    position: absolute;
    top: 15px;
    left: 15px;
    background: #ffc107;
    color: #000;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-weight: bold;
    font-size: 0.8rem;
    z-index: 10;
}

.provider-header {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    padding: 1.5rem;
    color: white;
}

.provider-header h4 {
    margin: 0 0 0.5rem 0;
    font-size: 1.3rem;
}

.rating-display {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
}

.rating-value {
    font-weight: bold;
    font-size: 1.1rem;
}

.reviews-count {
    opacity: 0.9;
}

.price-section {
    padding: 1.5rem;
    text-align: center;
    border-bottom: 1px solid var(--glass-border);
}

.price-label {
    font-size: 0.9rem;
    color: var(--text-color);
    opacity: 0.7;
    margin-bottom: 0.5rem;
}

.price-value {
    font-size: 2rem;
    font-weight: bold;
    color: var(--primary-color);
    margin-bottom: 0.5rem;
}

.within-budget {
    background: #d4edda;
    color: #155724;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.85rem;
    font-weight: 600;
}

.above-budget {
    background: #fff3cd;
    color: #856404;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.85rem;
    font-weight: 600;
}

.contact-info {
    padding: 1.5rem;
    border-bottom: 1px solid var(--glass-border);
    display: flex;
    flex-direction: column;
    gap: 0.8rem;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    font-size: 0.9rem;
    color: var(--text-color);
}

.contact-icon {
    font-size: 1.2rem;
}

.services-section, .terms-section {
    padding: 1.5rem;
    border-bottom: 1px solid var(--glass-border);
}

.services-section h5, .terms-section h5 {
    color: var(--primary-color);
    margin: 0 0 0.8rem 0;
    font-size: 1rem;
}

.services-section p, .terms-section p {
    color: var(--text-color);
    line-height: 1.6;
    margin: 0;
    font-size: 0.9rem;
}

.card-actions {
    padding: 1.5rem;
}

.card-actions .btn {
    width: 100%;
    padding: 1rem;
    font-size: 1rem;
    font-weight: bold;
    text-align: center;
    border: none;
    cursor: pointer;
    border-radius: 8px;
}

.btn-selected {
    background: #28a745;
    color: white;
    cursor: not-allowed;
    opacity: 0.8;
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
    line-height: 1.6;
}

@media (max-width: 1024px) {
    .quotations-grid {
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    }
}

@media (max-width: 768px) {
    .quotations-grid {
        grid-template-columns: 1fr;
    }
    
    .info-row {
        flex-direction: column;
        gap: 0.5rem;
    }
}
</style>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    $('.select-quotation-btn').on('click', function() {
        const btn = $(this);
        const quotationId = btn.data('quotation-id');
        const bookingId = btn.data('booking-id');

        Swal.fire({
            title: 'Select This Quotation?',
            text: 'Are you sure you want to proceed with this service provider?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#7b2cbf',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Select This',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if(result.isConfirmed) {
                btn.text('Selecting...').prop('disabled', true);

                $.ajax({
                    url: 'select_quotation.php',
                    type: 'POST',
                    data: {
                        quotation_id: quotationId,
                        booking_id: bookingId
                    },
                    dataType: 'json',
                    success: function(response) {
                        if(response.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Quotation Selected!',
                                text: response.message,
                                timer: 2500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Selection Failed',
                                text: response.message
                            });
                            btn.text('Select This Quotation').prop('disabled', false);
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Unable to select quotation. Please try again.'
                        });
                        btn.text('Select This Quotation').prop('disabled', false);
                    }
                });
            }
        });
    });
});
</script>

<?php 
$conn->close();
include 'includes/footer.php'; 
?>


