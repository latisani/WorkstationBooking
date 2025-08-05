<?php
session_start();
include_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'status' => false,
        'message' => 'You must login to book for workstation'
    ]);
    exit;
}

$workstation_id = $_POST['workstation_id'];
$booking_date = $_POST['booking_date'];
$user_id = $_SESSION['user_id'];

// Check if workstation already booked on that day
$qrys = "SELECT id FROM bookings WHERE workstation_id = ? AND booking_date = ?";
$verify = $conn->prepare($qrys);
if (!$verify) {
    echo json_encode([
        'status' => false,
        'message' => 'SQL error: ' . $conn->error
    ]);
    exit;
}

$verify->bind_param("is", $workstation_id, $booking_date);
$verify->execute();
$verify->store_result();

if ($verify->num_rows > 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Sorry, this workstation is already booked for the selected day.'
    ]);
    exit;
}

// Insert booking
$stmt = $conn->prepare("INSERT INTO bookings (user_id, workstation_id, booking_date) VALUES (?, ?, ?)");
if (!$stmt) {
    echo json_encode([
        'status' => false,
        'message' => 'Insert failed: ' . $conn->error
    ]);
    exit;
}
$stmt->bind_param("iis", $user_id, $workstation_id, $booking_date);

if ($stmt->execute()) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Workstation successfully booked for the day.'
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Booking failed. Please try again.'
    ]);
}
