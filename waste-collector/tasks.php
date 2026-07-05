<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('waste-collector');
$pageTitle = 'My Tasks';
$role = 'waste-collector';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/waste-collector-sidebar.php';

$db = getDbConnection();
ensureAdminWorkflowSchema($db);
$collectorId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $requestId = (int) ($_POST['request_id'] ?? 0);

    if ($action === 'start') {
        $ok = dbExecute(
            $db,
            "UPDATE pickup_requests SET status = 'ON_THE_WAY', updated_at = NOW() WHERE id = ? AND assigned_collector_id = ?",
            'ii',
            [$requestId, $collectorId]
        );
        if ($ok) {
            dbExecute(
                $db,
                "INSERT INTO task_updates (pickup_request_id, collector_id, status, note, created_at)
                 VALUES (?, ?, 'ON_THE_WAY', 'Collector started route', NOW())",
                'ii',
                [$requestId, $collectorId]
            );
            $resident = dbFetchOne($db, 'SELECT resident_id FROM pickup_requests WHERE id = ?', 'i', [$requestId]);
            if ($resident) {
                addNotification($db, (int) $resident['resident_id'], 'Collector On The Way', 'Your collector is on the way.');
            }
            $success = 'Task updated to ON_THE_WAY.';
        } else {
            $error = 'Unable to update task.';
        }
    }

    if ($action === 'arrive') {
        $ok = dbExecute(
            $db,
            "UPDATE pickup_requests SET status = 'ARRIVED', updated_at = NOW() WHERE id = ? AND assigned_collector_id = ?",
            'ii',
            [$requestId, $collectorId]
        );
        if ($ok) {
            dbExecute(
                $db,
                "INSERT INTO task_updates (pickup_request_id, collector_id, status, note, created_at)
                 VALUES (?, ?, 'ARRIVED', 'Collector arrived at pickup location', NOW())",
                'ii',
                [$requestId, $collectorId]
            );
            $resident = dbFetchOne($db, 'SELECT resident_id FROM pickup_requests WHERE id = ?', 'i', [$requestId]);
            if ($resident) {
                addNotification($db, (int) $resident['resident_id'], 'Collector Arrived', 'Your collector has arrived.');
            }
            $success = 'Task updated to ARRIVED.';
        } else {
            $error = 'Unable to update task.';
        }
    }

    if ($action === 'complete') {
        $task = dbFetchOne(
            $db,
            "SELECT id, resident_id, status
             FROM pickup_requests
             WHERE id = ? AND assigned_collector_id = ?
             LIMIT 1",
            'ii',
            [$requestId, $collectorId]
        );
        $existingProof = dbFetchOne(
            $db,
            "SELECT id
             FROM task_updates
             WHERE pickup_request_id = ? AND collector_id = ? AND status = 'COLLECTED' AND photo_path IS NOT NULL
             LIMIT 1",
            'ii',
            [$requestId, $collectorId]
        );
        $photoPath = null;

        if (!$task) {
            $error = 'Task not found.';
        } elseif ($task['status'] !== 'ARRIVED') {
            $error = 'Proof can only be uploaded after arrival.';
        } elseif ($existingProof) {
            $error = 'Proof has already been uploaded for this task.';
        } elseif (empty($_FILES['proof']['name'])) {
            $error = 'Select a proof image before saving.';
        } else {
            $photoPath = savePickupProof($_FILES['proof'], __DIR__ . '/../uploads');
            if ($photoPath === null) {
                $error = 'Proof must be a JPG, PNG, or WebP image and 5 MB or smaller.';
            }
        }

        if (!$error) {
        $ok = dbExecute(
            $db,
            "UPDATE pickup_requests SET status = 'COLLECTED', updated_at = NOW() WHERE id = ? AND assigned_collector_id = ?",
            'ii',
            [$requestId, $collectorId]
        );
        if ($ok) {
            dbExecute(
                $db,
                "INSERT INTO task_updates (pickup_request_id, collector_id, status, note, photo_path, created_at)
                 VALUES (?, ?, 'COLLECTED', 'Proof uploaded successfully', ?, NOW())",
                'iis',
                [$requestId, $collectorId, $photoPath]
            );
            if ($task) {
                addNotification($db, (int) $task['resident_id'], 'Pickup Completed', 'Your pickup has been completed.');
            }
            $success = '✓ Proof uploaded successfully';
        } else {
            $error = 'Unable to complete task.';
        }
        }
    }

    if ($action === 'send_to_center') {
        $centerId = (int) ($_POST['destination_center_id'] ?? 0);
        $deliveredWeight = (float) ($_POST['delivered_weight_kg'] ?? 0);
        $task = dbFetchOne(
            $db,
            "SELECT id, resident_id, waste_type, status, destination_center_id
             FROM pickup_requests
             WHERE id = ? AND assigned_collector_id = ?
             LIMIT 1",
            'ii',
            [$requestId, $collectorId]
        );
        $center = dbFetchOne(
            $db,
            "SELECT id, name
             FROM users
             WHERE id = ? AND role = 'center' AND is_active = 1 AND approval_status = 'APPROVED'
             LIMIT 1",
            'i',
            [$centerId]
        );

        if (!$task) {
            $error = 'Task not found.';
        } elseif ($task['status'] !== 'COLLECTED') {
            $error = 'Waste can be sent to a center only after collection.';
        } elseif (!empty($task['destination_center_id'])) {
            $error = 'Destination center has already been selected.';
        } elseif (!$center) {
            $error = 'Choose an approved recycling center.';
        } elseif ($deliveredWeight <= 0) {
            $error = 'Delivered weight must be greater than zero.';
        }

        if (!$error) {
            $ok = dbExecute(
                $db,
                'UPDATE pickup_requests SET destination_center_id = ?, updated_at = NOW() WHERE id = ? AND assigned_collector_id = ?',
                'iii',
                [$centerId, $requestId, $collectorId]
            );
            if ($ok) {
                dbExecute(
                    $db,
                    "INSERT INTO task_updates (pickup_request_id, collector_id, status, note, destination_center_id, created_at)
                     VALUES (?, ?, 'SENT_TO_CENTER', ?, ?, NOW())",
                    'iisi',
                    [$requestId, $collectorId, 'Waste sent to ' . $center['name'], $centerId]
                );
                dbExecute(
                    $db,
                    'INSERT INTO intake_records (center_id, collector_id, pickup_request_id, waste_type, weight_kg, received_date, notes, created_at)
                     VALUES (?, ?, ?, ?, ?, CURDATE(), ?, NOW())',
                    'iiisds',
                    [$centerId, $collectorId, $requestId, $task['waste_type'], $deliveredWeight, 'Received from collector after resident pickup']
                );
                addNotification($db, $centerId, 'Waste Intake Logged', 'A collector sent waste to your recycling center.');
                addNotification($db, (int) $task['resident_id'], 'Waste Sent To Center', 'Your collected waste has been sent to a recycling center.');
                $success = 'Waste sent to recycling center.';
            } else {
                $error = 'Unable to update destination center.';
            }
        }
    }
}

$tasks = dbFetchAll(
    $db,
    "SELECT pr.id, pr.status, pr.created_at, pr.destination_center_id, u.name AS resident_name, pz.name AS zone_name, center.name AS destination_center_name
     FROM pickup_requests pr
     JOIN users u ON u.id = pr.resident_id
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     LEFT JOIN users center ON center.id = pr.destination_center_id
     WHERE pr.assigned_collector_id = ? AND (pr.status IN ('ASSIGNED','ON_THE_WAY','ARRIVED') OR (pr.status = 'COLLECTED' AND pr.destination_center_id IS NULL))
     ORDER BY pr.created_at DESC",
    'i',
    [$collectorId]
);

$centers = dbFetchAll(
    $db,
    "SELECT id, name
     FROM users
     WHERE role = 'center' AND is_active = 1 AND approval_status = 'APPROVED'
     ORDER BY name ASC"
);
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-display text-3xl text-slate-900">Tasks</h1>
            <p class="text-sm text-slate-500">Assigned pickup tasks</p>
        </div>
    </div>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <?php if ($error): ?>
            <p class="mb-3 text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="mb-3 text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <ul class="space-y-3">
            <?php if (!$tasks): ?>
                <li class="p-4 border rounded-lg bg-white text-sm text-slate-600">No assigned tasks yet.</li>
            <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                    <li class="p-4 border rounded-lg bg-white">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-slate-900">Resident: <?php echo htmlspecialchars($task['resident_name'], ENT_QUOTES, 'UTF-8'); ?> | Route: <?php echo htmlspecialchars($task['zone_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="text-xs text-slate-500">Requested <?php echo htmlspecialchars(date('m/d/Y, h:i A', strtotime($task['created_at'])), ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <div class="flex gap-2">
                                <?php if ($task['status'] === 'ASSIGNED'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="start">
                                        <input type="hidden" name="request_id" value="<?php echo (int) $task['id']; ?>">
                                        <button class="px-3 py-2 rounded-md bg-emerald-600 text-white" type="submit">Start</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($task['status'] === 'ON_THE_WAY'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="arrive">
                                        <input type="hidden" name="request_id" value="<?php echo (int) $task['id']; ?>">
                                        <button class="px-3 py-2 rounded-md bg-emerald-600 text-white" type="submit">Arrived</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($task['status'] === 'ARRIVED'): ?>
                                    <form method="POST" enctype="multipart/form-data" class="flex flex-col gap-2">
                                        <input type="hidden" name="action" value="complete">
                                        <input type="hidden" name="request_id" value="<?php echo (int) $task['id']; ?>">
                                        <input id="proof-<?php echo (int) $task['id']; ?>" name="proof" type="file" class="sr-only collector-proof-input" accept="image/*">
                                        <div class="flex gap-2">
                                            <label for="proof-<?php echo (int) $task['id']; ?>" class="px-3 py-2 rounded-md bg-slate-100 cursor-pointer">Upload Proof</label>
                                            <button class="px-3 py-2 rounded-md bg-emerald-600 text-white" type="submit">Save / Upload Proof</button>
                                        </div>
                                        <p id="proof-name-<?php echo (int) $task['id']; ?>" class="text-xs text-slate-500">No file selected</p>
                                        <p id="proof-ready-<?php echo (int) $task['id']; ?>" class="hidden text-xs text-emerald-600">Ready to upload</p>
                                    </form>
                                <?php endif; ?>
                                <?php if ($task['status'] === 'COLLECTED' && empty($task['destination_center_id'])): ?>
                                    <form method="POST" class="flex flex-col gap-2">
                                        <input type="hidden" name="action" value="send_to_center">
                                        <input type="hidden" name="request_id" value="<?php echo (int) $task['id']; ?>">
                                        <select class="rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="destination_center_id" required>
                                            <option value="">Destination center</option>
                                            <?php foreach ($centers as $center): ?>
                                                <option value="<?php echo (int) $center['id']; ?>"><?php echo htmlspecialchars($center['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input class="rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="number" step="0.01" min="0.01" name="delivered_weight_kg" placeholder="Delivered weight kg" required>
                                        <button class="px-3 py-2 rounded-md bg-emerald-600 text-white" type="submit">Send To Center</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </div>
</div>

<script>
document.querySelectorAll('.collector-proof-input').forEach(function (input) {
    input.addEventListener('change', function () {
        const label = document.getElementById('proof-name-' + input.id.replace('proof-', ''));
        if (!label) {
            return;
        }
        if (input.files && input.files.length > 0) {
            label.textContent = 'Selected: ' + input.files[0].name;
            const ready = document.getElementById('proof-ready-' + input.id.replace('proof-', ''));
            if (ready) {
                ready.classList.remove('hidden');
            }
        } else {
            label.textContent = 'No file selected';
            const ready = document.getElementById('proof-ready-' + input.id.replace('proof-', ''));
            if (ready) {
                ready.classList.add('hidden');
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
