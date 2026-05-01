<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$response = array('status' => 'error', 'message' => 'Unable to select quotation.');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'You must be logged in.';
    echo json_encode($response);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $quotation_id = intval($_POST['quotation_id']);
    $booking_id = intval($_POST['booking_id']);
    $user_id = $_SESSION['user_id'];

    // Verify the booking belongs to this user
    $verify_stmt = $conn->prepare("SELECT id FROM bookings WHERE id = ? AND user_id = ?");
    $verify_stmt->bind_param("ii", $booking_id, $user_id);
    $verify_stmt->execute();
    $verify_result = $verify_stmt->get_result();

    if($verify_result->num_rows == 0) {
        $response['message'] = 'Invalid booking or access denied.';
        echo json_encode($response);
        exit();
    }

    // Begin transaction
    $conn->begin_transaction();

    try {
        // First, unselect all quotations for this booking
        $unselect_stmt = $conn->prepare("UPDATE quotations SET is_selected = 0 WHERE booking_id = ?");
        $unselect_stmt->bind_param("i", $booking_id);
        $unselect_stmt->execute();

        // Then, select the chosen quotation
        $select_stmt = $conn->prepare("UPDATE quotations SET is_selected = 1 WHERE id = ? AND booking_id = ?");
        $select_stmt->bind_param("ii", $quotation_id, $booking_id);
        $select_stmt->execute();

        // Update booking status to Confirmed
        $update_booking = $conn->prepare("UPDATE bookings SET status = 'Confirmed' WHERE id = ?");
        $update_booking->bind_param("i", $booking_id);
        $update_booking->execute();

        // Commit transaction
        $conn->commit();

        $response['status'] = 'success';
        $response['message'] = 'Quotation selected successfully! Your booking has been confirmed.';
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        $response['message'] = 'Failed to select quotation. Please try again.';
    }

    $conn->close();
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);
?>
