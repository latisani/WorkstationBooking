<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

include_once 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
$id = (int)($data['id'] ? $data['id'] : 0);

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID.']);
    exit;
}

$stmt = $conn->prepare("UPDATE bookings SET deleted = 1 WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Booking was soft deleted.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete booking.']);
}

$stmt->close();
$conn->close();
?>
