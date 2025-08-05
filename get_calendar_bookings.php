<?php
/*
include_once 'config.php';

header('Content-Type: application/json');

try {
    $sql = "
        SELECT 
            b.id,
            w.works_name,
            b.booking_date,
            b.start_time,
            b.end_time
        FROM bookings b
        JOIN workstations w ON b.workstation_id = w.id
        WHERE b.approved = 1
    ";

    $result = $conn->query($sql);

    $events = [];

    while ($row = $result->fetch_assoc()) {
        $events[] = [
            'id'    => $row['id'],
            'title' => $row['works_name'],
            'start' => $row['booking_date'] . 'T' . $row['start_time'],
            'end'   => $row['booking_date'] . 'T' . $row['end_time'],
            'allDay' => false
        ];
    }

    echo json_encode($events);

} catch (Exception $e) {
    echo json_encode(['error' => 'Failed to fetch bookings: ' . $e->getMessage()]);
}
*/

session_start();
include_once 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$user_id = $_SESSION['user_id'];
$is_admin = isset($_SESSION['is_admin']) ? $_SESSION['is_admin'] : false;

if ($is_admin) {
    $query = "
        SELECT 
            b.booking_date, b.start_time, b.end_time, 
            w.works_name, u.fname 
        FROM bookings b 
        JOIN workstations w ON b.workstation_id = w.id 
        JOIN users u ON b.user_id = u.id 
        WHERE b.approved = 1 AND b.deleted = 0
    ";
    $stmt = $conn->prepare($query);
} else {
    $query = "
        SELECT 
            b.booking_date, b.start_time, b.end_time, 
            w.works_name 
        FROM bookings b 
        JOIN workstations w ON b.workstation_id = w.id 
        WHERE b.user_id = ? AND b.approved = 1
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();

$events = [];
while ($row = $result->fetch_assoc()) {
    $start = $row['booking_date'] . 'T' . $row['start_time'];
    $end = $row['booking_date'] . 'T' . $row['end_time'];

    $title = $is_admin 
        ? "{$row['fname']} - {$row['works_name']}" 
        : $row['works_name'];

    $events[] = [
        'title' => $title,
        'start' => $start,
        'end' => $end
    ];
}

echo json_encode($events);
$stmt->close();
$conn->close();

?>
