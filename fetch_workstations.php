<?php
session_start();
include_once 'config.php';

header('Content-Type: application/json');

// Only allow if logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['data' => [], 'error' => 'Unauthorized']);
    exit;
}

try {
    $sql = "
        SELECT 
            b.id, u.fname, u.email, w.works_name, w.works_location, 
            b.booking_date, CONCAT(DATE_FORMAT(b.start_time,'%H:%i'), ' - ', DATE_FORMAT(b.end_time,'%H:%i')) AS booked_timeframe, 
            b.approved 
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN workstations w ON b.workstation_id = w.id
        WHERE b.approved IN (0) AND b.deleted = 0
        ORDER BY b.approved ASC
    ";

    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode(['data' => $data]);

} catch (Exception $e) {
    echo json_encode([
        'data' => [],
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
