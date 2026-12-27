<?php
$page_title = 'Mentor Approvals';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/auth.php';
requireAdmin();

$filter = strtolower(trim((string)($_GET['status'] ?? 'pending')));
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $filter = 'pending';
}

$where = "role = 'mentor'";
$params = [];
if ($filter !== 'all') {
    $where .= ' AND mentor_status = ?';
    $params[] = $filter;
}

$stmt = $pdo->prepare("SELECT id, full_name, email, phone, mentor_status, created_at, mentor_approved_at
                       FROM users
                       WHERE $where
                       ORDER BY created_at DESC");
$stmt->execute($params);
$mentors = $stmt->fetchAll();

$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'mentor' AND mentor_status = 'pending'")->fetchColumn();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="admin-shell">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <div class="admin-topbar">
            <div><h1 class="admin-title">Mentor Approvals</h1><p class="admin-subtitle">Review new mentor applications.</p></div>
            <?php if ($pendingCount > 0): ?><span class="badge bg-warning text-dark"><?php echo $pendingCount; ?> pending</span><?php endif; ?>
        </div>

        <div class="admin-card mb-3">
            <div class="d-flex gap-2 flex-wrap">
                <?php foreach (['pending', 'approved', 'rejected', 'all'] as $option): ?>
                    <a class="btn btn-sm <?php echo $filter === $option ? 'btn-primary' : 'btn-outline-primary'; ?>" href="index.php?status=<?php echo $option; ?>"><?php echo ucfirst($option); ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="admin-card admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Mentor</th><th>Email</th><th>Phone</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($mentors as $mentor): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($mentor['full_name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td><?php echo htmlspecialchars($mentor['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($mentor['phone'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="badge bg-<?php echo $mentor['mentor_status'] === 'approved' ? 'success' : ($mentor['mentor_status'] === 'rejected' ? 'danger' : 'warning text-dark'); ?>"><?php echo ucfirst($mentor['mentor_status'] ?? 'pending'); ?></span></td>
                        <td><?php echo htmlspecialchars(date('M d, Y', strtotime($mentor['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if ($mentor['mentor_status'] !== 'approved'): ?>
                                <form method="POST" action="approve.php" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int)$mentor['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($mentor['mentor_status'] !== 'rejected'): ?>
                                <form method="POST" action="reject.php" class="d-inline" onsubmit="return confirm('Reject this mentor application?')">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int)$mentor['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$mentors): ?><tr><td colspan="6" class="text-center text-muted py-4">No mentor applications found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
