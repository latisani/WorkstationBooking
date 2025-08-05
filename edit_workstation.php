<?php
include 'config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$id = $data['id'] ? $data['id']:'';
$works_name = $data['works_name'] ? $data['works_name']: '';
//$location = $data['location'] ?? '';

if (!$id || !$works_name) {
    echo json_encode(['success' => false, 'message' => 'ID and name are required']);
    exit;
}

$stmt = $conn->prepare("UPDATE workstations SET works_name = ? WHERE id = ?");
$stmt->bind_param("si", $works_name, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Workstation updated successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Update failed: ' . $stmt->error]);
}
?>
