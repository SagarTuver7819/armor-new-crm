<?php

session_start();
require_once __DIR__ . '/conn/db.php';
require_once __DIR__ . '/conn/dbqry.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => false,
        'message' => 'Invalid request.'
    ]);
    exit;
}
$login = trim($_POST['login'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($login)) {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter your email or username.'
    ]);
    exit;
}
if (empty($password)) {
    echo json_encode([
        'status' => false,
        'message' => 'Please enter your password.'
    ]);
    exit;
}

$login = mysqli_real_escape_string($conn, $login);
$sql = "SELECT * FROM users WHERE email = '$login' OR username = '$login' LIMIT 1";
$result = db_row($sql);

if (!$result) {
    error_log(mysqli_error($conn));
    echo json_encode([
        'status' => false,
        'message' => 'This User not found. Please try again.'
    ]);
    exit;
}

if (empty($result)) {
    echo json_encode([
        'status' => false,
        'message' => 'Invalid username'
    ]);
    exit;
}
$user = $result;
if (!password_verify($password, $user['password'])) {
    echo json_encode([
        'status' => false,
        'message' => 'Invalid password.'
    ]);
    exit;
}
if ((int)$user['status'] !== 1) {
    echo json_encode([
        'status' => false,
        'message' => 'Your account is inactive. Please contact administrator.'
    ]);
    exit;
}
session_regenerate_id(true);

$_SESSION['user_id'] = $user['id'];
$_SESSION['role_id'] = $user['role_id'];
$_SESSION['user_type'] = $user['user_type'];
$_SESSION['name'] = $user['name'];
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];

$redirect = SITE_URL;

echo json_encode([
    'status' => true,
    'message' => 'Login successful.',
    'redirect' => $redirect
]);

exit;
