<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    echo json_encode([
        'logged_in' => true,
        'user_id' => $_SESSION['user_id'],
        'fname' => isset($_SESSION['fname']) ? $_SESSION['fname'] : '',
        'email_id' => isset($_SESSION['email_id']) ? $_SESSION['email_id'] : '',
        'is_admin' => isset($_SESSION['is_admin']) ? $_SESSION['is_admin'] : false
    ]);
} else {
    echo json_encode(['logged_in' => false]);
}
?>
