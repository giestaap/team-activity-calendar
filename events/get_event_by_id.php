<?php
$conn = new mysqli('localhost', 'root', '', 'calendar');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$id = intval($_GET['id']);
$sql = "SELECT e.id, e.title, e.description, 
               DATE_FORMAT(e.start, '%Y-%m-%dT%H:%i') AS start,
               DATE_FORMAT(e.end, '%Y-%m-%dT%H:%i') AS end,
               e.team_id, t.color AS team_color 
        FROM events e 
        JOIN teams t ON e.team_id = t.id 
        WHERE e.id = $id";

$result = mysqli_query($conn, $sql);
if ($row = mysqli_fetch_assoc($result)) {
  echo json_encode($row);
} else {
  http_response_code(404);
  echo json_encode(['error' => 'Event not found']);
}
?>
