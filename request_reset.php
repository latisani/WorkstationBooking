<?php
include_once 'config.php';
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');
date_default_timezone_set("Africa/Johannesburg");

// 1. Input Validation
$data = json_decode(file_get_contents("php://input"), true);
if (empty($data['email'])) {
    echo json_encode(['success' => false, 'message' => 'Email is required.']);
    exit;
}

$email = trim($data['email']);

// 2. Fetch user
$stmt = $conn->prepare("SELECT id, fname, surname FROM users WHERE email = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database prepare error.']);
    exit;
}
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'No account found with that email.']);
    exit;
}

$user = $result->fetch_assoc();
$user_id = $user['id'];
$full_name = $user['fname'] . ' ' . $user['surname'];

// 3. Generate Token
$token = bin2hex(random_bytes(32)); // 64-character token
$created_at = date("Y-m-d H:i:s");
$expires_at = date("Y-m-d H:i:s", strtotime("+15 minutes"));

// 4. Store token
$stmt = $conn->prepare("INSERT INTO password_resets (user_id, token, expires_at, created_at) VALUES (?, ?, ?, ?)");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Insert prepare failed.']);
    exit;
}
$stmt->bind_param("isss", $user_id, $token, $expires_at, $created_at);
if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to store reset token.']);
    exit;
}

// 5. Send email
$reset_link = "http://localhost/workstationbooking/new_password.html?token=$token";

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = 'smtp';
    $mail->SMTPAuth   = true;
    $mail->Username   = '[emailaddress]'; 
    $mail->Password   = '[passord]';   
    $mail->SMTPSecure = 'STARTTLS';
    $mail->Port       = 587;

    $mail->setFrom('emailaddress', 'Workstation Booking System');
    $mail->addAddress($email, $full_name);

    $mail->isHTML(true);
    $mail->Subject = 'Password Reset Request';
    $mail->Body = "
        <p>Hi <strong>$full_name</strong>,</p>
        <p>We received a request to reset your password. Click the link below to reset it:</p>
        <p><a href='$reset_link'>$reset_link</a></p>
        <p>If you didn’t request this, you can ignore this email.</p>
        <p><strong>This link will expire in 15 minutes.</strong></p>
        <br><br>
        <p>Regards,<br>Workstation Booking System<br><br></p>
    ";

    $mail->send();
    echo json_encode(['success' => true, 'message' => 'Password reset email sent. Please check your inbox.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Mailer error: ' . $mail->ErrorInfo]);
}
?>
