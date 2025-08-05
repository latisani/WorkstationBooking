<?php 
session_start();
header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);

// Validate input
if (!$data || empty($data['user_email']) || empty($data['user_password'])) {
    echo json_encode(["success" => false, "message" => "Invalid input."]);
    exit;
}

$username = trim($data['user_email']);
$password = $data['user_password'];

include_once 'config.php';

// Check DB connection
if (!$conn) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

// Prepare and execute query
$stmt = $conn->prepare("SELECT id, fname, email, upassword, is_admin FROM users WHERE email = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (password_verify($password, $row['upassword'])) {
         echo json_encode([
            "password_entered" => $email ,
            "password_entered" => $password,
            "password_stored" => $row['upassword'],
            "verify" => password_verify($password, $row['upassword'])
    ]);


        // Set session variables
       // $_SESSION['user_id'] = $row['id'];
       // $_SESSION['fname'] = $row['fname'];
       // $_SESSION['is_admin'] = ($row['is_admin'] == 1);

        echo json_encode([
            "success" => true,
            "message" => "Login successful.",
            "user_id" => $row['id'],
            "fname" => $row['fname'],
            "is_admin" => $_SESSION['is_admin']
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Incorrect password."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "User not found."]);
}

$stmt->close();
$conn->close();
?>
