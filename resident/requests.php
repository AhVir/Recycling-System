<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('resident');
$pageTitle = 'Pickup Requests';
$role = 'resident';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/resident-sidebar.php';

$db = getDbConnection();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';
$showForm = $_GET['form'] ?? '';
$pickupTypes = ['ONE_TIME', 'RECURRING'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_request') {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        $pickupType = $_POST['pickup_type'] ?? '';
        $wasteType = trim($_POST['waste_type'] ?? '');
        $pickupDate = trim($_POST['pickup_date'] ?? '');
        $timeSlot = trim($_POST['preferred_time_slot'] ?? '');
        $addressNote = trim($_POST['address_note'] ?? '');

        $zone = dbFetchOne($db, "SELECT id FROM pickup_zones WHERE id = ? AND status = 'APPROVED'", 'i', [$zoneId]);
        $duplicate = null;

        if (!$zone) {
            $error = 'Select an approved pickup zone.';
        } elseif (!in_array($pickupType, $pickupTypes, true)) {
            $error = 'Select a valid pickup type.';
        } elseif ($wasteType === '' || $pickupDate === '' || $timeSlot === '' || $addressNote === '') {
            $error = 'Pickup type, waste type, date, time slot, and address/note are required.';
        } elseif ($pickupDate < date('Y-m-d')) {
            $error = 'Pickup date cannot be in the past.';
        } else {
            $duplicate = dbFetchOne(
                $db,
                "SELECT id
                 FROM pickup_requests
                 WHERE resident_id = ?
                   AND pickup_date = ?
                   AND preferred_time_slot = ?
                   AND status IN ('PENDING','ASSIGNED','ON_THE_WAY','ARRIVED')
                 LIMIT 1",
                'iss',
                [$userId, $pickupDate, $timeSlot]
            );
        }

        if (!$error && $duplicate) {
            $error = 'You already have an active request for that date and time slot.';
        }

        if (!$error) {
            $ok = dbExecute(
                $db,
                "INSERT INTO pickup_requests
                    (resident_id, zone_id, pickup_type, waste_type, pickup_date, preferred_time_slot, address_note, notes, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', NOW(), NOW())",
                'iissssss',
                [$userId, $zoneId, $pickupType, $wasteType, $pickupDate, $timeSlot, $addressNote, $addressNote]
            );

            if ($ok) {
                $admin = dbFetchOne($db, "SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
                if ($admin) {
                    addNotification($db, (int) $admin['id'], 'New Pickup Request', 'A resident submitted a pickup request.');
                }
                $success = 'Pickup request created.';
            } else {
                $error = 'Unable to create pickup request.';
            }
        }
    }

    if ($action === 'create_zone') {
        $zoneName = trim($_POST['zone_name'] ?? '');
        $city = trim($_POST['city'] ?? '');

        if ($zoneName === '' || $city === '') {
            $error = 'Zone name and city are required.';
        }

        if (!$error) {
        $ok = dbExecute(
            $db,
            "INSERT INTO pickup_zones (name, city, status, requested_by, created_at)
             VALUES (?, ?, 'PENDING', ?, NOW())",
            'ssi',
            [$zoneName, $city, $userId]
        );

        if ($ok) {
            $admin = dbFetchOne($db, "SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
            if ($admin) {
                addNotification($db, (int) $admin['id'], 'New Zone Request', 'A resident requested a new pickup zone.');
            }
            $success = 'Zone request submitted.';
        } else {
            $error = 'Unable to submit zone request.';
        }
        }
    }
}

$approvedZones = dbFetchAll($db, "SELECT id, name, city FROM pickup_zones WHERE status = 'APPROVED' ORDER BY name ASC");
$requests = dbFetchAll(
    $db,
    "SELECT pr.id, pr.status, pr.created_at, pr.pickup_type, pr.waste_type, pr.pickup_date, pr.preferred_time_slot, pz.name AS zone_name
     FROM pickup_requests pr
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     WHERE pr.resident_id = ?
     ORDER BY pr.created_at DESC",
    'i',
    [$userId]
);
?>

<div class="space-y-6">
    <div>
        <h1 class="font-display text-3xl text-slate-900">Pickup Requests</h1>
        <p class="text-sm text-slate-500">Create and manage your pickup requests</p>
    </div>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-xl text-slate-900">Active Requests</h2>
            <div class="flex flex-wrap gap-2">
                <a href="?form=pickup" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-glow transition-all hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">New Request</a>
                <a href="?form=zone" class="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 transition-all hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500">Request New Zone</a>
            </div>
        </div>
        <?php if ($error): ?>
            <p class="mb-3 text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="mb-3 text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($showForm === 'pickup'): ?>
            <form method="POST" class="mb-5 grid gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 md:grid-cols-2">
                <input type="hidden" name="action" value="create_request">
                <select class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="zone_id" required>
                    <option value="">Select zone</option>
                    <?php foreach ($approvedZones as $zone): ?>
                        <option value="<?php echo (int) $zone['id']; ?>"><?php echo htmlspecialchars($zone['name'] . ' - ' . $zone['city'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="pickup_type" class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="pickup_type" required>
                    <option value="">Pickup type</option>
                    <option value="ONE_TIME">ONE_TIME</option>
                    <option value="RECURRING">RECURRING</option>
                </select>
                <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="waste_type" placeholder="Waste type" required>
                <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="date" name="pickup_date" min="<?php echo date('Y-m-d'); ?>" required>
                <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="preferred_time_slot" placeholder="Preferred time slot" required>
                <textarea class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 md:col-span-2" name="address_note" placeholder="Address / note" required></textarea>
                <div class="md:col-span-2">
                    <button class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-glow transition-all hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500" type="submit">Submit Request</button>
                </div>
            </form>
        <?php elseif ($showForm === 'zone'): ?>
            <form method="POST" class="mb-5 grid gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 md:grid-cols-2">
                <input type="hidden" name="action" value="create_zone">
                <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="zone_name" placeholder="Zone name" required>
                <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="city" placeholder="City" required>
                <div class="md:col-span-2">
                    <button class="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 transition-all hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500" type="submit">Submit Zone Request</button>
                </div>
            </form>
        <?php endif; ?>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-3 font-semibold">Request ID</th>
                    <th class="px-3 py-3 font-semibold">Zone</th>
                    <th class="px-3 py-3 font-semibold">Schedule</th>
                    <th class="px-3 py-3 font-semibold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$requests): ?>
                    <tr>
                        <td class="px-3 py-3 text-slate-700" colspan="4">No pickup requests yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $request): ?>
                        <tr>
                            <td class="px-3 py-3 text-slate-700">REQ-<?php echo (int) $request['id']; ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($request['zone_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700">
                                <?php echo htmlspecialchars(($request['pickup_date'] ?? 'Unscheduled') . ' / ' . ($request['preferred_time_slot'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="px-3 py-3 text-slate-700">
                                <span class="inline-flex rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700">
                                    <?php echo htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
