<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('waste-collector');
$pageTitle = 'History';
$role = 'waste-collector';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/waste-collector-sidebar.php';

$db = getDbConnection();
$collectorId = (int) ($_SESSION['user_id'] ?? 0);
$history = dbFetchAll(
    $db,
    "SELECT pr.updated_at, u.name AS resident_name, pz.name AS zone_name, pr.status
     FROM pickup_requests pr
     JOIN users u ON u.id = pr.resident_id
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     WHERE pr.assigned_collector_id = ? AND pr.status = 'COLLECTED'
     ORDER BY pr.updated_at DESC",
    'i',
    [$collectorId]
);
?>

<div class="space-y-6">
    <div>
        <h1 class="font-display text-3xl text-slate-900">History</h1>
        <p class="text-sm text-slate-500">Past pickups and earnings</p>
    </div>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-3 font-semibold">Date</th>
                    <th class="px-3 py-3 font-semibold">Resident</th>
                    <th class="px-3 py-3 font-semibold">Zone</th>
                    <th class="px-3 py-3 font-semibold">Status</th>
                    <th class="px-3 py-3 font-semibold">Earning</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$history): ?>
                    <tr>
                        <td class="px-3 py-3 text-slate-700" colspan="5">No completed pickups yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($history as $row): ?>
                        <tr>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars(date('m/d/Y', strtotime($row['updated_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['resident_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['zone_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs bg-emerald-100 text-emerald-700">COMPLETED</span></td>
                            <td class="px-3 py-3 text-slate-700">—</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
