<?php
require __DIR__ . '/../config/database.php';
$columns = $pdo->query('SHOW COLUMNS FROM sessions')->fetchAll();
echo json_encode(array_map(fn($row) => $row['Field'], $columns), JSON_PRETTY_PRINT), PHP_EOL;
