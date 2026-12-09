<?php
require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$trackId = filter_input(INPUT_GET, 'track_id', FILTER_VALIDATE_INT);
if (!$trackId) {
    http_response_code(400);
    echo json_encode(['error' => 'track_id is required']);
    exit;
}

$sql = 'SELECT d.name AS driver, c.name AS car, lt.time_ms, lt.set_on
        FROM lap_times lt
        JOIN drivers d ON d.id = lt.driver_id
        JOIN cars c ON c.id = lt.car_id
        WHERE lt.track_id = :track_id
        ORDER BY lt.time_ms ASC';

$stmt = getPdo()->prepare($sql);
$stmt->execute(['track_id' => $trackId]);
$rows = $stmt->fetchAll();

foreach ($rows as &$row) {
    $ms = (int) $row['time_ms'];
    $row['time'] = sprintf('%d:%02d.%03d', intdiv($ms, 60000), intdiv($ms % 60000, 1000), $ms % 1000);
}
unset($row);

echo json_encode($rows);