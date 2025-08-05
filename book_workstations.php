<?php
session_start();
include_once 'config.php';
header('Content-Type: application/json');

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => false, 'message' => 'Login required to book.']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$workstation_id = $data['workstation_id'];
$booking_dates = $data['booking_dates'];
$user_id = $_SESSION['user_id'];

if (!is_array($booking_dates) || empty($booking_dates)) {
    echo json_encode(['status' => false, 'message' => 'No dates selected.']);
    exit;
}

$inserted = 0;
$skipped = [];

foreach ($booking_dates as $date) {
    // Check if already booked
    $check = $conn->prepare("SELECT id FROM bookings WHERE workstation_id = ? AND booking_date = ?");
    $check->bind_param("is", $workstation_id, $date);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $skipped[] = $date;
        continue;
    }

    // Insert
    $stmt = $conn->prepare("INSERT INTO bookings (user_id, workstation_id, booking_date,approved) VALUES (?, ?, ?,0)");
    $stmt->bind_param("iis", $user_id, $workstation_id, $date);

    if ($stmt->execute()) {
        $inserted++;
    } else {
        $skipped[] = $date;
    }
}

$response = [
    'status' => 'success',
    'message' => "$inserted booking(s) completed. " . (count($skipped) ? "Skipped: " . implode(', ', $skipped) : "")
];

echo json_encode($response);
