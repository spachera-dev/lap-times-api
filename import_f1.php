<?php
// Usage: C:\xampp\php\php.exe import_f1.php [season]

if (PHP_SAPI !== 'cli') {
    exit('Run this script from the command line.');
}

require __DIR__ . '/db.php';

const API_BASE = 'https://api.jolpi.ca/ergast/f1';

function fetchJson(string $path, array $query = []): array
{
    $url = API_BASE . $path . ($query ? '?' . http_build_query($query) : '');

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_USERAGENT      => 'lap-times-api-portfolio',
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($body === false || $status !== 200) {
        throw new RuntimeException("Request failed ($status): $url");
    }

    usleep(500000); // be polite with a free community API

    $data = json_decode($body, true);
    if (!isset($data['MRData'])) {
        throw new RuntimeException("Unexpected response: $url");
    }
    return $data['MRData'];
}

function fetchPages(string $path, callable $extract): array
{
    $items = [];
    $offset = 0;
    do {
        $mr = fetchJson($path, ['limit' => 100, 'offset' => $offset]);
        $items = array_merge($items, $extract($mr));
        $offset += 100;
    } while ($offset < (int) $mr['total']);
    return $items;
}

function parseLapTime(?string $time): ?int
{
    if (!$time || !preg_match('/^(\d+):(\d{2})\.(\d{3})$/', $time, $m)) {
        return null;
    }
    return ((int) $m[1]) * 60000 + ((int) $m[2]) * 1000 + (int) $m[3];
}

function idMap(PDO $pdo, string $table): array
{
    $map = [];
    foreach ($pdo->query("SELECT id, external_id FROM $table") as $row) {
        $map[$row['external_id']] = (int) $row['id'];
    }
    return $map;
}

$season = $argv[1] ?? '2026';
if (!preg_match('/^\d{4}$/', $season)) {
    fwrite(STDERR, "Invalid season\n");
    exit(1);
}

$pdo = getPdo();

echo "Importing drivers...\n";
$stmt = $pdo->prepare(
    'INSERT INTO drivers (external_id, name, country) VALUES (:id, :name, :country)
     ON DUPLICATE KEY UPDATE name = VALUES(name), country = VALUES(country)'
);
foreach (fetchPages("/$season/drivers.json", fn($mr) => $mr['DriverTable']['Drivers']) as $d) {
    $stmt->execute([
        'id'      => $d['driverId'],
        'name'    => $d['givenName'] . ' ' . $d['familyName'],
        'country' => $d['nationality'] ?? null,
    ]);
}

echo "Importing teams...\n";
$stmt = $pdo->prepare(
    'INSERT INTO cars (external_id, name, class) VALUES (:id, :name, :class)
     ON DUPLICATE KEY UPDATE name = VALUES(name), class = VALUES(class)'
);
foreach (fetchPages("/$season/constructors.json", fn($mr) => $mr['ConstructorTable']['Constructors']) as $c) {
    $stmt->execute(['id' => $c['constructorId'], 'name' => $c['name'], 'class' => "F1 $season"]);
}

echo "Importing circuits...\n";
$stmt = $pdo->prepare(
    'INSERT INTO tracks (external_id, name, country) VALUES (:id, :name, :country)
     ON DUPLICATE KEY UPDATE name = VALUES(name), country = VALUES(country)'
);
foreach (fetchPages("/$season/circuits.json", fn($mr) => $mr['CircuitTable']['Circuits']) as $c) {
    $stmt->execute([
        'id'      => $c['circuitId'],
        'name'    => $c['circuitName'],
        'country' => $c['Location']['country'] ?? null,
    ]);
}

$drivers = idMap($pdo, 'drivers');
$cars    = idMap($pdo, 'cars');
$tracks  = idMap($pdo, 'tracks');

echo "Importing qualifying lap times...\n";
$stmt = $pdo->prepare(
    'INSERT INTO lap_times (driver_id, track_id, car_id, time_ms, set_on)
     VALUES (:driver_id, :track_id, :car_id, :time_ms, :set_on)
     ON DUPLICATE KEY UPDATE car_id = VALUES(car_id), time_ms = VALUES(time_ms)'
);

$imported = 0;
$skipped = 0;
$races = fetchPages("/$season/qualifying.json", fn($mr) => $mr['RaceTable']['Races']);

foreach ($races as $race) {
    $trackId = $tracks[$race['Circuit']['circuitId']] ?? null;

    foreach ($race['QualifyingResults'] ?? [] as $result) {
        $times = array_filter([
            parseLapTime($result['Q1'] ?? null),
            parseLapTime($result['Q2'] ?? null),
            parseLapTime($result['Q3'] ?? null),
        ]);
        $driverId = $drivers[$result['Driver']['driverId']] ?? null;
        $carId = $cars[$result['Constructor']['constructorId']] ?? null;

        if (!$times || !$trackId || !$driverId || !$carId) {
            $skipped++;
            continue;
        }

        $stmt->execute([
            'driver_id' => $driverId,
            'track_id'  => $trackId,
            'car_id'    => $carId,
            'time_ms'   => min($times),
            'set_on'    => $race['date'],
        ]);
        $imported++;
    }
}

echo "Done. Lap times imported: $imported, skipped: $skipped\n";