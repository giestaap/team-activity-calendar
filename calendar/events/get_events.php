<?php
header('Content-Type: application/json');
$conn = new mysqli('localhost', 'root', '', 'calendar');
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$sql = "SELECT e.id, e.title, e.description, e.start, e.end, e.team_id, t.color as team_color
        FROM events e
        JOIN teams t ON e.team_id = t.id
        ORDER BY e.start ASC";

$result = mysqli_query($conn, $sql);

$events = [];
while ($row = mysqli_fetch_assoc($result)) {
    $events[] = [
      'id' => $row['id'],
      'title' => $row['title'],
      'description' => $row['description'],
      'start' => $row['start'],
      'end' => $row['end'],
      'team_id' => $row['team_id'],           
      'team_color' => $row['team_color']  
    ];
}

echo json_encode($events);
?>
