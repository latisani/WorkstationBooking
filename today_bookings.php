<?php
include_once 'config.php';
header('Content-Type: application/json');

// Count bookings with approved = 0 (pending)
$result = $conn->query("SELECT COUNT(*) AS today_bookings FROM bookings WHERE booking_date = CURDATE() and approved=1");

if ($result) {
    $row = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'today_bookings' => $row['today_bookings']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Query failed'
    ]);
}
?>
