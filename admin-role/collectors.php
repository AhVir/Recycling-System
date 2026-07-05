<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('admin');
$pageTitle = 'Smart Waste System - Collectors';
$role = 'admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$db = getDbConnection();
$adminId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';

$approvedZones = dbFetchAll(
    $db,
    "SELECT id, name, city
     FROM pickup_zones
     WHERE status = 'APPROVED'
     ORDER BY name ASC"
);
$approvedZoneIds = array_map('intval', array_column($approvedZones, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $collectorId = (int) ($_POST['collector_id'] ?? 0);
    $collector = $collectorId > 0
        ? dbFetchOne($db, "SELECT id, name, email, is_active FROM users WHERE id = ? AND role = 'waste-collector' AND approval_status = 'APPROVED' LIMIT 1", 'i', [$collectorId])
        : null;

    if (in_array($action, ['edit_collector_operational', 'toggle_collector_status', 'remove_zone_assignment'], true) && !$collector) {
        $error = 'Collector not found.';
    }

    if ($action === 'edit_collector_operational' && $collector) {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $zoneIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['zone_ids'] ?? [])))));

        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid collector name and email.';
        } elseif ($zoneIds && !(bool) $collector['is_active']) {
            $error = 'Activate the collector before assigning zones.';
        } elseif (array_diff($zoneIds, $approvedZoneIds)) {
            $error = 'Only approved zones can be assigned.';
        } else {
            $emailInUse = dbFetchOne(
                $db,
                "SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1",
                'si',
                [$email, $collectorId]
            );
            if ($emailInUse) {
                $error = 'Email already exists.';
            }
        }

        if (!$error) {
            $ok = dbExecute(
                $db,
                "UPDATE users SET name = ?, email = ? WHERE id = ? AND role = 'waste-collector'",
                'ssi',
                [$name, $email, $collectorId]
            );

            if ($ok) {
                dbExecute($db, 'DELETE FROM zone_assignments WHERE collector_id = ?', 'i', [$collectorId]);
                foreach ($zoneIds as $zoneId) {
                    dbExecute(
                        $db,
                        'INSERT INTO zone_assignments (zone_id, collector_id, assigned_by, assigned_at) VALUES (?, ?, ?, NOW())',
                        'iii',
                        [$zoneId, $collectorId, $adminId]
                    );
                }
                $success = 'Collector operational info updated.';
            } else {
                $error = 'Unable to update collector.';
            }
        }
    }

    if ($action === 'toggle_collector_status' && $collector) {
        $nextStatus = (int) ($_POST['next_status'] ?? 0) === 1 ? 1 : 0;
        $ok = dbExecute(
            $db,
            "UPDATE users SET is_active = ? WHERE id = ? AND role = 'waste-collector'",
            'ii',
            [$nextStatus, $collectorId]
        );
        if ($ok) {
            $success = $nextStatus === 1 ? 'Collector reactivated.' : 'Collector deactivated.';
        } else {
            $error = 'Unable to update collector status.';
        }
    }

    if ($action === 'remove_zone_assignment' && $collector) {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        $zoneExists = in_array($zoneId, $approvedZoneIds, true);
        if (!$zoneExists) {
            $error = 'Zone not found.';
        } else {
            $ok = dbExecute(
                $db,
                'DELETE FROM zone_assignments WHERE collector_id = ? AND zone_id = ?',
                'ii',
                [$collectorId, $zoneId]
            );
            $success = $ok ? 'Zone assignment removed.' : 'Unable to remove zone assignment.';
        }
    }

    if ($action === 'reassign_task') {
        $requestId = (int) ($_POST['request_id'] ?? 0);
        $newCollectorId = (int) ($_POST['new_collector_id'] ?? 0);
        $task = dbFetchOne(
            $db,
            "SELECT id, resident_id, zone_id, assigned_collector_id
             FROM pickup_requests
             WHERE id = ? AND assigned_collector_id = ?
             LIMIT 1",
            'ii',
            [$requestId, $collectorId]
        );

        if (!$task) {
            $error = 'Assigned task not found.';
        } elseif ($newCollectorId <= 0) {
            $error = 'Choose a collector to reassign this task.';
        } else {
            $eligibleCollector = dbFetchOne(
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
                [$newCollectorId, (int) ($task['zone_id'] ?? 0)]
            );

            if (!$eligibleCollector) {
                $error = 'Choose an active collector already assigned to this approved zone.';
            }
        }

        if (!$error) {
            $ok = dbExecute(
                $db,
                "UPDATE pickup_requests SET assigned_collector_id = ?, updated_at = NOW() WHERE id = ?",
                'ii',
                [$newCollectorId, $requestId]
            );
            if ($ok) {
                dbExecute(
                    $db,
                    "INSERT INTO task_updates (pickup_request_id, collector_id, status, note, created_at)
                     VALUES (?, ?, 'ASSIGNED', 'Pickup request reassigned to collector', NOW())",
                    'ii',
                    [$requestId, $newCollectorId]
                );
                addNotification($db, $newCollectorId, 'Pickup Reassigned', 'A pickup request has been reassigned to you.');
                addNotification($db, $collectorId, 'Pickup Reassigned', 'One of your pickup requests has been reassigned.');
                addNotification($db, (int) $task['resident_id'], 'Collector Updated', 'Your pickup request has been reassigned to a different collector.');
                $success = 'Task reassigned successfully.';
            } else {
                $error = 'Unable to reassign task.';
            }
        }
    }
}

$collectors = dbFetchAll(
    $db,
    "SELECT u.id, u.name, u.email, u.is_active,
            COALESCE(zones.zone_pairs, '') AS zone_pairs,
            COALESCE(zones.zone_names, '') AS zone_names,
            COALESCE(task_stats.pending_tasks, 0) AS pending_tasks,
            COALESCE(task_stats.active_tasks, 0) AS active_tasks,
            COALESCE(task_stats.completed_tasks, 0) AS completed_tasks,
            COALESCE(task_stats.assigned_total, 0) AS assigned_total
     FROM users u
     LEFT JOIN (
         SELECT za.collector_id,
                GROUP_CONCAT(DISTINCT CONCAT(pz.id, '::', pz.name) ORDER BY pz.name SEPARATOR '||') AS zone_pairs,
                GROUP_CONCAT(DISTINCT pz.name ORDER BY pz.name SEPARATOR ', ') AS zone_names
         FROM zone_assignments za
         JOIN pickup_zones pz ON pz.id = za.zone_id AND pz.status = 'APPROVED'
         GROUP BY za.collector_id
     ) AS zones ON zones.collector_id = u.id
     LEFT JOIN (
         SELECT assigned_collector_id AS collector_id,
                COUNT(*) AS assigned_total,
                SUM(CASE WHEN status = 'PENDING' THEN 1 ELSE 0 END) AS pending_tasks,
                SUM(CASE WHEN status IN ('ASSIGNED', 'ON_THE_WAY', 'ARRIVED') THEN 1 ELSE 0 END) AS active_tasks,
                SUM(CASE WHEN status = 'COLLECTED' THEN 1 ELSE 0 END) AS completed_tasks
         FROM pickup_requests
         WHERE assigned_collector_id IS NOT NULL
         GROUP BY assigned_collector_id
     ) AS task_stats ON task_stats.collector_id = u.id
     WHERE u.role = 'waste-collector' AND u.approval_status = 'APPROVED'
     ORDER BY u.is_active DESC, u.name ASC"
);

$collectorTasks = dbFetchAll(
    $db,
    "SELECT pr.id, pr.assigned_collector_id, pr.zone_id, pr.status, pr.pickup_date, pr.preferred_time_slot, pr.created_at,
            resident.name AS resident_name, pz.name AS zone_name
     FROM pickup_requests pr
     JOIN users resident ON resident.id = pr.resident_id
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     WHERE pr.assigned_collector_id IS NOT NULL
     ORDER BY pr.created_at DESC"
);

$zoneCollectors = dbFetchAll(
    $db,
    "SELECT za.zone_id, u.id, u.name
     FROM zone_assignments za
     JOIN pickup_zones pz ON pz.id = za.zone_id
     JOIN users u ON u.id = za.collector_id
     WHERE pz.status = 'APPROVED'
       AND u.role = 'waste-collector'
       AND u.is_active = 1
       AND u.approval_status = 'APPROVED'
     ORDER BY u.name ASC"
);

$tasksByCollector = [];
foreach ($collectorTasks as $task) {
    $assignedCollectorId = (int) ($task['assigned_collector_id'] ?? 0);
    if ($assignedCollectorId > 0) {
        $tasksByCollector[$assignedCollectorId][] = $task;
    }
}

$eligibleCollectorsByZone = [];
foreach ($zoneCollectors as $row) {
    $zoneId = (int) ($row['zone_id'] ?? 0);
    if ($zoneId > 0) {
        $eligibleCollectorsByZone[$zoneId][] = [
            'id' => (int) $row['id'],
            'name' => $row['name']
        ];
    }
}

foreach ($collectors as &$collectorRow) {
    $zoneItems = [];
    if (!empty($collectorRow['zone_pairs'])) {
        $pairs = explode('||', (string) $collectorRow['zone_pairs']);
        foreach ($pairs as $pair) {
            if (strpos($pair, '::') === false) {
                continue;
            }
            [$zoneId, $zoneName] = explode('::', $pair, 2);
            $zoneItems[] = [
                'id' => (int) $zoneId,
                'name' => $zoneName
            ];
        }
    }
    $collectorRow['zones'] = $zoneItems;
}
unset($collectorRow);
?>
<div class="space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="font-display text-3xl">Collectors</h1>
                <p class="mt-1 text-sm text-slate-500">Operational management for active routes, zone coverage, and collector workload.</p>
            </div>
            <a href="overview.php" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 bg-brand-600 text-white hover:bg-brand-700 shadow-glow">Pending Approvals</a>
        </div>
        <?php if ($error): ?>
            <p class="text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-4 shadow-sm">
            <div class="mb-3 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-2.5 text-sm text-slate-600">
                New collector accounts are approved from the admin overview. Use this page for live zone management, task oversight, and account status updates.
            </div>
            <div class="overflow-x-auto">
            <table class="min-w-[1120px] w-full table-fixed text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="w-16 px-3 py-3 text-center font-semibold">SN</th>
                        <th class="w-56 px-3 py-3 font-semibold">Collector Name</th>
                        <th class="w-64 px-3 py-3 font-semibold">Email</th>
                        <th class="w-72 px-3 py-3 font-semibold">Assigned Zone(s)</th>
                        <th class="w-44 px-3 py-3 text-center font-semibold">Current Active Task Count</th>
                        <th class="w-40 px-3 py-3 text-center font-semibold">Account Status</th>
                        <th class="w-44 px-3 py-3 text-center font-semibold">Assigned Pickup Requests Count</th>
                        <th class="w-56 px-3 py-3 text-center font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$collectors): ?>
                        <tr><td class="px-3 py-3.5 text-slate-700" colspan="8">No collectors found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($collectors as $index => $collector): ?>
                            <?php
                            $collectorId = (int) $collector['id'];
                            $collectorTasksList = $tasksByCollector[$collectorId] ?? [];
                            $assignedZones = $collector['zones'] ?? [];
                            $isActive = (int) ($collector['is_active'] ?? 0) === 1;
                            $zoneIdLookup = array_column($assignedZones, 'id');
                            ?>
                            <tr class="align-top">
                                <td class="px-3 py-3 text-center align-top text-sm font-semibold text-slate-500"><?php echo $index + 1; ?></td>
                                <td class="px-3 py-3 align-top text-slate-700">
                                    <p class="font-medium leading-5 text-slate-800"><?php echo htmlspecialchars($collector['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="mt-0.5 text-xs text-slate-500">Collector ID: COL-<?php echo $collectorId; ?></p>
                                </td>
                                <td class="px-3 py-3 align-top text-slate-700">
                                    <p class="break-words leading-5"><?php echo htmlspecialchars($collector['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </td>
                                <td class="px-3 py-3 align-top text-slate-700">
                                    <?php if (!$assignedZones): ?>
                                        <span class="text-sm text-slate-500">No approved zones assigned</span>
                                    <?php else: ?>
                                        <div class="flex flex-wrap gap-1.5">
                                            <?php foreach ($assignedZones as $zone): ?>
                                                <div class="flex min-h-[34px] items-center gap-1.5 rounded-xl border border-emerald-100 bg-emerald-50 px-2.5 py-1.5">
                                                    <span class="break-words text-sm leading-5"><?php echo htmlspecialchars($zone['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                    <form method="POST">
                                                        <input type="hidden" name="action" value="remove_zone_assignment">
                                                        <input type="hidden" name="collector_id" value="<?php echo $collectorId; ?>">
                                                        <input type="hidden" name="zone_id" value="<?php echo (int) $zone['id']; ?>">
                                                        <button class="text-xs font-semibold text-brand-700 hover:text-brand-800" type="submit">Remove</button>
                                                    </form>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3 align-top text-center text-slate-700">
                                    <p class="font-medium leading-5 text-slate-800"><?php echo (int) ($collector['active_tasks'] ?? 0); ?> active</p>
                                    <p class="mt-0.5 text-xs leading-5 text-slate-500">
                                        Pending <?php echo (int) ($collector['pending_tasks'] ?? 0); ?>
                                        · Completed <?php echo (int) ($collector['completed_tasks'] ?? 0); ?>
                                    </p>
                                </td>
                                <td class="px-3 py-3 align-top text-center text-slate-700">
                                    <div class="flex flex-col items-center gap-1.5">
                                    <span class="inline-flex min-w-[84px] items-center justify-center rounded-full px-3 py-1 text-xs font-semibold leading-4 <?php echo $isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'; ?>">
                                        <?php echo $isActive ? 'ACTIVE' : 'INACTIVE'; ?>
                                    </span>
                                    <form method="POST" class="w-full">
                                        <input type="hidden" name="action" value="toggle_collector_status">
                                        <input type="hidden" name="collector_id" value="<?php echo $collectorId; ?>">
                                        <input type="hidden" name="next_status" value="<?php echo $isActive ? 0 : 1; ?>">
                                        <button class="inline-flex w-full items-center justify-center rounded-xl px-3 py-1.5 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">
                                            <?php echo $isActive ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-top text-center text-slate-700">
                                    <p class="font-medium leading-5 text-slate-800"><?php echo (int) ($collector['assigned_total'] ?? 0); ?> assigned</p>
                                    <p class="mt-0.5 text-xs leading-5 text-slate-500">All pickup requests currently linked to this collector</p>
                                </td>
                                <td class="px-3 py-3 align-top text-slate-700">
                                    <div class="flex flex-col items-stretch gap-1.5 sm:items-center">
                                        <button class="inline-flex w-full items-center justify-center rounded-xl px-4 py-1.5 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50 sm:max-w-[150px]" type="button" onclick="openCollectorModal('collector-edit-<?php echo $collectorId; ?>')">Edit Collector</button>
                                        <button class="inline-flex w-full items-center justify-center rounded-xl px-4 py-1.5 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50 sm:max-w-[150px]" type="button" onclick="openCollectorModal('collector-tasks-<?php echo $collectorId; ?>')">View Tasks</button>
                                    </div>

                                    <div id="collector-edit-<?php echo $collectorId; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4">
                                        <form method="POST" class="w-full max-w-2xl rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                                            <input type="hidden" name="action" value="edit_collector_operational">
                                            <input type="hidden" name="collector_id" value="<?php echo $collectorId; ?>">
                                            <div class="flex items-center justify-between">
                                                <h3 class="font-display text-xl text-slate-900">Edit Collector Operational Info</h3>
                                                <button class="text-sm font-semibold text-slate-500 hover:text-slate-700" type="button" onclick="closeCollectorModal('collector-edit-<?php echo $collectorId; ?>')">Close</button>
                                            </div>
                                            <div class="mt-4 grid gap-3 md:grid-cols-2">
                                                <input class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm outline-none transition focus:ring-2 focus:ring-brand-500" name="name" value="<?php echo htmlspecialchars($collector['name'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Collector name" required>
                                                <input class="w-full rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm outline-none transition focus:ring-2 focus:ring-brand-500" type="email" name="email" value="<?php echo htmlspecialchars($collector['email'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Email" required>
                                            </div>
                                            <div class="mt-4">
                                                <p class="mb-2 text-sm font-semibold text-slate-700">Assigned Zone(s)</p>
                                                <div class="grid gap-2 md:grid-cols-2">
                                                    <?php foreach ($approvedZones as $zone): ?>
                                                        <?php $zoneId = (int) $zone['id']; ?>
                                                        <label class="flex items-start gap-2 rounded-xl border border-emerald-100 bg-white px-3 py-2 text-sm text-slate-700">
                                                            <input class="mt-1" type="checkbox" name="zone_ids[]" value="<?php echo $zoneId; ?>" <?php echo in_array($zoneId, $zoneIdLookup, true) ? 'checked' : ''; ?>>
                                                            <span>
                                                                <span class="font-medium text-slate-800"><?php echo htmlspecialchars($zone['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                                <span class="block text-xs text-slate-500"><?php echo htmlspecialchars($zone['city'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                            </span>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                                <?php if (!$approvedZones): ?>
                                                    <p class="text-sm text-slate-500">No approved zones available.</p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="mt-4 flex gap-2">
                                                <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 bg-brand-600 text-white hover:bg-brand-700 shadow-glow" type="submit">Save Changes</button>
                                                <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="button" onclick="closeCollectorModal('collector-edit-<?php echo $collectorId; ?>')">Cancel</button>
                                            </div>
                                        </form>
                                    </div>

                                    <div id="collector-tasks-<?php echo $collectorId; ?>" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 p-4">
                                        <div class="w-full max-w-4xl rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm">
                                            <div class="flex items-center justify-between">
                                                <h3 class="font-display text-xl text-slate-900">Assigned Tasks for <?php echo htmlspecialchars($collector['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                                <button class="text-sm font-semibold text-slate-500 hover:text-slate-700" type="button" onclick="closeCollectorModal('collector-tasks-<?php echo $collectorId; ?>')">Close</button>
                                            </div>
                                            <div class="mt-4 overflow-x-auto">
                                                <table class="w-full text-left text-sm">
                                                    <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                                                        <tr>
                                                            <th class="px-3 py-3 font-semibold">Resident</th>
                                                            <th class="px-3 py-3 font-semibold">Zone</th>
                                                            <th class="px-3 py-3 font-semibold">Status</th>
                                                            <th class="px-3 py-3 font-semibold">Pickup Schedule</th>
                                                            <th class="px-3 py-3 font-semibold">Reassign Collector</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-emerald-50">
                                                        <?php if (!$collectorTasksList): ?>
                                                            <tr><td class="px-3 py-3 text-slate-700" colspan="5">No assigned pickup requests for this collector.</td></tr>
                                                        <?php else: ?>
                                                            <?php foreach ($collectorTasksList as $task): ?>
                                                                <?php
                                                                $alternatives = array_values(array_filter(
                                                                    $eligibleCollectorsByZone[(int) $task['zone_id']] ?? [],
                                                                    static function (array $alternative) use ($collectorId): bool {
                                                                        return (int) $alternative['id'] !== $collectorId;
                                                                    }
                                                                ));
                                                                ?>
                                                                <tr>
                                                                    <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($task['resident_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                    <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($task['zone_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                    <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($task['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                                    <td class="px-3 py-3 text-slate-700">
                                                                        <?php
                                                                        $schedule = trim(((string) ($task['pickup_date'] ?? '')) . ' ' . ((string) ($task['preferred_time_slot'] ?? '')));
                                                                        echo htmlspecialchars($schedule !== '' ? $schedule : date('m/d/Y h:i A', strtotime((string) $task['created_at'])), ENT_QUOTES, 'UTF-8');
                                                                        ?>
                                                                    </td>
                                                                    <td class="px-3 py-3 text-slate-700">
                                                                        <?php if (!$alternatives): ?>
                                                                            <span class="text-slate-500">No alternate active collector for this zone</span>
                                                                        <?php else: ?>
                                                                            <form method="POST" class="flex flex-wrap gap-2">
                                                                                <input type="hidden" name="action" value="reassign_task">
                                                                                <input type="hidden" name="collector_id" value="<?php echo $collectorId; ?>">
                                                                                <input type="hidden" name="request_id" value="<?php echo (int) $task['id']; ?>">
                                                                                <select class="rounded-xl border border-brand-200 bg-white px-3 py-2 text-sm text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500" name="new_collector_id" required>
                                                                                    <option value="">Collector</option>
                                                                                    <?php foreach ($alternatives as $alternative): ?>
                                                                                        <option value="<?php echo (int) $alternative['id']; ?>"><?php echo htmlspecialchars($alternative['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                                                                    <?php endforeach; ?>
                                                                                </select>
                                                                                <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Reassign</button>
                                                                            </form>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </tbody>
                                                </table>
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
    </div>

<script>
function openCollectorModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
}

function closeCollectorModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
