<?php
session_start();
header('Content-Type: application/json');
include_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit;
}

$user_id = $_SESSION['user_id'];

$query = $conn->prepare("
    SELECT w.works_name, b.booking_date, b.start_time, b.end_time 
    FROM bookings b
    JOIN workstations w ON b.workstation_id = w.id
    WHERE b.user_id = ? and b.approved IN (1) and b.deleted = 0
");
$query->bind_param("i", $user_id);
$query->execute();
$result = $query->get_result();

$events = [];
while ($row = $result->fetch_assoc()) {
    $events[] = [
        'id'    => uniqid(),
        'name'  => $row['works_name'],
        'date'  => $row['booking_date'],
        'description' => "Booked from {$row['start_time']} to {$row['end_time']}",
        'type'  => 'event',
        'color' => '#d9534f' // optional: red
    ];
}

echo json_encode($events);


?>