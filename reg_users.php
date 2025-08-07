<?php
include_once('config.php');
header("Content-Type: application/json"); 
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$data = json_decode(file_get_contents("php://input"), true);


if (
    !isset($data['fname'], $data['lname'], $data['email'], $data['password']) ||
    empty(trim($data['fname'])) ||
    empty(trim($data['lname'])) ||
    empty(trim($data['email'])) ||
    empty(trim($data['password']))
) {
    echo json_encode(["success" => false, "message" => "All fields are required."]);
    exit;
}


$fname = trim($data['fname']);
$lname = trim($data['lname']);
$email = trim($data['email']);
$password = $data['password'];

$hash_password = password_hash($password, PASSWORD_DEFAULT);

$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Email is already registered."]);
    $check->close();
    $conn->close();
    exit;
}
$check->close();


$stmt = $conn->prepare("INSERT INTO users(fname, surname, email, upassword) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $fname, $lname, $email, $hash_password);

if ($stmt->execute()) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.mail.yahoo.com'; // or smtp.gmail.com
        $mail->SMTPAuth   = true;
        $mail->Username   = 'latisani@yahoo.com';     // your email
        $mail->Password   = 'msarsoxkriejeqky';      // app password
        $mail->SMTPSecure = 'ssl';                    // or 'tls'
        $mail->Port       = 465;

        $mail->setFrom('latisani@yahoo.com', 'Workstation Booking App');
        $mail->addAddress($email, $fname);
        $approvalLink = "http://localhost/WorkstationBookingApp1/index.html";

        $mail->isHTML(true);
        $mail->Subject = 'Welcome to Workstation Booking App';
        $mail->Body    = "Hi <strong>$fname</strong>,<br><br>Welcome to our platform. Your username is $email and password is $password.You can now <a href='{$approvalLink}' style='padding:10px 15px; background-color:#4CAF50; color:white; text-decoration:none; border-radius:5px;'>Login</a> and start booking workstations.<br><br>Thank you!<br><br><br>Regards, <br>Workstations Team.";

        $mail->send();
        echo json_encode(['success' => true, 'message' => 'Registration successful. Confirmation email sent.']);
    } catch (Exception $e) {
        echo json_encode(['success' => true, 'message' => 'Registration successful, but email failed to send.']);
    }
    
} else {
    echo json_encode(["success" => false, "message" => "Error: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
