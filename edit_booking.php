<?php
include_once 'config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$id             = $data['id'] ? $data['id'] : null;
$booking_date   = $data['booking_date'] ? $data['booking_date'] :'';
$start_time     = $data['start_time'] ? $data['start_time']:'';
$end_time       = $data['end_time'] ? $data['end_time']:'';
$workstation_id = $data['workstation_id'] ? $data['workstation_id'] : null;

if (!$id || !$booking_date || !$start_time || !$end_time || !$workstation_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid data submitted.']);
    exit;
}

// Only allow updates if booking is still pending
$stmt = $conn->prepare("SELECT approved FROM bookings WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    if ($row['approved'] != 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot update. Booking is already approved or rejected.']);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Booking not found.']);
    exit;
}

// Perform the update
$update = $conn->prepare("UPDATE bookings SET booking_date = ?, start_time = ?, end_time = ?, workstation_id = ? WHERE id = ?");
$update->bind_param("sssii", $booking_date, $start_time, $end_time, $workstation_id, $id);

if ($update->execute()) {
    echo json_encode(['success' => true, 'message' => 'Booking updated successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update booking: ' . $conn->error]);
}
?>
