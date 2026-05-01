<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'You must be logged in to book an event.';
    header('Location: login.php');
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $event_type = trim($_POST['event_type']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $location = trim($_POST['location']);
    $number_of_guests = intval($_POST['number_of_guests']);
    $budget = floatval($_POST['budget']);
    $special_requirements = isset($_POST['special_requirements']) ? trim($_POST['special_requirements']) : '';

    // Use Prepared Statement for security
    $stmt = $conn->prepare("INSERT INTO bookings (user_id, event_type, event_date, event_time, location, number_of_guests, budget, special_requirements, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
    
    // Check if prepare was successful
    if ($stmt === false) {
        $_SESSION['error'] = 'Database error: ' . $conn->error;
        header('Location: book_event.php');
        exit();
    }
    
    $stmt->bind_param("issssids", $user_id, $event_type, $event_date, $event_time, $location, $number_of_guests, $budget, $special_requirements);

    if ($stmt->execute()) {
        $_SESSION['success'] = 'Your event booking has been submitted successfully! We will review and confirm shortly.';
        header('Location: my_bookings.php');
    } else {
        $_SESSION['error'] = 'Failed to create booking. Please try again.';
        header('Location: book_event.php');
    }

    $stmt->close();
    $conn->close();
    exit();
} else {
    $_SESSION['error'] = 'Invalid request method.';
    header('Location: book_event.php');
    exit();
}
