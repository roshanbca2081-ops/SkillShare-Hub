<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/payment-gateways.php';

$checks = [];
function addCheck(&$checks, $name, $passed, $detail = '')
{
    $checks[] = ['name' => $name, 'passed' => (bool)$passed, 'detail' => $detail];
}

foreach ([
    'users', 'courses', 'sessions', 'bookings', 'payments', 'enrollments',
    'notifications', 'session_attendance', 'resources', 'assignments',
] as $table) {
    addCheck($checks, "Table: {$table}", (bool)$pdo->query("SHOW TABLES LIKE " . $pdo->quote($table))->fetchColumn());
}

$mentorStatus = (bool)$pdo->query("SHOW COLUMNS FROM users LIKE 'mentor_status'")->fetchColumn();
addCheck($checks, 'Mentor approval columns', $mentorStatus);

foreach ([
    'uploads', 'uploads/profiles', 'uploads/assignments', 'uploads/messages', 'uploads/resources',
] as $directory) {
    addCheck($checks, "Upload directory: {$directory}", is_dir(__DIR__ . '/../' . $directory) && is_writable(__DIR__ . '/../' . $directory));
}

addCheck($checks, 'eSewa configuration', paymentGatewayReady('esewa'), paymentGatewayReady('esewa') ? 'configured' : 'requires merchant credentials');
addCheck($checks, 'Khalti configuration', paymentGatewayReady('khalti'), paymentGatewayReady('khalti') ? 'configured' : 'requires merchant credentials');
addCheck($checks, 'HTTPS/payment origin', !empty($paymentConfig['base_url']), $paymentConfig['base_url'] !== '' ? $paymentConfig['base_url'] : 'base_url not configured');

$failed = 0;
foreach ($checks as $check) {
    echo ($check['passed'] ? '[PASS] ' : '[FAIL] ') . $check['name'];
    if ($check['detail'] !== '') {
        echo ' - ' . $check['detail'];
    }
    echo PHP_EOL;
    if (!$check['passed']) {
        $failed++;
    }
}

echo PHP_EOL . 'Checks: ' . count($checks) . ', Failed: ' . $failed . PHP_EOL;
exit($failed === 0 ? 0 : 1);
