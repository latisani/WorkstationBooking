<?php
header('Content-Type: application/json');
include 'config.php';

try {
    $sql = "
        SELECT 
            b.id,
            w.works_name,
            b.approved AS booked_by,
            b.booking_date,
            DATE_FORMAT(b.start_time,'%H:%i') as start_time,
            DATE_FORMAT(b.end_time,'%H:%i') as end_time
        FROM bookings b
        JOIN workstations w ON b.workstation_id = w.id
        JOIN users u ON b.user_id = u.id
        WHERE b.approved = 1 AND b.deleted = 0
        ORDER BY b.booking_date DESC
    ";

    $result = $conn->query($sql);

    $bookings = [];
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $bookings
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching bookings: ' . $e->getMessage()
    ]);
}
?>
