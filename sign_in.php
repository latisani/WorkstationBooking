<?php
session_start();
header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['user_email'], $data['user_password'])) {
    echo json_encode(["success" => false, "message" => "Invalid input."]);
    exit;
}

if (empty($data['user_email']) || empty($data['user_password'])) {
    echo json_encode(["success" => false, "message" => "Email and password are required."]);
    exit;
}

$email = trim($data['user_email']);
$password = $data['user_password'];

/*$email = 'awelani@gmail.com';
$password = 'Test123';*/




include_once 'config.php';

$stmt = $conn->prepare("SELECT id, fname, email, is_admin, upassword FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // echo json_encode([
            
    //         "password_entered" => $data['user_password'],
    //         "password_stored" => $row['upassword'],
    //         "User_First" => $row['fname'],
    //         "verify" => password_verify($data['user_password'], $row['upassword'])
    // ]);

    if (password_verify($data['user_password'], $row['upassword'])) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['fname'] = $row['fname'];
        $_SESSION['email_id'] = $row['email'];
        $_SESSION['is_admin'] = $row['is_admin'] == 1;

        // echo json_encode([
        //     "success" => true,
        //     "message" => "Login successful.",
        //     "user_id" => $row['id'],
        //     "fname" => $row['fname'],
        //     "is_admin" => $_SESSION['is_admin']
        // ]);
        $response = [
        'success' => true, // or false
        'message' => 'Login successful!',
        'is_admin' => true, // or false
        "user_id" => $row['id'],
        "fname" => $row['fname'],
        "is_admin" => $_SESSION['is_admin']
        ];

        echo json_encode($response);

    } else {
        echo json_encode(["success" => false, "message" => "Incorrect password."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "User not found."]);
}

$stmt->close();
$conn->close();
?>
