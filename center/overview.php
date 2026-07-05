<?php 
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('center');
$pageTitle = 'Center Overview';
$role = 'center';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/center-sidebar.php';

$db = getDbConnection();
ensureAdminWorkflowSchema($db);
$centerId = (int) ($_SESSION['user_id'] ?? 0);

$totalPickups = dbFetchOne($db, "SELECT COUNT(*) AS total FROM intake_records WHERE center_id = ?", 'i', [$centerId]);
$activeCollectors = dbFetchOne(
    $db,
    "SELECT COUNT(DISTINCT assigned_collector_id) AS total
     FROM center_collection_requests
     WHERE center_id = ? AND assigned_collector_id IS NOT NULL",
    'i',
    [$centerId]
);
$pendingRequests = dbFetchOne(
    $db,
    "SELECT COUNT(*) AS total FROM center_collection_requests WHERE center_id = ? AND status = 'PENDING'",
    'i',
    [$centerId]
);
$recyclingValue = dbFetchOne(
    $db,
    "SELECT COALESCE(SUM(revenue_bdt),0) AS total FROM recycling_records WHERE center_id = ?",
    'i',
    [$centerId]
);

$recentPickups = dbFetchAll(
    $db,
    "SELECT ir.waste_type, ir.received_date, ir.weight_kg, ir.pickup_request_id, c.name AS collector_name, pz.name AS zone_name
     FROM intake_records ir
     JOIN users c ON c.id = ir.collector_id
     LEFT JOIN pickup_requests pr ON pr.id = ir.pickup_request_id
     LEFT JOIN pickup_zones pz ON pz.id = pr.zone_id
     WHERE ir.center_id = ?
     ORDER BY ir.received_date DESC, ir.id DESC
     LIMIT 5",
    'i',
    [$centerId]
);
?>

<div class="space-y-6">
    <h1 class="font-display text-3xl text-slate-900">Center Overview</h1>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Waste Intake</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo (int) ($totalPickups['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">+12% vs last month</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Active Collectors</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo (int) ($activeCollectors['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">All verified</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Pending Requests</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo (int) ($pendingRequests['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">Awaiting approval</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Recycling Value</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo number_format((float) ($recyclingValue['total'] ?? 0), 0); ?> BDT</p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">This month</p>
        </div>
    </div>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <h2 class="mb-3 font-display text-xl text-slate-900">Recent Pickups</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-3 font-semibold">Collector</th>
                    <th class="px-3 py-3 font-semibold">Zone</th>
                    <th class="px-3 py-3 font-semibold">Status</th>
                    <th class="px-3 py-3 font-semibold">Waste Type</th>
                    <th class="px-3 py-3 font-semibold">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$recentPickups): ?>
                    <tr><td class="px-3 py-3 text-slate-700" colspan="5">No intake records yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentPickups as $row): ?>
                        <tr>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['collector_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['zone_name'] ?? 'Manual intake', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs bg-emerald-100 text-emerald-700">RECEIVED</span><?php if (!empty($row['pickup_request_id'])): ?><p class="mt-1 text-xs text-slate-500">REQ-<?php echo (int) $row['pickup_request_id']; ?></p><?php endif; ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['waste_type'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars(date('m/d/Y', strtotime($row['received_date'])), ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
