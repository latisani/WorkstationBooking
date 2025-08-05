<?php
session_start();
include_once 'config.php';

// Set correct content type
header('Content-Type: application/json');

// Ensure only admins access
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin'])) {
    echo json_encode(['data' => [], 'error' => 'Unauthorized']);
    exit;
}

try {
    $sql = "
        SELECT 
            b.id, Concat(u.fname, ' ',u.surname) as fullname, u.email, w.works_name, w.works_location, 
            b.booking_date, concat(date_format(b.start_time,'%H:%i'), ' - ',date_format(b.end_time,'%H:%i')) as booked_timeframe, b.approved 
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN workstations w ON b.workstation_id = w.id
        WHERE b.approved = 0 AND b.deleted = 0
        ORDER BY b.booking_date DESC
    ";

    $result = $conn->query($sql);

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
