<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('resident');
$pageTitle = 'Notifications';
$role = 'resident';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/resident-sidebar.php';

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
    <p class="text-sm text-slate-500">Recent system updates and alerts</p>
  </div>

  <div class="space-y-3">
    <?php if (!$notifications): ?>
      <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <p class="text-sm font-semibold text-slate-900">No notifications yet</p>
        <p class="mt-1 text-sm text-slate-600">You are all caught up for now.</p>
      </div>
    <?php else: ?>
      <?php foreach ($notifications as $note): ?>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
          <p class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($note['title'], ENT_QUOTES, 'UTF-8'); ?></p>
          <p class="mt-1 text-sm text-slate-600"><?php echo htmlspecialchars($note['body'], ENT_QUOTES, 'UTF-8'); ?></p>
          <p class="mt-2 text-xs text-slate-500"><?php echo htmlspecialchars(date('m/d/Y, h:i A', strtotime($note['created_at'])), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
