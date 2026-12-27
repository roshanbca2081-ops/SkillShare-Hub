<?php
$page_title = 'Mentor Approval Pending';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('mentor');

$userId = getUserId();
$stmt = $pdo->prepare("SELECT full_name, mentor_status FROM users WHERE id = ? AND role = 'mentor' LIMIT 1");
$stmt->execute([$userId]);
$mentor = $stmt->fetch();
$status = $mentor['mentor_status'] ?? 'pending';

if ($status === 'approved') {
    redirect('dashboard.php');
}

$isRejected = $status === 'rejected';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isRejected ? 'Mentor Application Rejected' : 'Mentor Approval Pending'; ?> - SkillShare Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm text-center p-4 p-md-5">
                <div class="display-5 mb-3 <?php echo $isRejected ? 'text-danger' : 'text-warning'; ?>">
                    <i class="fas fa-<?php echo $isRejected ? 'circle-xmark' : 'clock'; ?>"></i>
                </div>
                <h1 class="h3 mb-3"><?php echo $isRejected ? 'Application Rejected' : 'Approval Pending'; ?></h1>
                <p class="text-muted mb-4">
                    <?php if ($isRejected): ?>
                        Your mentor application was not approved. You can contact an administrator for more information.
                    <?php else: ?>
                        Hello <?php echo htmlspecialchars($mentor['full_name'] ?? getUserName(), ENT_QUOTES, 'UTF-8'); ?>. Your mentor account is waiting for administrator approval. Mentor features will become available after approval.
                    <?php endif; ?>
                </p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="../index.php" class="btn btn-outline-secondary">View Main Site</a>
                    <a href="../logout.php" class="btn btn-primary">Logout</a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
