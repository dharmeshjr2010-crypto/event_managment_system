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

// Get booking ID from URL
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

// Fetch booking details
$booking_stmt = $conn->prepare("SELECT b.*, u.name as user_name FROM bookings b JOIN users u ON b.user_id = u.id WHERE b.id = ?");
$booking_stmt->bind_param("i", $booking_id);
$booking_stmt->execute();
$booking_result = $booking_stmt->get_result();
$booking = $booking_result->fetch_assoc();

if(!$booking) {
    echo "<script>alert('Booking not found!'); window.location.href='admin_bookings.php';</script>";
    exit();
}

// Fetch existing quotations for this booking
$quot_stmt = $conn->prepare("SELECT * FROM quotations WHERE booking_id = ? ORDER BY created_at DESC");
$quot_stmt->bind_param("i", $booking_id);
$quot_stmt->execute();
$existing_quotations = $quot_stmt->get_result();

$form_page = true;
include 'includes/header.php';
?>

<div class="container" style="max-width: 1000px;">
    <div class="page-header">
        <h1>📋 Add Quotations</h1>
        <p>Provide quotations from different service providers for this booking</p>
    </div>

    <?php 
    $status_class = strtolower($booking['status']);
    $status_icon = '🕒';
    if ($status_class === 'confirmed') $status_icon = '✅';
    if ($status_class === 'completed') $status_icon = '🏁';
    if ($status_class === 'cancelled') $status_icon = '❌';
    ?>
    <div class="status-banner status-<?php echo $status_class; ?>" style="margin-bottom: 2rem; padding: 1.2rem; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); border-left: 5px solid var(--primary-color); display: flex; align-items: center; gap: 15px;">
        <span style="font-size: 2rem;"><?php echo $status_icon; ?></span>
        <div>
            <span style="font-weight: bold; text-transform: uppercase; font-size: 0.75rem; opacity: 0.6; display: block; letter-spacing: 1px;">Current Booking Status</span>
            <span style="font-size: 1.25rem; font-weight: 700; color: var(--text-color);"><?php echo htmlspecialchars($booking['status']); ?></span>
        </div>
        <?php if($booking['status'] !== 'Pending'): ?>
            <div style="margin-left: auto; background: rgba(123, 44, 191, 0.2); padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.85rem; color: #d4a5ff;">
                ✨ You can still add more options regardless of status
            </div>
        <?php endif; ?>
    </div>

    <!-- Booking Summary -->
    <div class="booking-summary-card">
        <h3>Booking Details</h3>
        <div class="summary-grid">
            <div class="summary-item">
                <span class="summary-label">Customer:</span>
                <span class="summary-value"><?php echo htmlspecialchars($booking['user_name']); ?></span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Event Type:</span>
                <span class="summary-value"><?php echo htmlspecialchars($booking['event_type'] ?? 'N/A'); ?></span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Date:</span>
                <span class="summary-value"><?php echo date('M j, Y', strtotime($booking['event_date'])); ?></span>
            </div>
            <div class="summary-item">
                <span class="summary-label">Budget:</span>
                <span class="summary-value">₹<?php echo number_format($booking['budget'] ?? 0, 2); ?></span>
            </div>
        </div>
    </div>

    <!-- Existing Quotations -->
    <?php if($existing_quotations->num_rows > 0): ?>
    <div class="existing-quotations">
        <h3>Existing Quotations (<?php echo $existing_quotations->num_rows; ?>)</h3>
        <div class="quotations-list">
            <?php while($quot = $existing_quotations->fetch_assoc()): ?>
            <div class="quotation-item">
                <div class="quot-header">
                    <strong><?php echo htmlspecialchars($quot['provider_name']); ?></strong>
                    <span class="quot-price">₹<?php echo number_format($quot['quoted_price'], 2); ?></span>
                </div>
                <div class="quot-details">
                    <span>⭐ <?php echo $quot['rating']; ?> (<?php echo $quot['reviews_count']; ?> reviews)</span>
                    <span>📞 <?php echo htmlspecialchars($quot['provider_phone']); ?></span>
                    <?php if($quot['is_selected']): ?>
                        <span class="selected-badge">✓ Selected by User</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Add New Quotation Form -->
    <div class="quotation-form-container">
        <h3>Add New Quotation</h3>
        <form id="quotationForm" action="processors/process_add_quotation.php" method="POST">
            <input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>">
            
            <div class="form-section">
                <h4>Service Provider Information</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label for="provider_name">Provider Name <span class="required">*</span></label>
                        <input type="text" id="provider_name" name="provider_name" class="form-control"
                               data-validation="required" data-min-length="3" placeholder="e.g., ABC Events">
                        <div class="invalid-feedback" id="provider_name_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="provider_email">Email <span class="required">*</span></label>
                        <input type="email" id="provider_email" name="provider_email" class="form-control"
                               data-validation="required email" placeholder="provider@example.com">
                        <div class="invalid-feedback" id="provider_email_error"></div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="provider_phone">Phone Number</label>
                        <input type="tel" id="provider_phone" name="provider_phone" class="form-control"
                               data-validation="phone" placeholder="+91 XXXXXXXXXX">
                        <div class="invalid-feedback" id="provider_phone_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="quoted_price">Quoted Price (₹) <span class="required">*</span></label>
                        <input type="number" id="quoted_price" name="quoted_price" class="form-control"
                               min="0" step="0.01" data-validation="required number minVal" data-min-val="0"
                               placeholder="e.g., 25000">
                        <div class="invalid-feedback" id="quoted_price_error"></div>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h4>Service Details & Ratings</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label for="rating">Provider Rating (0.0 - 5.0) <span class="required">*</span></label>
                        <input type="number" id="rating" name="rating" class="form-control"
                               min="0" max="5" step="0.1" value="4.0"
                               data-validation="required minVal maxVal" data-min-val="0" data-max-val="5">
                        <div class="invalid-feedback" id="rating_error"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="reviews_count">Number of Reviews</label>
                        <input type="number" id="reviews_count" name="reviews_count" class="form-control" min="0" value="0">
                    </div>
                    
                    <div class="form-group">
                        <label for="delivery_days">Delivery Days</label>
                        <input type="number" id="delivery_days" name="delivery_days" class="form-control" min="1" placeholder="e.g., 7">
                    </div>
                </div>

                <div class="form-group">
                    <label for="services_included">Services Included <span class="required">*</span></label>
                    <textarea id="services_included" name="services_included" class="form-control" rows="4"
                              data-validation="required" data-min-length="10"
                              placeholder="List all services included in this quotation..."></textarea>
                    <div class="invalid-feedback" id="services_included_error"></div>
                </div>

                <div class="form-group">
                    <label for="terms_conditions">Terms & Conditions</label>
                    <textarea id="terms_conditions" name="terms_conditions" class="form-control" rows="3" placeholder="Any terms and conditions..."></textarea>
                </div>
            </div>

            <div class="form-actions">
                <a href="admin_bookings.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-register">Add Quotation</button>
            </div>
        </form>
    </div>
</div>

<style>
.page-header {
    text-align: center;
    margin-bottom: 2rem;
}

.page-header h1 {
    font-size: 2.2rem;
    background: -webkit-linear-gradient(45deg, var(--primary-color), var(--secondary-color));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 0.5rem;
}

.booking-summary-card {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    padding: 1.5rem;
    border-radius: 12px;
    color: white;
    margin-bottom: 2rem;
}

.booking-summary-card h3 {
    margin: 0 0 1rem 0;
    font-size: 1.3rem;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.summary-item {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
}

.summary-label {
    font-size: 0.85rem;
    opacity: 0.9;
}

.summary-value {
    font-size: 1.1rem;
    font-weight: 600;
}

.existing-quotations {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
}

.existing-quotations h3 {
    color: var(--primary-color);
    margin-bottom: 1rem;
}

.quotations-list {
    display: grid;
    gap: 1rem;
}

.quotation-item {
    background: rgba(123, 44, 191, 0.05);
    padding: 1rem;
    border-radius: 8px;
    border: 1px solid var(--glass-border);
}

.quot-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.quot-price {
    font-size: 1.2rem;
    font-weight: bold;
    color: var(--primary-color);
}

.quot-details {
    display: flex;
    gap: 1.5rem;
    font-size: 0.9rem;
    color: var(--text-color);
    opacity: 0.8;
}

.selected-badge {
    background: #28a745;
    color: white;
    padding: 0.2rem 0.6rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
}

.quotation-form-container {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    border-radius: 12px;
    padding: 2rem;
    backdrop-filter: blur(10px);
}

.quotation-form-container h3 {
    color: var(--primary-color);
    margin-bottom: 1.5rem;
}

.form-section {
    margin-bottom: 2rem;
    padding-bottom: 2rem;
    border-bottom: 1px solid var(--glass-border);
}

.form-section:last-of-type {
    border-bottom: none;
}

.form-section h4 {
    color: var(--text-color);
    margin-bottom: 1rem;
    font-size: 1.1rem;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.required {
    color: #ff4444;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
}

.btn-secondary {
    background: #6c757d;
    color: white;
    padding: 0.8rem 1.5rem;
    border-radius: 5px;
    text-decoration: none;
    border: none;
    cursor: pointer;
}

.btn-secondary:hover {
    background: #5a6268;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .summary-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    // AJAX submit — validate.js blocks submission if fields are invalid
    $("#quotationForm").on("submit", function(e) {
        e.preventDefault();
        const form = this;
        const btn = $(form).find('button[type="submit"]');
        const originalText = btn.text();
        btn.text('Adding Quotation...').prop('disabled', true);

        $.ajax({
            url: $(form).attr('action'),
            type: 'POST',
            data: $(form).serialize(),
            dataType: 'json',
            success: function(response) {
                if(response.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => { location.reload(); });
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                    btn.text(originalText).prop('disabled', false);
                }
            },
            error: function() {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Unable to add quotation. Please try again.' });
                btn.text(originalText).prop('disabled', false);
            }
        });
    });
});
</script>

<?php 
$conn->close();
include 'includes/footer.php'; 
?>


