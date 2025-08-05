<?php
include 'config.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$token = isset($data['token']) ? $data['token'] : '';
$new_pass = isset($data['new_password']) ? $data['new_password'] : '';

if (empty($token) || empty($new_pass)) {
    echo json_encode(["success" => false, "message" => "Token and new password are required."]);
    exit;
}

$hashed = password_hash($new_pass, PASSWORD_DEFAULT);

// 1. Check if token exists and is not expired
$stmt = $conn->prepare("SELECT user_id FROM password_resets WHERE token = ? AND expires_at >= NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($reset = $result->fetch_assoc()) {
    $user_id = $reset['user_id'];

    // 2. Update password
    $update = $conn->prepare("UPDATE users SET upassword = ? WHERE id = ?");
    $update->bind_param("si", $hashed, $user_id);
    $update->execute();

    // 3. Delete used token
    $del = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
    $del->bind_param("s", $token);
    $del->execute();

    echo json_encode(["success" => true, "message" => "Password updated successfully."]);
} else {
    echo json_encode(["success" => false, "message" => "Invalid or expired token."]);
}
?>
