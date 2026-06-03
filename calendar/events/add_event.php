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

$title = $data['title'];
$description = $data['description'];
$start = $data['start'];
$end = $data['end'];
$team_id = $data['team_id'];

$sql = "INSERT INTO events (title, description, start, end, team_id) 
        VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssi", $title, $description, $start, $end, $team_id);

$response = [];

if ($stmt->execute()) {
  $response['success'] = true;
} else {
  $response['success'] = false;
  $response['error'] = $stmt->error;
}

echo json_encode($response);
?>
