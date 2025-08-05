<?php
include_once 'config.php';
header('Content-Type: application/json');

// Count bookings with approved = 0 (pending)
$result = $conn->query("SELECT COUNT(*) AS pending_bookings FROM bookings WHERE approved = 0 and deleted = 0");

if ($result) {
    $row = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'pending_bookings' => $row['pending_bookings']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Query failed'
    ]);
}
?>
