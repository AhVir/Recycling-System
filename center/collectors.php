<?php 
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('center');
$pageTitle = 'Collectors';
$role = 'center';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/center-sidebar.php';

$db = getDbConnection();
$centerId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';
$viewRequestId = (int) ($_GET['view_request'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'request_collector') {
    $wasteType = trim($_POST['waste_type'] ?? '');
    $weightKg = (float) ($_POST['weight_kg'] ?? 0);
    $estimatedValue = (float) ($_POST['estimated_value_bdt'] ?? 0);
    $requestedDate = trim($_POST['pickup_date'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($wasteType === '' || $requestedDate === '') {
        $error = 'Waste type and pickup date are required.';
    } elseif ($requestedDate < date('Y-m-d')) {
        $error = 'Pickup date cannot be in the past.';
    } elseif ($weightKg <= 0 || $estimatedValue < 0) {
        $error = 'Weight must be greater than zero and estimated value cannot be negative.';
    }

    if (!$error) {
    $ok = dbExecute(
        $db,
        "INSERT INTO center_collection_requests (center_id, waste_type, weight_kg, estimated_value_bdt, requested_date, slots, notes, status, created_at)
         VALUES (?, ?, ?, ?, ?, 1, ?, 'PENDING', NOW())",
        'isddss',
        [$centerId, $wasteType, $weightKg, $estimatedValue, $requestedDate, $notes]
    );
    if ($ok) {
        $admin = dbFetchOne($db, "SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
        if ($admin) {
            addNotification($db, (int) $admin['id'], 'Center Pickup Request', 'A recycling center requested a collector.');
        }
    }
    $success = $ok ? 'Collector request submitted.' : 'Unable to submit request.';
    }
}

$collectorRows = dbFetchAll(
    $db,
    "SELECT ccr.id, ccr.status, ccr.requested_date, ccr.time_slot, ccr.waste_type, ccr.weight_kg, ccr.estimated_value_bdt, ccr.slots, u.name, u.email
     FROM center_collection_requests ccr
     LEFT JOIN users u ON u.id = ccr.assigned_collector_id
     WHERE ccr.center_id = ?
     ORDER BY ccr.created_at DESC",
    'i',
    [$centerId]
);

$viewRequest = null;
if ($viewRequestId > 0) {
    $viewRequest = dbFetchOne(
        $db,
        "SELECT ccr.id, ccr.status, ccr.requested_date, ccr.time_slot, ccr.waste_type, ccr.weight_kg, ccr.estimated_value_bdt, ccr.slots, u.name, u.email
         FROM center_collection_requests ccr
         LEFT JOIN users u ON u.id = ccr.assigned_collector_id
         WHERE ccr.center_id = ? AND ccr.id = ?",
        'ii',
        [$centerId, $viewRequestId]
    );
}
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-display text-3xl text-slate-900">Collectors</h1>
            <p class="text-sm text-slate-500">Manage waste collectors</p>
        </div>
        <a href="#collection-request" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700">
                Add Collector
        </a>
    </div>
    <?php if ($error): ?>
        <p class="text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php elseif ($success): ?>
        <p class="text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <?php if ($viewRequest): ?>
        <p class="text-sm text-slate-600">Request #<?php echo (int) $viewRequest['id']; ?>: <?php echo htmlspecialchars($viewRequest['waste_type'], ENT_QUOTES, 'UTF-8'); ?>, <?php echo number_format((float) $viewRequest['weight_kg'], 1); ?> kg, <?php echo htmlspecialchars($viewRequest['status'], ENT_QUOTES, 'UTF-8'); ?><?php echo $viewRequest['time_slot'] ? ' at ' . htmlspecialchars($viewRequest['time_slot'], ENT_QUOTES, 'UTF-8') : ''; ?>.</p>
    <?php endif; ?>

    <form id="collection-request" method="POST" class="grid gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 md:grid-cols-2">
        <input type="hidden" name="action" value="request_collector">
        <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="waste_type" placeholder="Waste type" required>
        <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="number" step="0.01" min="0.01" name="weight_kg" placeholder="Weight" required>
        <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="number" step="0.01" min="0" name="estimated_value_bdt" placeholder="Estimated value" required>
        <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="date" name="pickup_date" min="<?php echo date('Y-m-d'); ?>" required>
        <textarea class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 md:col-span-2" name="notes" placeholder="Notes"></textarea>
        <div class="md:col-span-2">
            <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700" type="submit">Submit Collection Request</button>
        </div>
    </form>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-3 font-semibold">Name</th>
                    <th class="px-3 py-3 font-semibold">Email</th>
                    <th class="px-3 py-3 font-semibold">Time Slot</th>
                    <th class="px-3 py-3 font-semibold">Status</th>
                    <th class="px-3 py-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$collectorRows): ?>
                    <tr>
                        <td class="px-3 py-3 text-slate-700" colspan="5">No collector requests yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($collectorRows as $row): ?>
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-900"><?php echo htmlspecialchars($row['name'] ?? 'Pending Assignment', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['email'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['time_slot'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs bg-emerald-100 text-emerald-700"><?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="px-3 py-3">
                                <div class="flex gap-2">
                                    <form method="GET">
                                        <input type="hidden" name="view_request" value="<?php echo (int) $row['id']; ?>">
                                        <button class="text-emerald-600 hover:text-emerald-700 text-xs font-semibold" type="submit">View</button>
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
