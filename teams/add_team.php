<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Only POST allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['name']) || !isset($data['color'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

$name = trim($data['name']);
$color = trim($data['color']);

$conn = new mysqli('localhost', 'root', '', 'calendar');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Cek nama tim sudah ada atau belum
$stmt = $conn->prepare("SELECT id FROM teams WHERE LOWER(name) = LOWER(?)");
$stmt->bind_param("s", $name);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'Nama tim sudah ada']);
    exit;
}
$stmt->close();

// Insert tim baru
$stmt = $conn->prepare("INSERT INTO teams (name, color) VALUES (?, ?)");
$stmt->bind_param("ss", $name, $color);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'id' => $stmt->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal menyimpan tim']);
}
$stmt->close();
$conn->close();
?>
