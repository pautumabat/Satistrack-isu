<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$username = $data['username'] ?? null;
if (!$username) { echo json_encode(['ok'=>false,'msg'=>'Missing']); exit; }

$stmt = $pdo->prepare("SELECT id, username FROM admins WHERE username = :u LIMIT 1");
$stmt->execute([':u'=>$username]);
$u = $stmt->fetch();
if (!$u) { echo json_encode(['ok'=>false,'msg'=>'User missing']); exit; }


$_SESSION['admin_id'] = $u['id'];
$_SESSION['admin_username'] = $u['username'];
echo json_encode(['ok'=>true]);
