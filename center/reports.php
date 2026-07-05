<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('center');

$db = getDbConnection();
ensureAdminWorkflowSchema($db);
$centerId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'generate_pdf') {
    $range = $_POST['report_range'] ?? 'current_month';
    $processedWhere = 'center_id = ?';
    $intakeWhere = 'center_id = ?';
    $types = 'i';
    $params = [$centerId];
    $rangeLabel = 'Full history';

    if ($range !== 'full_history') {
        $processedWhere .= " AND recorded_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
        $intakeWhere .= " AND received_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')";
        $rangeLabel = 'Current month';
    }

    $intakeRecords = dbFetchAll(
        $db,
        "SELECT ir.waste_type, ir.weight_kg, ir.received_date, ir.notes, ir.pickup_request_id, c.name AS collector_name
         FROM intake_records ir
         JOIN users c ON c.id = ir.collector_id
         WHERE {$intakeWhere}
         ORDER BY ir.received_date ASC, ir.id ASC",
        $types,
        $params
    );
    $processedRecords = dbFetchAll(
        $db,
        "SELECT waste_type, weight_kg, revenue_bdt, recorded_at, notes
         FROM recycling_records
         WHERE {$processedWhere}
         ORDER BY recorded_at ASC, id ASC",
        $types,
        $params
    );
    $summary = dbFetchOne(
        $db,
        "SELECT COALESCE(SUM(weight_kg),0) AS total_weight, COALESCE(SUM(revenue_bdt),0) AS total_revenue,
                MIN(recorded_at) AS start_date, MAX(recorded_at) AS end_date
         FROM recycling_records
         WHERE {$processedWhere}",
        $types,
        $params
    );

    $lines = [
        'Recycling Center Report',
        'Range: ' . $rangeLabel,
        'Date range: ' . (($summary['start_date'] ?? null) ?: 'N/A') . ' to ' . (($summary['end_date'] ?? null) ?: 'N/A'),
        'Processed waste: ' . number_format((float) ($summary['total_weight'] ?? 0), 2) . ' kg',
        'Estimated value: ' . number_format((float) ($summary['total_revenue'] ?? 0), 2) . ' BDT',
        '',
        'Waste Intake Records',
        'Date | Collector | Origin | Waste Type | Weight kg | Notes'
    ];

    if (!$intakeRecords) {
        $lines[] = 'No intake records found for this range.';
    } else {
        foreach ($intakeRecords as $record) {
            $lines[] = $record['received_date'] . ' | ' .
                $record['collector_name'] . ' | ' .
                (!empty($record['pickup_request_id']) ? 'REQ-' . (int) $record['pickup_request_id'] : 'Manual') . ' | ' .
                $record['waste_type'] . ' | ' .
                number_format((float) $record['weight_kg'], 2) . ' | ' .
                ($record['notes'] ?: '-');
        }
    }

    $lines[] = '';
    $lines[] = 'Processed/Recycling Records';
    $lines[] = 'Date | Waste Type | Processed Weight kg | Estimated Value BDT | Notes';
    if (!$processedRecords) {
        $lines[] = 'No processed recycling records found for this range.';
    } else {
        foreach ($processedRecords as $record) {
            $lines[] = $record['recorded_at'] . ' | ' .
                $record['waste_type'] . ' | ' .
                number_format((float) $record['weight_kg'], 2) . ' | ' .
                number_format((float) $record['revenue_bdt'], 2) . ' | ' .
                ($record['notes'] ?: '-');
        }
    }

    sendSimplePdf('recycling-center-report-' . date('Ymd-His') . '.pdf', $lines);
}

$pageTitle = 'Reports';
$role = 'center';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/center-sidebar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_intake') {
    $collectorId = (int) ($_POST['collector_id'] ?? 0);
    $pickupRequestId = (int) ($_POST['pickup_request_id'] ?? 0);
    $wasteType = trim($_POST['waste_type'] ?? '');
    $weightKg = (float) ($_POST['weight_kg'] ?? 0);
    $receivedDate = trim($_POST['received_date'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $collector = dbFetchOne($db, "SELECT id FROM users WHERE id = ? AND role = 'waste-collector' AND is_active = 1 AND approval_status = 'APPROVED'", 'i', [$collectorId]);

    if (!$collector) {
        $error = 'Choose an approved collector.';
    } elseif ($wasteType === '' || $receivedDate === '') {
        $error = 'Waste type and received date are required.';
    } elseif ($receivedDate > date('Y-m-d')) {
        $error = 'Received date cannot be in the future.';
    } elseif ($weightKg <= 0) {
        $error = 'Weight must be greater than zero.';
    }

    if (!$error) {
        $ok = dbExecute(
            $db,
            'INSERT INTO intake_records (center_id, collector_id, pickup_request_id, waste_type, weight_kg, received_date, notes, created_at)
             VALUES (?, ?, NULLIF(?, 0), ?, ?, ?, ?, NOW())',
            'iiisdss',
            [$centerId, $collectorId, $pickupRequestId, $wasteType, $weightKg, $receivedDate, $notes]
        );
        $success = $ok ? 'Intake record added.' : 'Unable to add intake record.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_record') {
    $wasteType = trim($_POST['waste_type'] ?? '');
    $weightKg = (float) ($_POST['weight_kg'] ?? 0);
    $revenue = (float) ($_POST['revenue_bdt'] ?? 0);
    $recordedAt = trim($_POST['recorded_at'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($wasteType === '' || $recordedAt === '') {
        $error = 'Waste type and processed date are required.';
    } elseif ($recordedAt > date('Y-m-d')) {
        $error = 'Processed date cannot be in the future.';
    } elseif ($weightKg <= 0 || $revenue < 0) {
        $error = 'Processed weight must be greater than zero and estimated value cannot be negative.';
    }

    if (!$error) {
        $ok = dbExecute(
            $db,
            'INSERT INTO recycling_records (center_id, waste_type, weight_kg, revenue_bdt, notes, recorded_at, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            'isddss',
            [$centerId, $wasteType, $weightKg, $revenue, $notes, $recordedAt]
        );
        $success = $ok ? 'Processed recycling record added.' : 'Unable to add processed record.';
    }
}

$totalPickups = dbFetchOne($db, "SELECT COUNT(*) AS total FROM intake_records WHERE center_id = ? AND received_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", 'i', [$centerId]);
$totalWaste = dbFetchOne($db, "SELECT COALESCE(SUM(weight_kg), 0) AS total FROM recycling_records WHERE center_id = ? AND recorded_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", 'i', [$centerId]);
$wasteTypes = dbFetchOne($db, "SELECT COUNT(DISTINCT waste_type) AS total FROM recycling_records WHERE center_id = ?", 'i', [$centerId]);
$revenue = dbFetchOne($db, "SELECT COALESCE(SUM(revenue_bdt), 0) AS total FROM recycling_records WHERE center_id = ?", 'i', [$centerId]);

$monthly = dbFetchAll(
    $db,
    "SELECT DATE_FORMAT(recorded_at, '%b %Y') AS month,
            COUNT(*) AS pickups,
            COALESCE(SUM(weight_kg),0) AS total_kg,
            COALESCE(SUM(revenue_bdt),0) AS total_revenue
     FROM recycling_records
     WHERE center_id = ?
     GROUP BY YEAR(recorded_at), MONTH(recorded_at)
     ORDER BY recorded_at DESC
     LIMIT 6",
    'i',
    [$centerId]
);
$intakeRows = dbFetchAll(
    $db,
    "SELECT ir.id, ir.pickup_request_id, ir.waste_type, ir.weight_kg, ir.received_date, ir.notes, c.name AS collector_name
     FROM intake_records ir
     JOIN users c ON c.id = ir.collector_id
     WHERE ir.center_id = ?
     ORDER BY ir.received_date DESC, ir.id DESC
     LIMIT 10",
    'i',
    [$centerId]
);
$processedRows = dbFetchAll(
    $db,
    "SELECT id, waste_type, weight_kg, revenue_bdt, recorded_at, notes
     FROM recycling_records
     WHERE center_id = ?
     ORDER BY recorded_at DESC, id DESC
     LIMIT 10",
    'i',
    [$centerId]
);
$collectors = dbFetchAll($db, "SELECT id, name FROM users WHERE role = 'waste-collector' AND is_active = 1 AND approval_status = 'APPROVED' ORDER BY name ASC");
$deliveredRequests = dbFetchAll(
    $db,
    "SELECT pr.id, pr.waste_type, u.name AS collector_name
     FROM pickup_requests pr
     JOIN users u ON u.id = pr.assigned_collector_id
     WHERE pr.destination_center_id = ?
     ORDER BY pr.updated_at DESC
     LIMIT 30",
    'i',
    [$centerId]
);
?>

<div class="space-y-6">
    <div>
        <h1 class="font-display text-3xl text-slate-900">Reports & Analytics</h1>
        <p class="text-sm text-slate-500">View center intake and recycling performance metrics</p>
    </div>
    <form method="POST" class="flex flex-wrap gap-3">
        <input type="hidden" name="action" value="generate_pdf">
        <select class="rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="report_range">
            <option value="current_month">Current month</option>
            <option value="full_history">Full history</option>
        </select>
        <button class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-glow transition-all hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500" type="submit">Generate PDF Report</button>
    </form>

    <div class="flex flex-wrap gap-3">
        <form method="POST" class="grid w-full gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 md:grid-cols-2">
            <input type="hidden" name="action" value="add_intake">
            <select class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="collector_id" required>
                <option value="">Collector</option>
                <?php foreach ($collectors as $collector): ?>
                    <option value="<?php echo (int) $collector['id']; ?>"><?php echo htmlspecialchars($collector['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
            <select class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="pickup_request_id">
                <option value="0">Origin request optional</option>
                <?php foreach ($deliveredRequests as $request): ?>
                    <option value="<?php echo (int) $request['id']; ?>">REQ-<?php echo (int) $request['id']; ?> · <?php echo htmlspecialchars($request['waste_type'] . ' · ' . $request['collector_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
            <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="waste_type" placeholder="Waste type" required>
            <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="number" step="0.01" min="0.01" name="weight_kg" placeholder="Weight received kg" required>
            <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="date" max="<?php echo date('Y-m-d'); ?>" name="received_date" required>
            <textarea class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 md:col-span-2" name="notes" placeholder="Intake notes"></textarea>
            <div class="md:col-span-2">
                <button class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-glow transition-all hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500" type="submit">Add Intake Record</button>
            </div>
        </form>
        <form method="POST" class="grid w-full gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 md:grid-cols-2">
            <input type="hidden" name="action" value="add_record">
            <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="waste_type" placeholder="Waste type" required>
            <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="number" step="0.01" min="0.01" name="weight_kg" placeholder="Processed weight kg" required>
            <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="number" step="0.01" min="0" name="revenue_bdt" placeholder="Estimated value" required>
            <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="date" max="<?php echo date('Y-m-d'); ?>" name="recorded_at" required>
            <textarea class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 md:col-span-2" name="notes" placeholder="Processing notes"></textarea>
            <div class="md:col-span-2">
                <button class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-glow transition-all hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500" type="submit">Add Processed Record</button>
            </div>
        </form>
        <?php if ($error): ?>
            <p class="text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Waste Intake</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo (int) ($totalPickups['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">This month</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Waste Processed</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo number_format((float) ($totalWaste['total'] ?? 0), 1); ?> kg</p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">This month</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Recycled Items</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo (int) ($wasteTypes['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">Categories</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
            <p class="text-sm text-slate-500">Revenue Generated</p>
            <p class="mt-2 font-display text-2xl text-slate-900"><?php echo number_format((float) ($revenue['total'] ?? 0), 0); ?> BDT</p>
            <p class="mt-1 text-xs font-semibold text-emerald-600">Cumulative</p>
        </div>
    </div>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <h2 class="mb-3 font-display text-xl text-slate-900">Waste Intake Records</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-3 font-semibold">Received Date</th><th class="px-3 py-3 font-semibold">Collector</th><th class="px-3 py-3 font-semibold">Origin</th><th class="px-3 py-3 font-semibold">Waste Type</th><th class="px-3 py-3 font-semibold">Weight</th><th class="px-3 py-3 font-semibold">Notes</th></tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$intakeRows): ?>
                    <tr><td class="px-3 py-3 text-slate-700" colspan="6">No intake records yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($intakeRows as $row): ?>
                        <tr>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['received_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['collector_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo !empty($row['pickup_request_id']) ? 'REQ-' . (int) $row['pickup_request_id'] : 'Manual'; ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['waste_type'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo number_format((float) $row['weight_kg'], 1); ?> kg</td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['notes'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <h2 class="mb-3 font-display text-xl text-slate-900">Processed/Recycling Records</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-3 font-semibold">Processed Date</th><th class="px-3 py-3 font-semibold">Waste Type</th><th class="px-3 py-3 font-semibold">Processed Weight</th><th class="px-3 py-3 font-semibold">Estimated Value</th><th class="px-3 py-3 font-semibold">Notes</th></tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$processedRows): ?>
                    <tr><td class="px-3 py-3 text-slate-700" colspan="5">No processed records yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($processedRows as $row): ?>
                        <tr>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['recorded_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['waste_type'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo number_format((float) $row['weight_kg'], 1); ?> kg</td>
                            <td class="px-3 py-3 text-slate-700"><?php echo number_format((float) $row['revenue_bdt'], 0); ?> BDT</td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['notes'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <h2 class="mb-3 font-display text-xl text-slate-900">Monthly Summary</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr><th class="px-3 py-3 font-semibold">Month</th><th class="px-3 py-3 font-semibold">Records</th><th class="px-3 py-3 font-semibold">Processed Waste (kg)</th><th class="px-3 py-3 font-semibold">Estimated Value</th></tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$monthly): ?>
                    <tr><td class="px-3 py-3 text-slate-700" colspan="4">No records yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($monthly as $row): ?>
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-900"><?php echo htmlspecialchars($row['month'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo (int) $row['pickups']; ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo number_format((float) $row['total_kg'], 1); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo number_format((float) $row['total_revenue'], 0); ?> BDT</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
