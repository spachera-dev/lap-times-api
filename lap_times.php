<?php
require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

const POSITIVE_INT = ['options' => ['min_range' => 1]];

const LAP_SELECT = 'SELECT lt.id, lt.driver_id, d.name AS driver, lt.track_id, t.name AS track,
        lt.car_id, c.name AS car, lt.time_ms, lt.set_on
    FROM lap_times lt
    JOIN drivers d ON d.id = lt.driver_id
    JOIN tracks t ON t.id = lt.track_id
    JOIN cars c ON c.id = lt.car_id';

function respond(int $status, ?array $data = null): void
{
    http_response_code($status);
    if ($data !== null) {
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
    exit;
}

function readJsonBody(): array
{
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        respond(400, ['error' => 'Invalid JSON body']);
    }
    return $input;
}

function requireId(): int
{
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, POSITIVE_INT);
    if (!$id) {
        respond(400, ['error' => 'id is required and must be a positive integer']);
    }
    return $id;
}

function validateLap(array $input): array
{
    $values = [
        'driver_id' => filter_var($input['driver_id'] ?? null, FILTER_VALIDATE_INT, POSITIVE_INT),
        'track_id'  => filter_var($input['track_id'] ?? null, FILTER_VALIDATE_INT, POSITIVE_INT),
        'car_id'    => filter_var($input['car_id'] ?? null, FILTER_VALIDATE_INT, POSITIVE_INT),
        'time_ms'   => filter_var($input['time_ms'] ?? null, FILTER_VALIDATE_INT, POSITIVE_INT),
        'set_on'    => $input['set_on'] ?? null,
    ];

    $errors = [];
    foreach (['driver_id', 'track_id', 'car_id'] as $field) {
        if (!$values[$field]) {
            $errors[$field] = 'must be a positive integer';
        }
    }
    if (!$values['time_ms']) {
        $errors['time_ms'] = 'must be a positive integer (milliseconds)';
    }

    $date = is_string($values['set_on']) ? DateTime::createFromFormat('Y-m-d', $values['set_on']) : false;
    if (!$date || $date->format('Y-m-d') !== $values['set_on']) {
        $errors['set_on'] = 'must be a date in YYYY-MM-DD format';
    }

    if ($errors) {
        respond(422, ['errors' => $errors]);
    }
    return $values;
}

function withTime(array $row): array
{
    $ms = (int) $row['time_ms'];
    $row['time'] = sprintf('%d:%02d.%03d', intdiv($ms, 60000), intdiv($ms % 60000, 1000), $ms % 1000);
    return $row;
}

function handleDbError(PDOException $e): void
{
    if (($e->errorInfo[1] ?? null) === 1452) {
        respond(422, ['error' => 'driver_id, track_id or car_id does not exist']);
    }
        if (($e->errorInfo[1] ?? null) === 1062) {
        respond(409, ['error' => 'This driver already has a lap time for this track on that date']);
    }
    respond(500, ['error' => 'Server error']);
}

$pdo = getPdo();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare(LAP_SELECT . ' WHERE lt.id = :id');
            $stmt->execute(['id' => requireId()]);
            $row = $stmt->fetch();
            if (!$row) {
                respond(404, ['error' => 'Lap time not found']);
            }
            respond(200, withTime($row));
        }

        $where = [];
        $params = [];
        foreach (['driver_id', 'track_id', 'car_id'] as $filter) {
            if (isset($_GET[$filter])) {
                $value = filter_var($_GET[$filter], FILTER_VALIDATE_INT, POSITIVE_INT);
                if (!$value) {
                    respond(400, ['error' => "$filter must be a positive integer"]);
                }
                $where[] = "lt.$filter = :$filter";
                $params[$filter] = $value;
            }
        }

        $limit = min(100, max(1, (int) ($_GET['limit'] ?? 50)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        $sql = LAP_SELECT
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY lt.time_ms ASC LIMIT $limit OFFSET $offset";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        respond(200, array_map('withTime', $stmt->fetchAll()));

    case 'POST':
        $values = validateLap(readJsonBody());
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO lap_times (driver_id, track_id, car_id, time_ms, set_on)
                 VALUES (:driver_id, :track_id, :car_id, :time_ms, :set_on)'
            );
            $stmt->execute($values);
        } catch (PDOException $e) {
            handleDbError($e);
        }
        respond(201, ['id' => (int) $pdo->lastInsertId()]);

    case 'PUT':
        $id = requireId();
        $values = validateLap(readJsonBody());

        $check = $pdo->prepare('SELECT 1 FROM lap_times WHERE id = :id');
        $check->execute(['id' => $id]);
        if (!$check->fetch()) {
            respond(404, ['error' => 'Lap time not found']);
        }

        try {
            $stmt = $pdo->prepare(
                'UPDATE lap_times
                 SET driver_id = :driver_id, track_id = :track_id, car_id = :car_id,
                     time_ms = :time_ms, set_on = :set_on
                 WHERE id = :id'
            );
            $stmt->execute($values + ['id' => $id]);
        } catch (PDOException $e) {
            handleDbError($e);
        }
        respond(200, ['id' => $id]);

    case 'DELETE':
        $stmt = $pdo->prepare('DELETE FROM lap_times WHERE id = :id');
        $stmt->execute(['id' => requireId()]);
        if ($stmt->rowCount() === 0) {
            respond(404, ['error' => 'Lap time not found']);
        }
        respond(204);

    default:
        header('Allow: GET, POST, PUT, DELETE');
        respond(405, ['error' => 'Method not allowed']);
}