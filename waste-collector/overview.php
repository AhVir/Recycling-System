<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('waste-collector');
header('Location: tasks.php');
exit;
$pageTitle = 'Collector Overview';
$role = 'waste-collector';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/waste-collector-sidebar.php';

$db = getDbConnection();
$collectorId = (int) ($_SESSION['user_id'] ?? 0);

$assignedCount = dbFetchOne(
    $db,
    "SELECT COUNT(*) AS total FROM pickup_requests WHERE assigned_collector_id = ? AND status IN ('ASSIGNED','ON_THE_WAY','ARRIVED')",
    'i',
    [$collectorId]
);
$completedCount = dbFetchOne(
    $db,
    "SELECT COUNT(*) AS total FROM pickup_requests WHERE assigned_collector_id = ? AND status = 'COLLECTED' AND DATE(updated_at) = CURDATE()",
    'i',
    [$collectorId]
);
$pendingCount = dbFetchOne(
    $db,
    "SELECT COUNT(*) AS total FROM pickup_requests WHERE assigned_collector_id = ? AND status = 'ASSIGNED'",
    'i',
    [$collectorId]
);

$todaysTasks = dbFetchAll(
    $db,
    "SELECT pr.status, pr.created_at, u.name AS resident_name, pz.name AS zone_name
     FROM pickup_requests pr
     JOIN users u ON u.id = pr.resident_id
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     WHERE pr.assigned_collector_id = ? AND DATE(pr.created_at) = CURDATE()
     ORDER BY pr.created_at DESC",
    'i',
    [$collectorId]
);
?>

<div class="space-y-6">
    <h1 class="font-display text-3xl text-slate-900">Overview</h1>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Assigned Tasks</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo (int) ($assignedCount['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">+3 vs yesterday</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Completed Today</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo (int) ($completedCount['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">Good progress</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Pending Requests</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo (int) ($pendingCount['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">Needs attention</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Earnings</p>
            <p class="mt-2 font-display text-2xl text-slate-900">1200 BDT</p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">Today</p>
        </div>
    </div>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <h2 class="mb-3 font-display text-xl text-slate-900">Today's Tasks</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-3 font-semibold">Resident</th>
                    <th class="px-3 py-3 font-semibold">Zone</th>
                    <th class="px-3 py-3 font-semibold">Status</th>
                    <th class="px-3 py-3 font-semibold">Requested At</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$todaysTasks): ?>
                    <tr>
                        <td class="px-3 py-3 text-slate-700" colspan="4">No tasks scheduled today.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($todaysTasks as $task): ?>
                        <tr>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($task['resident_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($task['zone_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs bg-emerald-100 text-emerald-700"><?php echo htmlspecialchars($task['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars(date('m/d/Y, h:i A', strtotime($task['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
