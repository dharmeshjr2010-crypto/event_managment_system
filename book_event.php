<?php 
session_start();
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$form_page = true;
include 'includes/header.php'; 
?>

<div class="form-container booking-form">
    <h2>Book Your Event</h2>
    <p style="text-align: center; color: #666; margin-bottom: 1.5rem;">Fill in the details below to book your perfect event</p>
    
    <form id="bookingForm" action="process_booking.php" method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="event_type">Event Type <span style="color: red;">*</span></label>
                <select id="event_type" name="event_type" class="form-control"
                        data-validation="required select">
                    <option value="">Select Event Type</option>
                    <?php
                    // Ensure table exists (Self-healing)
                    $conn->query("CREATE TABLE IF NOT EXISTS events (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        title VARCHAR(100) NOT NULL,
                        description TEXT,
                        image_path VARCHAR(255),
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    )");
                    
                    $event_types_res = $conn->query("SELECT title FROM events ORDER BY title ASC");
                    if($event_types_res && $event_types_res->num_rows > 0):
                        while($e_row = $event_types_res->fetch_assoc()):
                    ?>
                        <option value="<?php echo htmlspecialchars($e_row['title']); ?>"><?php echo htmlspecialchars($e_row['title']); ?></option>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <option value="Wedding">Wedding</option>
                        <option value="Corporate Event">Corporate Event</option>
                        <option value="Birthday Party">Birthday Party</option>
                        <option value="Anniversary">Anniversary</option>
                    <?php endif; ?>
                </select>
                <div class="invalid-feedback" id="event_type_error"></div>
            </div>
            
            <div class="form-group">
                <label for="location">Venue/Location <span style="color: red;">*</span></label>
                <input type="text" id="location" name="location" class="form-control"
                       data-validation="required" placeholder="Enter event location">
                <div class="invalid-feedback" id="location_error"></div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="event_date">Event Date <span style="color: red;">*</span></label>
                <input type="date" id="event_date" name="event_date" class="form-control"
                       data-validation="required futureDate">
                <div class="invalid-feedback" id="event_date_error"></div>
            </div>
            
            <div class="form-group">
                <label for="event_time">Event Time <span style="color: red;">*</span></label>
                <input type="time" id="event_time" name="event_time" class="form-control"
                       data-validation="required">
                <div class="invalid-feedback" id="event_time_error"></div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="number_of_guests">Number of Guests <span style="color: red;">*</span></label>
                <input type="number" id="number_of_guests" name="number_of_guests" class="form-control"
                       min="1" max="10000" placeholder="e.g., 50"
                       data-validation="required number minVal maxVal"
                       data-min-val="1" data-max-val="10000">
                <div class="invalid-feedback" id="number_of_guests_error"></div>
            </div>
            
            <div class="form-group">
                <label for="budget">Budget (₹) <span style="color: red;">*</span></label>
                <input type="number" id="budget" name="budget" class="form-control"
                       min="1000" step="100" placeholder="e.g., 50000"
                       data-validation="required number minVal"
                       data-min-val="1000">
                <div class="invalid-feedback" id="budget_error"></div>
            </div>
        </div>

        <div class="form-group">
            <label for="special_requirements">Special Requirements (Optional)</label>
            <textarea id="special_requirements" name="special_requirements" class="form-control"
                      rows="4" placeholder="Any specific requirements or notes..."></textarea>
        </div>

        <button type="submit" class="btn btn-register" style="width: 100%; margin-top: 1rem; padding: 1rem; font-size: 1.1rem;">
            <span class="btn-text">Book Event</span>
        </button>
    </form>
</div>

<style>
.booking-form {
    max-width: 700px !important;
    padding: 2.5rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .booking-form {
        padding: 1.5rem;
    }
}

textarea.form-control {
    resize: vertical;
    font-family: inherit;
}

select.form-control {
    cursor: pointer;
}
</style>

<?php include 'includes/footer.php'; ?>


