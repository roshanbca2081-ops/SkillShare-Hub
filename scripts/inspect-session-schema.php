<?php
require __DIR__ . '/../config/database.php';
$tables = $pdo->query("SHOW TABLES LIKE 'session_attendance'")->fetchAll();
if ($tables) {
    echo json_encode($pdo->query('SHOW COLUMNS FROM session_attendance')->fetchAll(), JSON_PRETTY_PRINT), PHP_EOL;
} else {
    echo "session_attendance missing\n";
}
