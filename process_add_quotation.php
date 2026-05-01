<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

$response = array('status' => 'error', 'message' => 'Unable to add quotation.');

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
    $provider_name = trim($_POST['provider_name']);
    $provider_email = trim($_POST['provider_email']);
    $provider_phone = isset($_POST['provider_phone']) ? trim($_POST['provider_phone']) : '';
    $quoted_price = floatval($_POST['quoted_price']);
    $services_included = trim($_POST['services_included']);
    $rating = floatval($_POST['rating']);
    $reviews_count = isset($_POST['reviews_count']) ? intval($_POST['reviews_count']) : 0;
    $delivery_days = isset($_POST['delivery_days']) ? intval($_POST['delivery_days']) : null;
    $terms_conditions = isset($_POST['terms_conditions']) ? trim($_POST['terms_conditions']) : '';
    $created_by_admin = $_SESSION['user_id'];

    // Validate rating
    if ($rating < 0 || $rating > 5) {
        $response['message'] = 'Rating must be between 0 and 5.';
        echo json_encode($response);
        exit();
    }

    // Insert quotation
    $stmt = $conn->prepare("INSERT INTO quotations (booking_id, provider_name, provider_email, provider_phone, quoted_price, services_included, rating, reviews_count, delivery_days, terms_conditions, created_by_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssdsdissi", $booking_id, $provider_name, $provider_email, $provider_phone, $quoted_price, $services_included, $rating, $reviews_count, $delivery_days, $terms_conditions, $created_by_admin);

    if ($stmt->execute()) {
        $response['status'] = 'success';
        $response['message'] = 'Quotation added successfully!';
        $response['quotation_id'] = $stmt->insert_id;
    } else {
        $response['message'] = 'Failed to add quotation. Please try again.';
    }

    $stmt->close();
    $conn->close();
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);
?>
