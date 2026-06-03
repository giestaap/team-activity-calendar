<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}
$conn = new mysqli('localhost', 'root', '', 'calendar');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}
$data = json_decode(file_get_contents('php://input'), true);

$id = intval($data['id']);
$name = $data['name'];
$color = $data['color'];

$sql = "UPDATE teams SET name = ?, color = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssi", $name, $color, $id);

$response = ['success' => $stmt->execute()];
if (!$response['success']) {
  $response['error'] = $stmt->error;
}
echo json_encode($response);
?>
