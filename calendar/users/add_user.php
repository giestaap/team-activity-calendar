<?php
session_start();
header('Content-Type: application/json');

// Cek role session (pastikan hanya superadmin yang bisa akses)
if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin'){
  echo json_encode(['success' => false, 'error' => 'Unauthorized']);
  exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';
$role = $data['role'] ?? '';

if(!$username || !$password || !in_array($role, ['superadmin', 'admin'])){
  echo json_encode(['success' => false, 'error' => 'Data tidak valid']);
  exit;
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Koneksi DB
$conn = new mysqli('localhost', 'root', '', 'calendar');
if($conn->connect_error){
  echo json_encode(['success' => false, 'error' => 'Database connection error']);
  exit;
}

// Cek username unik
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$stmt->store_result();
if($stmt->num_rows > 0){
  echo json_encode(['success' => false, 'error' => 'Username sudah digunakan']);
  exit;
}
$stmt->close();

// Insert user baru
$stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
$stmt->bind_param('sss', $username, $hashedPassword, $role);
if($stmt->execute()){
  echo json_encode(['success' => true]);
}else{
  echo json_encode(['success' => false, 'error' => 'Gagal menyimpan data']);
}
$stmt->close();
$conn->close();
?>
