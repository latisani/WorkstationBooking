<?php
session_start();
include_once 'config.php';

header('Content-Type: application/json');

// Only allow if logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['data' => [], 'error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $sql = "
        SELECT 
            b.id, u.fname, u.email, w.works_name, w.works_location, 
            b.booking_date, CONCAT(date_format(b.start_time,'%H:%i'), ' - ', date_format(b.end_time,'%H:%i')) AS booked_timeframe, 
            b.approved 
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN workstations w ON b.workstation_id = w.id
        WHERE b.approved IN (0)
        AND u.id = ? AND b.deleted = 0
        ORDER BY b.approved ASC
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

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
