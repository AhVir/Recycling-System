<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('admin');
$pageTitle = 'Smart Waste System - Overview';
$role = 'admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$db = getDbConnection();
ensureAdminWorkflowSchema($db);
$adminId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'approve_zone') {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        $ok = dbExecute(
            $db,
            "UPDATE pickup_zones SET status = 'APPROVED', approved_by = ?, approved_at = NOW() WHERE id = ?",
            'ii',
            [$adminId, $zoneId]
        );
        $success = $ok ? 'Zone approved.' : 'Unable to approve zone.';
    }

    if ($action === 'reject_zone') {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        $ok = dbExecute(
            $db,
            "UPDATE pickup_zones SET status = 'REJECTED', approved_by = ?, approved_at = NOW() WHERE id = ?",
            'ii',
            [$adminId, $zoneId]
        );
        $success = $ok ? 'Zone rejected.' : 'Unable to reject zone.';
    }

    if ($action === 'assign_request') {
        $requestId = (int) ($_POST['request_id'] ?? 0);
        $collectorId = (int) ($_POST['collector_id'] ?? 0);
        $request = dbFetchOne($db, 'SELECT id, resident_id, zone_id FROM pickup_requests WHERE id = ?', 'i', [$requestId]);
        $collector = dbFetchOne(
            $db,
            "SELECT u.id
             FROM users u
             JOIN zone_assignments za ON za.collector_id = u.id
             WHERE u.id = ? AND u.role = 'waste-collector' AND u.is_active = 1 AND za.zone_id = ?
             LIMIT 1",
            'ii',
            [$collectorId, (int) ($request['zone_id'] ?? 0)]
        );

        if (!$request) {
            $error = 'Pickup request not found.';
        } elseif (!$collector) {
            $error = 'Choose an active collector assigned to this zone.';
        } else {
            $ok = dbExecute(
                $db,
                "UPDATE pickup_requests
                 SET assigned_collector_id = ?, status = 'ASSIGNED', updated_at = NOW()
                 WHERE id = ?",
                'ii',
                [$collectorId, $requestId]
            );
            if ($ok) {
                dbExecute(
                    $db,
                    "INSERT INTO task_updates (pickup_request_id, collector_id, status, note, created_at)
                     VALUES (?, ?, 'ASSIGNED', 'Collector assigned to pickup request', NOW())",
                    'ii',
                    [$requestId, $collectorId]
                );
                addNotification($db, $collectorId, 'New Pickup Assigned', 'A new pickup request has been assigned to you.');
                addNotification($db, (int) $request['resident_id'], 'Pickup Assigned', 'Your pickup request has been assigned to a collector.');
            }
            $success = $ok ? 'Pickup request assigned.' : 'Unable to assign pickup request.';
        }
    }

    if ($action === 'approve_pending_user') {
        $pendingUserId = (int) ($_POST['pending_user_id'] ?? 0);
        $pendingUser = dbFetchOne($db, "SELECT id, name, role FROM users WHERE id = ? AND role IN ('waste-collector','center') AND approval_status = 'PENDING'", 'i', [$pendingUserId]);
        if (!$pendingUser) {
            $error = 'Pending user not found.';
        } else {
            $ok = dbExecute(
                $db,
                "UPDATE users SET approval_status = 'APPROVED', is_active = 1 WHERE id = ?",
                'i',
                [$pendingUserId]
            );
            if ($ok) {
                addNotification($db, $pendingUserId, 'Account Approved', 'Your account has been approved. You can now sign in.');
            }
            $success = $ok ? 'Pending user approved.' : 'Unable to approve pending user.';
        }
    }

    if ($action === 'decline_pending_user') {
        $pendingUserId = (int) ($_POST['pending_user_id'] ?? 0);
        $pendingUser = dbFetchOne($db, "SELECT id FROM users WHERE id = ? AND role IN ('waste-collector','center') AND approval_status = 'PENDING'", 'i', [$pendingUserId]);
        if (!$pendingUser) {
            $error = 'Pending user not found.';
        } else {
        $ok = dbExecute($db, "UPDATE users SET approval_status = 'DECLINED', is_active = 0 WHERE id = ?", 'i', [$pendingUserId]);
        if ($ok) {
            addNotification($db, $pendingUserId, 'Account Declined', 'Your account approval request was declined.');
        }
        $success = $ok ? 'Pending user declined.' : 'Unable to decline pending user.';
        }
    }

    if ($action === 'approve_center_request') {
        $requestId = (int) ($_POST['center_request_id'] ?? 0);
        $ok = dbExecute(
            $db,
            "UPDATE center_collection_requests SET status = 'APPROVED', approved_by = ? WHERE id = ?",
            'ii',
            [$adminId, $requestId]
        );
        if ($ok) {
            $center = dbFetchOne($db, 'SELECT center_id FROM center_collection_requests WHERE id = ?', 'i', [$requestId]);
            if ($center) {
                addNotification($db, (int) $center['center_id'], 'Center Request Approved', 'Your collector request has been approved.');
            }
        }
        $success = $ok ? 'Center request approved.' : 'Unable to approve request.';
    }

    if ($action === 'assign_center_request') {
        $requestId = (int) ($_POST['center_request_id'] ?? 0);
        $collectorId = (int) ($_POST['collector_id'] ?? 0);
        $zoneId = (int) ($_POST['assigned_zone_id'] ?? 0);
        $timeSlot = trim($_POST['time_slot'] ?? '');
        $request = dbFetchOne($db, 'SELECT id, center_id, requested_date FROM center_collection_requests WHERE id = ?', 'i', [$requestId]);
        $zone = dbFetchOne($db, "SELECT id FROM pickup_zones WHERE id = ? AND status = 'APPROVED'", 'i', [$zoneId]);
        $collector = dbFetchOne(
            $db,
            "SELECT u.id
             FROM users u
             JOIN zone_assignments za ON za.collector_id = u.id
             JOIN pickup_zones pz ON pz.id = za.zone_id
             WHERE u.id = ?
               AND u.role = 'waste-collector'
               AND u.is_active = 1
               AND u.approval_status = 'APPROVED'
               AND za.zone_id = ?
               AND pz.status = 'APPROVED'
             LIMIT 1",
            'ii',
            [$collectorId, $zoneId]
        );

        if (!$request) {
            $error = 'Center request not found.';
        } elseif (!$zone) {
            $error = 'Choose an approved pickup zone.';
        } elseif (!$collector) {
            $error = 'Choose an active collector assigned to the selected zone.';
        } elseif ($timeSlot === '') {
            $error = 'Enter a time slot.';
        } elseif (!preg_match('/^\\d{2}:\\d{2}\\s*-\\s*\\d{2}:\\d{2}$/', $timeSlot)) {
            $error = 'Use time slot format xx:xx - xx:xx.';
        } else {
            $overlap = dbFetchOne(
                $db,
                "SELECT id
                 FROM center_collection_requests
                 WHERE assigned_collector_id = ?
                   AND requested_date = ?
                   AND time_slot = ?
                   AND status IN ('APPROVED','ASSIGNED')
                   AND id <> ?
                 LIMIT 1",
                'issi',
                [$collectorId, $request['requested_date'], $timeSlot, $requestId]
            );
            if ($overlap) {
                $error = 'Collector already has that time slot on this date.';
            }
        }

        if (!$error) {
            $ok = dbExecute(
                $db,
                "UPDATE center_collection_requests
                 SET status = 'ASSIGNED', assigned_collector_id = ?, assigned_zone_id = ?, time_slot = ?
                 WHERE id = ?",
                'iisi',
                [$collectorId, $zoneId, $timeSlot, $requestId]
            );
            if ($ok) {
                addNotification($db, $collectorId, 'Center Pickup Assigned', 'A center pickup has been assigned to you for ' . $timeSlot . '.');
                addNotification($db, (int) $request['center_id'], 'Collection Slot Scheduled', 'A collector has been assigned for ' . $timeSlot . '.');
            }
            $success = $ok ? 'Collector assigned to center request.' : 'Unable to assign collector.';
        }
    }
}

$residentCount = dbFetchOne($db, "SELECT COUNT(*) AS total FROM users WHERE role = 'resident'");
$collectorCount = dbFetchOne($db, "SELECT COUNT(*) AS total FROM users WHERE role = 'waste-collector'");
$requestCount = dbFetchOne($db, 'SELECT COUNT(*) AS total FROM pickup_requests');
$recyclingValue = dbFetchOne($db, 'SELECT COALESCE(SUM(revenue_bdt), 0) AS total FROM recycling_records');

$pendingUsers = dbFetchAll(
    $db,
    "SELECT id, name, email, role, approval_status AS status, verification_document, worker_id, organization_name, created_at
     FROM users
     WHERE role IN ('waste-collector','center')
       AND approval_status = 'PENDING'
     ORDER BY created_at DESC"
);

$zoneRequests = dbFetchAll(
    $db,
    "SELECT pz.id, pz.name, pz.city, pz.status, u.name AS requester
     FROM pickup_zones pz
     JOIN users u ON u.id = pz.requested_by
     ORDER BY pz.created_at DESC"
);

$centerRequests = dbFetchAll(
    $db,
    "SELECT ccr.id, u.name AS center_name, ccr.waste_type, ccr.requested_date, ccr.time_slot, ccr.status, ccr.slots,
            pz.name AS assigned_zone_name
     FROM center_collection_requests ccr
     JOIN users u ON u.id = ccr.center_id
     LEFT JOIN pickup_zones pz ON pz.id = ccr.assigned_zone_id
     ORDER BY ccr.created_at DESC"
);

$pickupAssignments = dbFetchAll(
    $db,
    "SELECT pr.id, pr.status, pr.created_at, pr.pickup_type, pr.pickup_date, pr.preferred_time_slot, pz.id AS zone_id, pz.name AS zone_name, r.name AS resident_name,
            c.name AS collector_name
     FROM pickup_requests pr
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     JOIN users r ON r.id = pr.resident_id
     LEFT JOIN users c ON c.id = pr.assigned_collector_id
     ORDER BY pr.created_at DESC
     LIMIT 10"
);

$activeCollectors = dbFetchAll(
    $db,
    "SELECT u.id, u.name, u.email,
            COALESCE(GROUP_CONCAT(DISTINCT pz.name ORDER BY pz.name SEPARATOR ', '), 'No zone') AS zones,
            (SELECT COUNT(*) FROM pickup_requests pr WHERE pr.assigned_collector_id = u.id AND pr.status IN ('ASSIGNED','ON_THE_WAY','ARRIVED')) +
            (SELECT COUNT(*) FROM center_collection_requests ccr WHERE ccr.assigned_collector_id = u.id AND ccr.status = 'ASSIGNED') AS workload
     FROM users u
     LEFT JOIN zone_assignments za ON za.collector_id = u.id
     LEFT JOIN pickup_zones pz ON pz.id = za.zone_id
     WHERE u.role = 'waste-collector' AND u.is_active = 1 AND u.approval_status = 'APPROVED'
     GROUP BY u.id
     ORDER BY workload ASC, u.name ASC"
);
$approvedZones = dbFetchAll(
    $db,
    "SELECT id, name, city
     FROM pickup_zones
     WHERE status = 'APPROVED'
     ORDER BY name ASC"
);
$timeSlots = ['11:00 - 12:00', '12:00 - 01:00', '02:00 - 03:00'];

$monthBuckets = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime('-' . $i . ' months'));
    $monthBuckets[$key] = [
        'label' => date('M', strtotime($key . '-01')),
        'pickup' => 0
    ];
}

$pickupRows = dbFetchAll(
    $db,
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
     FROM pickup_requests
     WHERE created_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
     GROUP BY ym
     ORDER BY ym ASC"
);
foreach ($pickupRows as $row) {
    $ym = $row['ym'];
    if (isset($monthBuckets[$ym])) {
        $monthBuckets[$ym]['pickup'] = (int) $row['total'];
    }
}

ksort($monthBuckets);

$monthLabels = [];
$pickupSeries = [];
foreach ($monthBuckets as $bucket) {
    $monthLabels[] = $bucket['label'];
    $pickupSeries[] = (int) $bucket['pickup'];
}

$trendValues = array_merge($pickupSeries, [0]);
$trendMax = max($trendValues);
$trendStep = max(10, (int) ceil(max(1, $trendMax) / 3));
$trendStep = (int) (ceil($trendStep / 10) * 10);
$trendScaleMax = max($trendStep * 3, 30);
$minX = 24;
$maxX = 400;
$minY = 70;
$maxY = 220;
$pointCount = count($pickupSeries);
$step = $pointCount > 1 ? ($maxX - $minX) / ($pointCount - 1) : 0;
$pickupPoints = [];
for ($i = 0; $i < $pointCount; $i++) {
    $x = $minX + ($step * $i);
    $pickupY = $maxY - (($pickupSeries[$i] / $trendScaleMax) * ($maxY - $minY));
    $pickupPoints[] = ['x' => round($x, 1), 'y' => round($pickupY, 1)];
}

$pickupPointsStr = '';
foreach ($pickupPoints as $point) {
    $pickupPointsStr .= $point['x'] . ',' . $point['y'] . ' ';
}
$pickupPointsStr = trim($pickupPointsStr);

$trendTicks = [$trendScaleMax, $trendStep * 2, $trendStep, 0];
?>
<div class="space-y-6">
        <h1 class="font-display text-3xl">Admin Overview</h1>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
                    <p class="text-sm text-slate-500">Residents</p>
                    <p class="mt-2 font-display text-2xl"><?php echo (int) ($residentCount['total'] ?? 0); ?></p>
                    <p class="mt-1 text-xs font-semibold text-emerald-600">N/A vs last month</p>
                </div>
            </div>
            <div>
                <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
                    <p class="text-sm text-slate-500">Collectors</p>
                    <p class="mt-2 font-display text-2xl"><?php echo (int) ($collectorCount['total'] ?? 0); ?></p>
                    <p class="mt-1 text-xs font-semibold text-emerald-600">N/A vs last month</p>
                </div>
            </div>
            <div>
                <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
                    <p class="text-sm text-slate-500">Total Requests</p>
                    <p class="mt-2 font-display text-2xl"><?php echo (int) ($requestCount['total'] ?? 0); ?></p>
                    <p class="mt-1 text-xs font-semibold text-emerald-600">N/A vs last month</p>
                </div>
            </div>
            <div>
                <div class="rounded-2xl border border-emerald-100 p-5 shadow-sm bg-gradient-to-br from-white to-emerald-50">
                    <p class="text-sm text-slate-500">Recycling Value</p>
                    <p class="mt-2 font-display text-2xl"><?php echo number_format((float) ($recyclingValue['total'] ?? 0), 0); ?> BDT</p>
                    <p class="mt-1 text-xs font-semibold text-emerald-600">N/A vs last month</p>
                </div>
            </div>
        </div>
        <?php if ($error): ?>
            <p class="text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <div>
            <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
                <h3 class="mb-4 font-display text-lg">Collection Trends</h3>
                <div class="h-80 overflow-hidden rounded-xl border border-emerald-100 bg-white md:h-96">
                    <svg viewBox="0 0 424 256" class="h-full w-full" role="img" aria-label="Collection trends chart">
                        <g fill="none" stroke="#e2e8f0" stroke-dasharray="4 4">
                            <line x1="24" y1="220" x2="400" y2="220"></line>
                            <line x1="24" y1="170" x2="400" y2="170"></line>
                            <line x1="24" y1="120" x2="400" y2="120"></line>
                            <line x1="24" y1="70" x2="400" y2="70"></line>
                        </g>
                        <g fill="#64748b" font-size="12">
                            <text x="6" y="223"><?php echo htmlspecialchars((string) $trendTicks[3], ENT_QUOTES, 'UTF-8'); ?></text>
                            <text x="6" y="173"><?php echo htmlspecialchars((string) $trendTicks[2], ENT_QUOTES, 'UTF-8'); ?></text>
                            <text x="6" y="123"><?php echo htmlspecialchars((string) $trendTicks[1], ENT_QUOTES, 'UTF-8'); ?></text>
                            <text x="6" y="73"><?php echo htmlspecialchars((string) $trendTicks[0], ENT_QUOTES, 'UTF-8'); ?></text>
                        </g>
                        <polyline points="<?php echo htmlspecialchars($pickupPointsStr, ENT_QUOTES, 'UTF-8'); ?>" stroke="#16a34a" stroke-width="5" fill="none" stroke-linecap="round"/>
                        <g fill="#fff" stroke="#16a34a" stroke-width="3">
                            <?php foreach ($pickupPoints as $index => $point): ?>
                                <circle cx="<?php echo $point['x']; ?>" cy="<?php echo $point['y']; ?>" r="5"></circle>
                                <text x="<?php echo $point['x']; ?>" y="<?php echo max(18, $point['y'] - 12); ?>" fill="#16a34a" font-size="12" stroke="none" text-anchor="middle"><?php echo (int) $pickupSeries[$index]; ?></text>
                            <?php endforeach; ?>
                        </g>
                        <g fill="#64748b" font-size="12">
                            <?php foreach ($monthLabels as $index => $label): ?>
                                <text x="<?php echo $pickupPoints[$index]['x']; ?>" y="242" text-anchor="middle"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></text>
                            <?php endforeach; ?>
                        </g>
                    </svg>
                </div>
            </div>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <h2 class="mb-3 font-display text-xl">Pending User Approvals</h2>
            <div class="overflow-x-auto">
            <table class="min-w-[980px] w-full text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-3 font-semibold">Name</th><th class="px-3 py-3 font-semibold">Email</th><th class="px-3 py-3 font-semibold">Role</th><th class="px-3 py-3 font-semibold">Worker ID / Certification</th><th class="px-3 py-3 font-semibold">Organization</th><th class="px-3 py-3 font-semibold">Document</th><th class="px-3 py-3 font-semibold">Status</th><th class="px-3 py-3 font-semibold">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$pendingUsers): ?>
                        <tr><td class="px-3 py-3 text-slate-700" colspan="8">No pending approvals.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pendingUsers as $row): ?>
                            <?php
                                $documentPath = trim((string) ($row['verification_document'] ?? ''));
                                $documentUrl = $documentPath !== '' ? '../' . ltrim($documentPath, '/') : '';
                                $documentExt = strtolower(pathinfo($documentPath, PATHINFO_EXTENSION));
                            ?>
                            <tr>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['role'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['worker_id'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['organization_name'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo $documentPath !== '' ? 'Uploaded' : 'Missing'; ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700">
                                    <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="button" onclick="openAssignModal('pending-user-<?php echo (int) $row['id']; ?>')">View</button>
                                    <div id="pending-user-<?php echo (int) $row['id']; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4">
                                        <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                                            <div class="flex items-center justify-between">
                                                <h3 class="font-display text-xl text-slate-900">Registration Details</h3>
                                                <button class="text-sm font-semibold text-slate-500 hover:text-slate-700" type="button" onclick="closeAssignModal('pending-user-<?php echo (int) $row['id']; ?>')">Close</button>
                                            </div>
                                            <div class="mt-4 grid gap-3 text-sm md:grid-cols-2">
                                                <p><span class="font-semibold text-slate-700">Full name:</span> <?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                                <p><span class="font-semibold text-slate-700">Email:</span> <?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                                                <p><span class="font-semibold text-slate-700">Role:</span> <?php echo htmlspecialchars($row['role'], ENT_QUOTES, 'UTF-8'); ?></p>
                                                <p><span class="font-semibold text-slate-700">Status:</span> <?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></p>
                                                <p><span class="font-semibold text-slate-700">Worker ID / certification:</span> <?php echo htmlspecialchars($row['worker_id'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></p>
                                                <p><span class="font-semibold text-slate-700">Organization:</span> <?php echo htmlspecialchars($row['organization_name'] ?: '—', ENT_QUOTES, 'UTF-8'); ?></p>
                                                <p><span class="font-semibold text-slate-700">Registered:</span> <?php echo htmlspecialchars(date('m/d/Y, h:i A', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8'); ?></p>
                                            </div>
                                            <div class="mt-4 rounded-xl border border-emerald-100 bg-emerald-50/40 p-3">
                                                <p class="mb-2 text-sm font-semibold text-slate-700">Verification document</p>
                                                <?php if ($documentUrl === ''): ?>
                                                    <p class="text-sm text-slate-500">No document uploaded.</p>
                                                <?php else: ?>
                                                    <a class="text-sm font-semibold text-emerald-700 hover:text-emerald-800" href="<?php echo htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Open / download document</a>
                                                    <?php if (in_array($documentExt, ['jpg', 'jpeg', 'png'], true)): ?>
                                                        <img class="mt-3 max-h-80 w-full rounded-xl border border-emerald-100 object-contain" src="<?php echo htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Verification document preview">
                                                    <?php elseif ($documentExt === 'pdf'): ?>
                                                        <iframe class="mt-3 h-80 w-full rounded-xl border border-emerald-100" src="<?php echo htmlspecialchars($documentUrl, ENT_QUOTES, 'UTF-8'); ?>"></iframe>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mt-4 flex gap-2">
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="approve_pending_user">
                                                    <input type="hidden" name="pending_user_id" value="<?php echo (int) $row['id']; ?>">
                                                    <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700 shadow-glow" type="submit">Approve</button>
                                                </form>
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="decline_pending_user">
                                                    <input type="hidden" name="pending_user_id" value="<?php echo (int) $row['id']; ?>">
                                                    <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-red-500 disabled:cursor-not-allowed disabled:opacity-60 border border-red-200 bg-red-600 text-white hover:bg-red-700 shadow-sm" type="submit">Decline</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <h2 class="mb-3 font-display text-xl">Zone Requests</h2>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-3 font-semibold">Requested By</th><th class="px-3 py-3 font-semibold">Zone</th><th class="px-3 py-3 font-semibold">City</th><th class="px-3 py-3 font-semibold">Status</th><th class="px-3 py-3 font-semibold">Notes</th><th class="px-3 py-3 font-semibold">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$zoneRequests): ?>
                        <tr><td class="px-3 py-3 text-slate-700" colspan="6">No zone requests.</td></tr>
                    <?php else: ?>
                        <?php foreach ($zoneRequests as $row): ?>
                            <tr>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['requester'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['city'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700">—</td>
                                <td class="px-3 py-3 text-slate-700">
                                    <?php if ($row['status'] === 'PENDING'): ?>
                                        <div class="flex gap-2">
                                            <form method="POST">
                                                <input type="hidden" name="action" value="approve_zone">
                                                <input type="hidden" name="zone_id" value="<?php echo (int) $row['id']; ?>">
                                                <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Approve</button>
                                            </form>
                                            <form method="POST">
                                                <input type="hidden" name="action" value="reject_zone">
                                                <input type="hidden" name="zone_id" value="<?php echo (int) $row['id']; ?>">
                                                <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Reject</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-500">Reviewed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <h2 class="mb-3 font-display text-xl">Recycling Collector Requests</h2>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-3 font-semibold">Center</th><th class="px-3 py-3 font-semibold">Waste Type</th><th class="px-3 py-3 font-semibold">Requested Date</th><th class="px-3 py-3 font-semibold">Status</th><th class="px-3 py-3 font-semibold">Slots</th><th class="px-3 py-3 font-semibold">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$centerRequests): ?>
                        <tr><td class="px-3 py-3 text-slate-700" colspan="6">No center requests yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($centerRequests as $row): ?>
                            <tr>
                                <td class="px-3 py-3 text-slate-700"><div><p class="font-medium text-slate-800"><?php echo htmlspecialchars($row['center_name'], ENT_QUOTES, 'UTF-8'); ?></p></div></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['waste_type'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['requested_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><span class="rounded-full px-2 py-1 text-xs bg-emerald-100 text-emerald-700"><?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></span><?php if (!empty($row['time_slot'])): ?><p class="mt-1 text-xs text-slate-500"><?php echo htmlspecialchars($row['time_slot'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?><?php if (!empty($row['assigned_zone_name'])): ?><p class="mt-1 text-xs text-slate-500"><?php echo htmlspecialchars($row['assigned_zone_name'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo (int) $row['slots']; ?> slot(s)</td>
                                <td class="px-3 py-3 text-slate-700">
                                    <?php if ($row['status'] === 'PENDING'): ?>
                                        <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="button" onclick="openAssignModal('center-request-<?php echo (int) $row['id']; ?>')">Assign</button>
                                        <div id="center-request-<?php echo (int) $row['id']; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4">
                                            <form method="POST" class="w-full max-w-md rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                                                <input type="hidden" name="action" value="assign_center_request">
                                                <input type="hidden" name="center_request_id" value="<?php echo (int) $row['id']; ?>">
                                                <h3 class="mb-3 font-display text-xl text-slate-900">Approve and Assign Collector</h3>
                                                <div class="space-y-3">
                                                    <select class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500" name="collector_id" required>
                                                        <option value="">Collector</option>
                                                        <?php foreach ($activeCollectors as $collector): ?>
                                                            <option value="<?php echo (int) $collector['id']; ?>"><?php echo htmlspecialchars($collector['name'] . ' - ' . $collector['zones'] . ' - ' . $collector['workload'] . ' active', ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <select class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500" name="assigned_zone_id" required>
                                                        <option value="">Pickup zone / route</option>
                                                        <?php foreach ($approvedZones as $zone): ?>
                                                            <option value="<?php echo (int) $zone['id']; ?>"><?php echo htmlspecialchars($zone['name'] . ' - ' . $zone['city'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <input class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm outline-none transition focus:ring-2 focus:ring-brand-500" name="time_slot" list="center-time-slots" placeholder="Time slot xx:xx - xx:xx" pattern="\d{2}:\d{2}\s*-\s*\d{2}:\d{2}" required>
                                                </div>
                                                <div class="mt-4 flex gap-2">
                                                    <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700 shadow-glow" type="submit">Save Assignment</button>
                                                    <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="button" onclick="closeAssignModal('center-request-<?php echo (int) $row['id']; ?>')">Cancel</button>
                                                </div>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-500">Reviewed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-display text-xl">Pickup Requests and Assignment</h2>
                <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50">Refresh</button>
            </div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-3 font-semibold">Resident</th><th class="px-3 py-3 font-semibold">Pickup Type</th><th class="px-3 py-3 font-semibold">Zone</th><th class="px-3 py-3 font-semibold">Status</th><th class="px-3 py-3 font-semibold">Requested At</th><th class="px-3 py-3 font-semibold">Assigned Collector</th><th class="px-3 py-3 font-semibold">Assign</th></tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$pickupAssignments): ?>
                        <tr><td class="px-3 py-3 text-slate-700" colspan="7">No pickup requests.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pickupAssignments as $row): ?>
                            <tr>
                                <td class="px-3 py-3 text-slate-700"><div><p class="font-medium text-slate-800"><?php echo htmlspecialchars($row['resident_name'], ENT_QUOTES, 'UTF-8'); ?></p></div></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['pickup_type'] ?? 'ONE_TIME', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['zone_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars(($row['pickup_date'] ?: date('m/d/Y', strtotime($row['created_at']))) . ' ' . ($row['preferred_time_slot'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['collector_name'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700">
                                    <?php if (empty($row['collector_name'])): ?>
                                        <?php
                                            $zoneCollectors = dbFetchAll(
                                                $db,
                                                "SELECT u.id, u.name,
                                                        COALESCE(GROUP_CONCAT(DISTINCT pz.name ORDER BY pz.name SEPARATOR ', '), '') AS zones,
                                                        (SELECT COUNT(*) FROM pickup_requests pr WHERE pr.assigned_collector_id = u.id AND pr.status IN ('ASSIGNED','ON_THE_WAY','ARRIVED')) AS workload
                                                 FROM users u
                                                 JOIN zone_assignments za ON za.collector_id = u.id
                                                 LEFT JOIN pickup_zones pz ON pz.id = za.zone_id
                                                 WHERE u.role = 'waste-collector' AND u.is_active = 1 AND u.approval_status = 'APPROVED' AND za.zone_id = ?
                                                 GROUP BY u.id
                                                 ORDER BY workload ASC, u.name ASC",
                                                'i',
                                                [(int) $row['zone_id']]
                                            );
                                        ?>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="assign_request">
                                            <input type="hidden" name="request_id" value="<?php echo (int) $row['id']; ?>">
                                            <div class="flex flex-wrap gap-2">
                                                <select class="rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500" name="collector_id" required>
                                                    <option value="">Collector</option>
                                                    <?php foreach ($zoneCollectors as $collector): ?>
                                                        <option value="<?php echo (int) $collector['id']; ?>">
                                                            <?php echo htmlspecialchars($collector['name'] . ' - ' . $collector['zones'] . ' - ' . $collector['workload'] . ' active', ENT_QUOTES, 'UTF-8'); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Assign</button>
                                            </div>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-sm text-slate-500">Assigned</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<script>
const centerTimeSlots = document.createElement('datalist');
centerTimeSlots.id = 'center-time-slots';
<?php foreach ($timeSlots as $slot): ?>
{
    const option = document.createElement('option');
    option.value = '<?php echo htmlspecialchars($slot, ENT_QUOTES, 'UTF-8'); ?>';
    centerTimeSlots.appendChild(option);
}
<?php endforeach; ?>
document.body.appendChild(centerTimeSlots);

function openAssignModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
}
function closeAssignModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
