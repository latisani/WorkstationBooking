<?php
session_start();
include 'config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    echo json_encode(['success' => false, 'message' => 'No data received.', 'raw_input' => file_get_contents("php://input")]);
    exit;
}
// Check if expected keys are set
if (!isset($data['works_name'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data.']);
    exit;
}

$name     = trim($data['works_name']);
$email_id  = $_SESSION['email_id'];
//$location = trim($data['works_location']);

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Name and location are required.']);
    exit;
}

// Insert into DB
$stmt = $conn->prepare("INSERT INTO workstations (works_name, is_active,admin_email) VALUES (?,1,? )");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
    exit;
}

$stmt->bind_param("ss", $data['works_name'],$email_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Workstation added successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
