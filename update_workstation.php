<?php
include_once 'config.php';
header('Content-Type: application/json');

// Validate input

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'];
$works_name = isset($data['workname']) ? $data['workname'] : '';
//$works_name = $_POST['works_name'];
/*if (!isset($_POST['works_name']) || empty($_POST['works_name'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Workstation name is required'
    ]);
    exit;
}*/
// Use prepared statement correctly
$stmt = $conn->prepare("UPDATE workstations SET is_active = 1 WHERE id = ?");
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => "Workstation has been successfully Activated"
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete the workstation: ' . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>
