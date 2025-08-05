<?php
include_once 'config.php';
header('Content-Type: application/json');

// Count bookings with approved = 0 (pending)
$result = $conn->query("SELECT COUNT(*) AS total_workstations FROM workstations");

if ($result) {
    $row = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'total_workstations' => $row['total_workstations']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Query failed'
    ]);
}
?>