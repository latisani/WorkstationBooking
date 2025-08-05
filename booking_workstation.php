<?php

session_start();
include_once 'config.php';


require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');


if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => false, 'message' => 'You must log in to book.']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$workstation_id = $data['workstation_id'];
$dates_array    = $data['booking_dates'];
$start_time     = $data['start_time'];
$end_time       = $data['end_time'];
$user_id        = $_SESSION['user_id'];

if ($start_time >= $end_time) {
    echo json_encode(['status' => false, 'message' => 'End time must be after start time.']);
    exit;
}

$dates = array_map('trim', $dates_array);

//Get Workstation Info
$wsQuery = $conn->prepare("SELECT works_name, admin_email FROM workstations WHERE id = ?");
$wsQuery->bind_param("i", $workstation_id);
$wsQuery->execute();
$wsResult = $wsQuery->get_result()->fetch_assoc();
$workstation_name = $wsResult['works_name'];
$admin_email = $wsResult['admin_email'];

// Get user info
$userQuery = $conn->prepare("SELECT fname, email FROM users WHERE id = ?");
$userQuery->bind_param("i", $user_id);
$userQuery->execute();
$userInfo = $userQuery->get_result()->fetch_assoc();

$successes = [];
$failures  = [];


foreach ($dates as $booking_date) {
    $check = $conn->prepare("
        SELECT id FROM bookings 
        WHERE workstation_id = ? 
        AND booking_date = ?
        AND approved != -1 
        AND (
            (start_time < ? AND end_time > ?) OR
            (start_time < ? AND end_time > ?) OR
            (start_time >= ? AND end_time <= ?)
        )
    ");
    $check->bind_param("isssssss", $workstation_id, $booking_date, $end_time, $end_time, $start_time, $start_time, $start_time, $end_time);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $failures[] = "$booking_date ($start_time - $end_time)";
        continue;
    }

    $stmt = $conn->prepare("
        INSERT INTO bookings (user_id, workstation_id, booking_date, start_time, end_time) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("iisss", $user_id, $workstation_id, $booking_date, $start_time, $end_time);

    if ($stmt->execute()) {
        $successes[] = $booking_date;


        if ($admin_email) {
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp'; // Replace with your SMTP host
                $mail->SMTPAuth = true;
                $mail->Username = 'email'; // Replace
                $mail->Password = 'password';  // Replace
                $mail->SMTPSecure = 'STARTTLS';
                $mail->Port = 587;

                $mail->setFrom('emailaddress', 'Workstation Booking System');
                $mail->addAddress($admin_email);

                $mail->isHTML(true);
                $mail->Subject = "New Booking Request";

                $approvalLink = "http://localhost/WorkstationBooking/managebookings.html";

                $mail->Body = "
                    Hi Admin,<br><br>
                    A new request for booking has been made:<br>
                    <strong>User:</strong> {$userInfo['fname']} ({$userInfo['email']})<br>
                    <strong>Workstation:</strong> {$workstation_name}<br>
                    <strong>Date:</strong> {$booking_date}<br>
                    <strong>Time:</strong> {$start_time} to {$end_time}<br><br>
                    <a href='{$approvalLink}' style='padding:10px 15px; background-color:#4CAF50; color:white; text-decoration:none; border-radius:5px;'>Review & Approve</a><br><br>
                    Or open this link in your browser:<br>
                    <a href='{$approvalLink}'>{$approvalLink}</a><br><br>
                    Kind Regards, <br> <br> Workstation Booking System <br><br>
                ";

                $mail->send();
            } catch (Exception $e) {
                // Optional: log failure or notify dev
            }
        }

    } else {
        $failures[] = "$booking_date ($start_time - $end_time)";
    }
}

$message = '';
if (!empty($successes)) $message .= 'A request for booking successfully sent: ' . implode(', ', $successes) . '. ';
if (!empty($failures))  $message .= 'A request for booking has already been sent by someone: ' . implode(', ', $failures) . '.';

echo json_encode([
    'status' => !empty($successes),
    //'status' => false,
    'message' => $message
]);
?>