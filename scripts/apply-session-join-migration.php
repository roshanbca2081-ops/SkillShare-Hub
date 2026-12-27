<?php
require __DIR__ . '/../config/database.php';
$table = $pdo->query("SHOW TABLES LIKE 'session_attendance'")->fetchColumn();
if (!$table) {
    $pdo->exec("CREATE TABLE session_attendance (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        session_id INT UNSIGNED NOT NULL,
        fresher_id INT UNSIGNED NULL,
        mentor_id INT UNSIGNED NULL,
        role ENUM('mentor','fresher') NOT NULL,
        joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        left_at DATETIME NULL DEFAULT NULL,
        INDEX idx_session_attendance_session_joined (session_id, joined_at),
        INDEX idx_session_attendance_role (role)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "Created session_attendance.\n";
} else {
    echo "session_attendance already exists.\n";
}
