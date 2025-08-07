<?php
session_start();
header('Content-Type: application/json');

// Admin only access
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

include_once 'config.php';

$data = json_decode(file_get_contents("php://input"), true);

file_put_contents('log.txt', print_r($data, true), FILE_APPEND);

$bookedid = (int)$data['id'];
$approved = (int)$data['approved'];
//$reason = $_POST['reason'] ? $_POST['reason'] : null;

if (!$data['id'] || $data['id'] <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID.']);
    exit;
}

// Validate
if ($approved == -1 && empty($data['reason'])) {
    echo json_encode(['success' => false, 'message' => 'Rejection reason required.']);
    exit;
}

// Get booking + user email
$stmt = $conn->prepare("
    SELECT b.id, u.email, u.fname, w.works_name, b.booking_date, date_format(b.start_time,'%H:%i') as start_time, date_format(b.end_time,'%H:%i') as end_time
    FROM bookings b 
    JOIN users u ON b.user_id = u.id 
    JOIN workstations w ON b.workstation_id = w.id 
    WHERE b.id = ?
");
$stmt->bind_param("i", $data['id']);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if (!$booking) {
    echo json_encode(['success' => false, 'message' => 'Booking not found.']);
    exit;
}

// Update booking status
if ($approved == -1) {
    $stmt = $conn->prepare("UPDATE bookings SET approved = ?, rejection_reason = ? WHERE id = ?");
    $stmt->bind_param("isi", $approved, $data['reason'], $data['id']);
} else {
    $stmt = $conn->prepare("UPDATE bookings SET approved = ?, rejection_reason = NULL WHERE id = ?");
    $stmt->bind_param("ii", $approved, $data['id']);
}

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to update booking.']);
    exit;
}

// Send Email Notification
$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = 'smtp'; // Replace with your SMTP server
    $mail->SMTPAuth   = true;
    $mail->Username   = 'email';       // Your email
    $mail->Password   = 'password';          // App password (not your Gmail password)
    $mail->SMTPSecure = 'STARTTLS'; // or 'ssl'
    $mail->Port       = 587;    // 465 for SSL

    $mail->setFrom('email', 'Workstation Booking System');
    $mail->addAddress($booking['email'], $booking['fname']);

    $mail->isHTML(true);
    $mail->Subject = ($approved == 1) ? 'Booking Approved' : 'Booking Rejected';

    if ($approved == 1) {
        $mail->Body = "Hi {$booking['fname']},<br>Your booking for workstation <strong>{$booking['works_name']}</strong> on <strong>{$booking['booking_date']} from {$booking['start_time']} to {$booking['end_time']}</strong> has been approved.
        <br><br>Kind Regrads,<br><br>Workstation Booking System<br><br>";
    } else {
        $mail->Body = "Hi {$booking['fname']},<br>We regret to inform you that your booking for workstation <strong>{$booking['works_name']}</strong> on <strong>{$booking['booking_date']}</strong> has been rejected.<br><br><strong>Reason:</strong> {$data['reason']}.
        <br><br>Kind Regrads,<br><br>Workstation Booking System<br><br>";
    }

    $mail->send();
    echo json_encode(['success' => true, 'message' => 'Booking updated and email sent.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Booking updated but email failed: ' . $mail->ErrorInfo]);
}




/*
session_start();
include_once 'config.php';

header('Content-Type: application/json');



if(!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin'])){
    echo json_encode(['status' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = $_POST['id'];
$approved = $_POST['approved'];
$reason = isset($_POST['reason']) ? trim($_POST['reason']) : null;

if ($approved == -1 && empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'Rejection reason required.']);
    exit;
}


if($approved == -1){
    $stmt = $conn->prepare("UPDATE bookings SET approved = ?, rejection_reason = ? WHERE id = ?");
    $stmt->bind_param("isi",$approved,$reason,$id);

}else{

    $stmt = $conn->prepare("UPDATE bookings SET approved = ? WHERE id = ?");
    $stmt->bind_param("ii",$approved,$id);
}


if($stmt->execute()){
    echo json_encode(['status' => true, 'message' => 'The booking was approved']);
} else{
    echo json_encode(['status' => false, 'message' => 'The booking failed to approve']);
}

*/
?>