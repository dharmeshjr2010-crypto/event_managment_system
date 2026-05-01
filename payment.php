<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'config/db.php';

$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
$user_id = $_SESSION['user_id'];
$amount_to_pay = 0.00;

// Verify booking
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if(!$booking) {
    echo "<script>alert('Booking not found or access denied!'); window.location.href='my_bookings.php';</script>";
    exit();
}

$is_confirmed = ($booking['status'] === 'Confirmed' || $booking['status'] === 'Completed');
if(!$is_confirmed) {
    echo "<script>alert('Payment is only available for confirmed bookings. Please wait for admin confirmation.'); window.location.href='my_bookings.php';</script>";
    exit();
}

if($booking['payment_status'] === 'Paid') {
    echo "<script>alert('Payment has already been completed for this booking.'); window.location.href='my_bookings.php';</script>";
    exit();
}

// Get the payment amount from the selected quotation, or fallback to budget
$stmt = $conn->prepare("SELECT quoted_price FROM quotations WHERE booking_id = ? AND is_selected = 1");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$quot_result = $stmt->get_result();

if($quot_result->num_rows > 0) {
    $quotation = $quot_result->fetch_assoc();
    $amount_to_pay = $quotation['quoted_price'];
} else {
    echo "<script>alert('Please select a quotation package before proceeding to payment.'); window.location.href='view_quotations.php?booking_id=$booking_id';</script>";
    exit();
}

// Handle POST request
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method']; // Card or UPI
    $transaction_id = 'TXN' . strtoupper(uniqid()); // Generate dummy transaction ID
    
    // Begin transaction
    $conn->begin_transaction();
    try {
        // Insert payment record
        $stmt = $conn->prepare("INSERT INTO payments (booking_id, transaction_id, amount, payment_method, payment_status) VALUES (?, ?, ?, ?, 'Success')");
        $stmt->bind_param("isds", $booking_id, $transaction_id, $amount_to_pay, $payment_method);
        $stmt->execute();
        
        // Update booking payment status
        $stmt = $conn->prepare("UPDATE bookings SET payment_status = 'Paid' WHERE id = ?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        
        $conn->commit();
        $_SESSION['success'] = "Payment successful! Transaction ID: $transaction_id";
        header('Location: my_bookings.php');
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = "Payment failed. Please try again.";
    }
}

include 'includes/header.php';
?>

<div class="container" style="max-width: 600px; margin: 40px auto;">
    <div class="payment-card">
        <h2 class="payment-title">Complete Your Payment</h2>
        
        <?php if(isset($error_message)): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="booking-summary">
            <h3>Booking Summary</h3>
            <div class="summary-details">
                <div class="detail-row">
                    <span>Event Type:</span>
                    <strong><?php echo htmlspecialchars($booking['event_type']); ?></strong>
                </div>
                <div class="detail-row">
                    <span>Date:</span>
                    <strong><?php echo date('F j, Y', strtotime($booking['event_date'])); ?></strong>
                </div>
                <div class="detail-row total-row">
                    <span>Amount to Pay:</span>
                    <strong>₹<?php echo number_format($amount_to_pay, 2); ?></strong>
                </div>
            </div>
        </div>

        <form method="POST" action="" class="payment-form">
            <div class="form-group">
                <label>Select Payment Method</label>
                <div class="payment-methods">
                    <label class="method-option">
                        <input type="radio" name="payment_method" value="Card" checked>
                        <span class="method-content">
                            <span class="icon">💳</span> Credit/Debit Card
                        </span>
                    </label>
                    <label class="method-option">
                        <input type="radio" name="payment_method" value="UPI">
                        <span class="method-content">
                            <span class="icon">📱</span> UPI / Wallet
                        </span>
                    </label>
                </div>
            </div>

            <!-- Fake Card Details (Only visible if Card is selected) -->
            <div id="card-details" class="payment-details-section">
                <div class="form-group">
                    <label>Card Number</label>
                    <input type="text" name="card_number" class="form-control" placeholder="1234 5678 9101 1121">
                </div>
                <div style="display: flex; gap: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label>Expiry Date</label>
                        <input type="text" name="expiry_date" class="form-control" placeholder="MM/YY">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>CVV</label>
                        <input type="password" name="cvv" class="form-control" placeholder="123">
                    </div>
                </div>
                <div class="form-group">
                    <label>Name on Card</label>
                    <input type="text" name="card_name" class="form-control" placeholder="John Doe">
                </div>
            </div>

            <!-- Fake UPI Details (Only visible if UPI is selected) -->
            <div id="upi-details" class="payment-details-section" style="display: none;">
                <div class="form-group">
                    <label>UPI ID</label>
                    <input type="text" name="upi_id" id="upi-input" class="form-control" placeholder="username@upi">
                </div>
            </div>

            <button type="submit" class="btn btn-register btn-pay">
                Pay ₹<?php echo number_format($amount_to_pay, 2); ?>
            </button>
        </form>
    </div>
</div>

<style>
.payment-card {
    background: var(--glass-bg);
    border: 1px solid var(--glass-border);
    backdrop-filter: blur(10px);
    border-radius: 15px;
    padding: 2.5rem;
    box-shadow: 0 10px 30px var(--shadow-color);
}

.payment-title {
    text-align: center;
    color: var(--primary-color);
    margin-bottom: 2rem;
    font-size: 1.8rem;
    font-weight: 700;
}

.booking-summary {
    background: rgba(0,0,0,0.05);
    padding: 1.5rem;
    border-radius: 10px;
    margin-bottom: 2rem;
}

.dark-theme .booking-summary {
    background: rgba(255,255,255,0.05);
}

.booking-summary h3 {
    margin-top: 0;
    margin-bottom: 1rem;
    font-size: 1.2rem;
    color: var(--text-color);
    border-bottom: 1px solid var(--glass-border);
    padding-bottom: 0.5rem;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.8rem;
    color: var(--text-color);
}

.total-row {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px dashed var(--glass-border);
    font-size: 1.2rem;
    color: var(--primary-color);
}

.payment-methods {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.method-option {
    flex: 1;
    cursor: pointer;
}

.method-option input {
    display: none;
}

.method-content {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 1rem;
    border: 2px solid var(--glass-border);
    border-radius: 10px;
    font-weight: bold;
    color: var(--text-color);
    transition: all 0.3s;
}

.method-option input:checked + .method-content {
    border-color: var(--primary-color);
    background: rgba(123, 44, 191, 0.1);
}

.payment-details-section {
    animation: fadeIn 0.3s ease-in-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.btn-pay {
    width: 100%;
    margin-top: 1.5rem;
    padding: 1rem;
    font-size: 1.1rem;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.error-msg {
    background: #ffcdd2;
    color: #c62828;
    padding: 10px;
    border-radius: 5px;
    margin-bottom: 20px;
    text-align: center;
}

/* jQuery Validation Styles */
label.error {
    color: #ff4757;
    font-size: 0.85rem;
    display: block;
    margin-top: 5px;
    padding-left: 5px;
}

input.error {
    border-color: #ff4757 !important;
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>
<script>
$(document).ready(function() {
    const cardSection = $('#card-details');
    const upiSection = $('#upi-details');

    $('input[name="payment_method"]').change(function() {
        if (this.value === 'Card') {
            cardSection.fadeIn();
            upiSection.hide();
        } else {
            cardSection.hide();
            upiSection.fadeIn();
        }
        // Clear validation when switching
        $(".payment-form").validate().resetForm();
    });

    // Custom Method for Card Number (Dummy check)
    $.validator.addMethod("cardNumber", function(value, element) {
        return this.optional(element) || /^\d{4}\s?\d{4}\s?\d{4}\s?\d{4}$/.test(value);
    }, "Please enter a valid 16-digit card number.");

    // Custom Method for Expiry Date
    $.validator.addMethod("expiryDate", function(value, element) {
        return this.optional(element) || /^(0[1-9]|1[0-2])\/?([0-9]{2})$/.test(value);
    }, "Please enter a valid expiry date (MM/YY).");

    $(".payment-form").validate({
        rules: {
            card_number: {
                required: true,
                cardNumber: true
            },
            expiry_date: {
                required: true,
                expiryDate: true
            },
            cvv: {
                required: true,
                digits: true,
                minlength: 3,
                maxlength: 4
            },
            card_name: {
                required: true,
                minlength: 3
            },
            upi_id: {
                required: true,
                minlength: 3
            }
        },
        messages: {
            card_number: {
                required: "Please enter your card number."
            },
            expiry_date: {
                required: "Please enter the expiry date."
            },
            cvv: {
                required: "Required",
                digits: "Only numbers allowed",
                minlength: "Too short",
                maxlength: "Too long"
            },
            card_name: {
                required: "Please enter the name exactly as on card."
            },
            upi_id: {
                required: "Please enter your UPI ID."
            }
        },
        errorPlacement: function(error, element) {
            error.insertAfter(element);
        },
        submitHandler: function(form) {
            form.submit();
        }
    });
});
</script>


<?php 
$conn->close();
include 'includes/footer.php'; 
?>


