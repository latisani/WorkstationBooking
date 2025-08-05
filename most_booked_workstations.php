<?php
include 'config.php';
header('Content-Type: application/json');

$sql = "
    SELECT w.works_name, COUNT(b.id) AS total_bookings
    FROM bookings b
    JOIN workstations w ON b.workstation_id = w.id
    GROUP BY b.workstation_id
    ORDER BY total_bookings DESC
";

$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    'success' => true,
    'data' => $data
]);
?>
