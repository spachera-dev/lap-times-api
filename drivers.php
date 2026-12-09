<?php
require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getPdo();
$drivers = $pdo->query('SELECT id, name, country FROM drivers ORDER BY name')->fetchAll();

echo json_encode($drivers);