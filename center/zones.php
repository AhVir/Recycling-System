<?php 
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('center');
header('Location: overview.php');
exit;
$pageTitle = 'Pickup Zones';
$role = 'center';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/center-sidebar.php';

$db = getDbConnection();
$centerId = (int) ($_SESSION['user_id'] ?? 0);
$success = '';
$viewZoneId = (int) ($_GET['view_zone'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_zone') {
        $zoneName = trim($_POST['zone_name'] ?? '');
        $city = trim($_POST['city'] ?? '');
        if ($zoneName === '' || $city === '') {
            $success = 'Zone name and city are required.';
        }
        if ($zoneName !== '' && $city !== '') {
        $ok = dbExecute(
            $db,
            "INSERT INTO pickup_zones (name, city, status, requested_by, created_at) VALUES (?, ?, 'PENDING', ?, NOW())",
            'ssi',
            [$zoneName, $city, $centerId]
        );
        $success = $ok ? 'Zone request submitted.' : 'Unable to submit zone request.';
        }
    }

    if ($action === 'edit_zone') {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        $zoneName = trim($_POST['zone_name'] ?? '');
        $city = trim($_POST['city'] ?? '');
        if ($zoneName === '' || $city === '') {
            $success = 'Zone name and city are required.';
        }
        $ok = $zoneName !== '' && $city !== '' && dbExecute($db, "UPDATE pickup_zones SET name = ?, city = ? WHERE id = ?", 'ssi', [$zoneName, $city, $zoneId]);
        $success = $ok ? 'Zone updated.' : 'Unable to update zone.';
    }
}

$zones = dbFetchAll(
    $db,
    "SELECT pz.id, pz.name, pz.city, pz.status, COUNT(za.collector_id) AS collectors
     FROM pickup_zones pz
     LEFT JOIN zone_assignments za ON za.zone_id = pz.id
     GROUP BY pz.id
     ORDER BY pz.created_at DESC"
);
$viewZone = null;
if ($viewZoneId > 0) {
    $viewZone = dbFetchOne(
        $db,
        "SELECT pz.id, pz.name, pz.city, pz.status, COUNT(za.collector_id) AS collectors
         FROM pickup_zones pz
         LEFT JOIN zone_assignments za ON za.zone_id = pz.id
         WHERE pz.id = ?
         GROUP BY pz.id",
        'i',
        [$viewZoneId]
    );
}
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-display text-3xl text-slate-900">Pickup Zones</h1>
            <p class="text-sm text-slate-500">Manage service zones</p>
        </div>
        <a href="#zone-request" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700">
                Add Zone
        </a>
    </div>
    <?php if ($success): ?>
        <p class="text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <?php if ($viewZone): ?>
        <p class="text-sm text-slate-600">Zone #<?php echo (int) $viewZone['id']; ?>: <?php echo htmlspecialchars($viewZone['name'], ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars($viewZone['city'], ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars($viewZone['status'], ENT_QUOTES, 'UTF-8'); ?>.</p>
    <?php endif; ?>
    <form id="zone-request" method="POST" class="grid gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 md:grid-cols-2">
        <input type="hidden" name="action" value="add_zone">
        <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="zone_name" placeholder="Zone name" required>
        <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="city" placeholder="City" required>
        <div class="md:col-span-2">
            <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700" type="submit">Submit Zone Request</button>
        </div>
    </form>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-3 font-semibold">Zone Name</th>
                    <th class="px-3 py-3 font-semibold">City</th>
                    <th class="px-3 py-3 font-semibold">Collectors</th>
                    <th class="px-3 py-3 font-semibold">Status</th>
                    <th class="px-3 py-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$zones): ?>
                    <tr>
                        <td class="px-3 py-3 text-slate-700" colspan="5">No zones created yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($zones as $zone): ?>
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-900"><?php echo htmlspecialchars($zone['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($zone['city'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo (int) $zone['collectors']; ?></td>
                            <td class="px-3 py-3">
                                <span class="rounded-full px-2 py-1 text-xs bg-emerald-100 text-emerald-700">
                                    <?php echo htmlspecialchars($zone['status'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex gap-2">
                                    <form method="GET">
                                        <input type="hidden" name="view_zone" value="<?php echo (int) $zone['id']; ?>">
                                        <button class="text-emerald-600 hover:text-emerald-700 text-xs font-semibold" type="submit">View</button>
                                    </form>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="edit_zone">
                                        <input type="hidden" name="zone_id" value="<?php echo (int) $zone['id']; ?>">
                                        <input type="hidden" name="zone_name" value="<?php echo htmlspecialchars($zone['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="city" value="<?php echo htmlspecialchars($zone['city'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button class="text-blue-600 hover:text-blue-700 text-xs font-semibold" type="submit">Edit</button>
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
