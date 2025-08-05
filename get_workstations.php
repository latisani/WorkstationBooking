<?php
include_once 'config.php';

header('Content-Type: application/json');

$result = $conn->query("SELECT id, works_name, works_location, is_active, date(created_at) as created_at FROM workstations");
$data = [];

while ($row = $result->fetch_assoc()){
    $data[] = $row;

}

echo json_encode(['data' => $data]);
?>