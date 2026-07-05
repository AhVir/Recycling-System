<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('waste-collector');
$pageTitle = 'Notifications';
$role = 'waste-collector';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/waste-collector-sidebar.php';

$db = getDbConnection();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$notifications = dbFetchAll(
    $db,
    'SELECT title, body, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10',
    'i',
    [$userId]
);
?>

<div class="space-y-6">
    <div>
        <h1 class="font-display text-3xl text-slate-900">Notifications</h1>
        <p class="text-sm text-slate-500">Your important alerts</p>
    </div>

    <div class="space-y-3">
        <?php if (!$notifications): ?>
            <div class="rounded-2xl border border-emerald-100 bg-gradient-to-r from-emerald-50 to-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="font-semibold text-slate-900">No notifications yet</p>
                        <p class="text-sm text-slate-600 mt-1">You are all caught up.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $note): ?>
                <div class="rounded-2xl border border-emerald-100 bg-gradient-to-r from-emerald-50 to-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($note['title'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="text-sm text-slate-600 mt-1"><?php echo htmlspecialchars($note['body'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="text-xs text-slate-500 mt-2"><?php echo htmlspecialchars(date('m/d/Y, h:i A', strtotime($note['created_at'])), ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
