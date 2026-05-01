<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$response = array('status' => 'error', 'message' => 'Unable to update booking status.');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Unauthorized access.';
    echo json_encode($response);
    exit();
}

// Verify admin role
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($user['role'] !== 'admin') {
    $response['message'] = 'Admin privileges required.';
    echo json_encode($response);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $booking_id = intval($_POST['booking_id']);
    $new_status = trim($_POST['status']);
    
    // Validate status value
    $valid_statuses = array('Pending', 'Confirmed', 'Completed', 'Cancelled');
    if (!in_array($new_status, $valid_statuses)) {
        $response['message'] = 'Invalid status value.';
        echo json_encode($response);
        exit();
    }

    // Update booking status
    $stmt = $conn->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $new_status, $booking_id);

    if ($stmt->execute()) {
        $response['status'] = 'success';
        $response['message'] = 'Booking status updated to ' . $new_status . ' successfully!';
    } else {
        $response['message'] = 'Failed to update booking status.';
    }

    $stmt->close();
    $conn->close();
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);
?>
