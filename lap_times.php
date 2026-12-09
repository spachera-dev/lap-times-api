<?php
require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Method not allowed']);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    respond(400, ['error' => 'Invalid JSON body']);
}

$positiveInt = ['options' => ['min_range' => 1]];
$driverId = filter_var($input['driver_id'] ?? null, FILTER_VALIDATE_INT, $positiveInt);
$trackId  = filter_var($input['track_id'] ?? null, FILTER_VALIDATE_INT, $positiveInt);
$carId    = filter_var($input['car_id'] ?? null, FILTER_VALIDATE_INT, $positiveInt);
$timeMs   = filter_var($input['time_ms'] ?? null, FILTER_VALIDATE_INT, $positiveInt);
$setOn    = $input['set_on'] ?? null;

$errors = [];
if (!$driverId) { $errors['driver_id'] = 'must be a positive integer'; }
if (!$trackId)  { $errors['track_id']  = 'must be a positive integer'; }
if (!$carId)    { $errors['car_id']    = 'must be a positive integer'; }
if (!$timeMs)   { $errors['time_ms']   = 'must be a positive integer (milliseconds)'; }

$date = is_string($setOn) ? DateTime::createFromFormat('Y-m-d', $setOn) : false;
if (!$date || $date->format('Y-m-d') !== $setOn) {
    $errors['set_on'] = 'must be a date in YYYY-MM-DD format';
}

if ($errors) {
    respond(422, ['errors' => $errors]);
}

$pdo = getPdo();

try {
    $stmt = $pdo->prepare(
        'INSERT INTO lap_times (driver_id, track_id, car_id, time_ms, set_on)
         VALUES (:driver_id, :track_id, :car_id, :time_ms, :set_on)'
    );
    $stmt->execute([
        'driver_id' => $driverId,
        'track_id'  => $trackId,
        'car_id'    => $carId,
        'time_ms'   => $timeMs,
        'set_on'    => $setOn,
    ]);
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? null) === 1452) {
        respond(422, ['error' => 'driver_id, track_id or car_id does not exist']);
    }
    respond(500, ['error' => 'Server error']);
}

respond(201, ['id' => (int) $pdo->lastInsertId()]);