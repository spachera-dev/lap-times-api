<?php
require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$rows = getPdo()->query('SELECT id, name, country FROM tracks ORDER BY name')->fetchAll();

echo json_encode($rows, JSON_UNESCAPED_UNICODE);