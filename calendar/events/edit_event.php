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

$id = $data['id'];
$title = $data['title'];
$description = $data['description'];
$start = $data['start'];
$end = $data['end'];
$team_id = $data['team_id'];

$sql = "UPDATE events SET title=?, description=?, start=?, end=?, team_id=? WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssii", $title, $description, $start, $end, $team_id, $id);

$response = [];
$response['success'] = $stmt->execute();
if (!$response['success']) {
  $response['error'] = $stmt->error;
}
echo json_encode($response);
?>
