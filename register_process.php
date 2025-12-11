<?php
// register_process.php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); exit;
}

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$face_json = $_POST['face_descriptor'] ?? null;

if (!$username || !$email || !$password || !$face_json) {
    echo "All fields including face capture are required.";
    exit;
}

try {
    // check existing
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = :u OR email = :e");
    $stmt->execute([':u'=>$username, ':e'=>$email]);
    if ($stmt->fetch()) {
        echo "Username or email already exists.";
        exit;
    }

    $pass_hash = password_hash($password, PASSWORD_DEFAULT);

    // store
    $insert = $pdo->prepare("INSERT INTO admins (username, email, password_hash, face_descriptor) VALUES (:u,:e,:p,:f)");
    $insert->execute([
        ':u'=>$username,
        ':e'=>$email,
        ':p'=>$pass_hash,
        ':f'=>$face_json
    ]);

    echo "Registration successful. You can now login.";
} catch (Exception $ex) {
    http_response_code(500);
    echo "Error: " . $ex->getMessage();
}
