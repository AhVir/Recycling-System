<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('admin');
$pageTitle = 'Smart Waste System - Zones';
$role = 'admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$db = getDbConnection();
$adminId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete_zone') {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        $inUse = dbFetchOne($db, 'SELECT COUNT(*) AS total FROM pickup_requests WHERE zone_id = ?', 'i', [$zoneId]);
        if ((int) ($inUse['total'] ?? 0) > 0) {
            $error = 'Zone has pickup requests and cannot be deleted.';
        } else {
            dbExecute($db, 'DELETE FROM zone_assignments WHERE zone_id = ?', 'i', [$zoneId]);
            $ok = dbExecute($db, 'DELETE FROM pickup_zones WHERE id = ?', 'i', [$zoneId]);
            $success = $ok ? 'Zone deleted.' : 'Unable to delete zone.';
        }
    }

    if ($action === 'assign_zone_collector') {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        $collectorId = (int) ($_POST['collector_id'] ?? 0);
        $collector = dbFetchOne($db, "SELECT id FROM users WHERE id = ? AND role = 'waste-collector' AND is_active = 1 AND approval_status = 'APPROVED'", 'i', [$collectorId]);
        if (!$collector) {
            $error = 'Choose an active collector.';
        } else {
            $ok = dbExecute(
                $db,
                'INSERT IGNORE INTO zone_assignments (zone_id, collector_id, assigned_by, assigned_at) VALUES (?, ?, ?, NOW())',
                'iii',
                [$zoneId, $collectorId, $adminId]
            );
            $success = $ok ? 'Collector assigned to zone.' : 'Unable to assign collector.';
        }
    }
}

$zones = dbFetchAll(
    $db,
    "SELECT pz.id, pz.name, pz.city,
            COALESCE(GROUP_CONCAT(DISTINCT u.name ORDER BY u.name SEPARATOR ', '), '') AS collectors
     FROM pickup_zones pz
     LEFT JOIN zone_assignments za ON za.zone_id = pz.id
     LEFT JOIN users u ON u.id = za.collector_id
     GROUP BY pz.id
     ORDER BY pz.created_at DESC"
);
$collectors = dbFetchAll($db, "SELECT id, name FROM users WHERE role = 'waste-collector' AND is_active = 1 AND approval_status = 'APPROVED' ORDER BY name ASC");
?>
<div class="space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="font-display text-3xl">Pickup Zones</h1>
            <a href="overview.php" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 bg-brand-600 text-white hover:bg-brand-700 shadow-glow">Pending Zone Requests</a>
        </div>
        <?php if ($error): ?>
            <p class="text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <div class="mb-4 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-slate-600">
                New zone proposals are reviewed from the admin overview. Use this page to manage approved zones and collector coverage.
            </div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-3 font-semibold">Zone Name</th><th class="px-3 py-3 font-semibold">City</th><th class="px-3 py-3 font-semibold">Collectors</th><th class="px-3 py-3 font-semibold">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$zones): ?>
                        <tr><td class="px-3 py-3 text-slate-700" colspan="4">No zones created yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($zones as $zone): ?>
                            <tr>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($zone['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($zone['city'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($zone['collectors'] ?: 'Unassigned', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700">
                                    <div class="flex flex-wrap gap-2">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="assign_zone_collector">
                                            <input type="hidden" name="zone_id" value="<?php echo (int) $zone['id']; ?>">
                                            <select class="rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500" name="collector_id" required>
                                                <option value="">Collector</option>
                                                <?php foreach ($collectors as $collector): ?>
                                                    <option value="<?php echo (int) $collector['id']; ?>"><?php echo htmlspecialchars($collector['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Assign</button>
                                        </form>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="delete_zone">
                                            <input type="hidden" name="zone_id" value="<?php echo (int) $zone['id']; ?>">
                                            <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
