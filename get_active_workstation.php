<?php
include_once 'config.php';
header('Content-Type: application/json');

try {
    $sql = "SELECT id, works_name FROM workstations WHERE is_active = 1 ORDER BY works_name ASC";
    $result = $conn->query($sql);

    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $data
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
