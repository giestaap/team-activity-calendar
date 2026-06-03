<?php
header('Content-Type: application/json');
$conn = new mysqli('localhost', 'root', '', 'calendar');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$result = $conn->query("SELECT * FROM teams ORDER BY id ASC");
$teams = [];
while ($row = $result->fetch_assoc()) {
    $teams[] = $row;
}
echo json_encode($teams);
$conn->close();
?>
