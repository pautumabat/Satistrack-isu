<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['ok'=>false, 'msg'=>'Method not allowed']); exit;
}
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (!$username || !$password) {
    echo json_encode(['ok'=>false, 'msg'=>'Missing credentials']); exit;
}

$stmt = $pdo->prepare("SELECT id, password_hash, face_descriptor FROM admins WHERE username = :u LIMIT 1");
$stmt->execute([':u'=>$username]);
$user = $stmt->fetch();
if (!$user) {
    echo json_encode(['ok'=>false, 'msg'=>'Invalid username or password']);
    exit;
}
if (!password_verify($password, $user['password_hash'])) {
    echo json_encode(['ok'=>false, 'msg'=>'Invalid username or password']);
    exit;
}

// return the face descriptor to client for matching (as a numeric array)
$fd = null;
if ($user['face_descriptor']) {
    $fd = json_decode($user['face_descriptor'], true);
}

echo json_encode(['ok'=>true, 'face_descriptor'=>$fd]);
