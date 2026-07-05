<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('resident');
$pageTitle = 'Track Pickup';
$role = 'resident';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/resident-sidebar.php';

$db = getDbConnection();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$statusFlow = ['PENDING', 'ASSIGNED', 'ON_THE_WAY', 'ARRIVED', 'COLLECTED', 'SENT_TO_CENTER'];

$requests = dbFetchAll(
    $db,
    "SELECT pr.id, pr.status, pr.created_at, pr.updated_at, pr.pickup_type, pr.waste_type,
            pr.pickup_date, pr.preferred_time_slot, pr.assigned_collector_id,
            pz.name AS zone_name,
            collector.name AS collector_name,
            center.name AS destination_center_name
     FROM pickup_requests pr
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     LEFT JOIN users collector ON collector.id = pr.assigned_collector_id
     LEFT JOIN users center ON center.id = pr.destination_center_id
     WHERE pr.resident_id = ?
     ORDER BY pr.created_at DESC, pr.id DESC",
    'i',
    [$userId]
);

$requestIds = array_map(static fn ($row) => (int) $row['id'], $requests);
$updatesByRequest = [];
if ($requestIds) {
    $placeholders = implode(',', array_fill(0, count($requestIds), '?'));
    $types = str_repeat('i', count($requestIds));
    $updates = dbFetchAll(
        $db,
        "SELECT tu.pickup_request_id, tu.status, tu.note, tu.photo_path, tu.created_at, u.name AS collector_name
         FROM task_updates tu
         LEFT JOIN users u ON u.id = tu.collector_id
         WHERE tu.pickup_request_id IN ($placeholders)
         ORDER BY tu.created_at ASC, tu.id ASC",
        $types,
        $requestIds
    );
    foreach ($updates as $update) {
        $updatesByRequest[(int) $update['pickup_request_id']][] = $update;
    }
}
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl text-slate-900">Track Pickup</h1>
            <p class="text-sm text-slate-500">Follow each pickup request independently</p>
        </div>
        <a href="track.php" class="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 transition-all hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500">Refresh</a>
    </div>

    <?php if (!$requests): ?>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <p class="text-sm text-slate-600">No pickup requests found.</p>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($requests as $request): ?>
                <?php
                    $requestId = (int) $request['id'];
                    $status = !empty($request['destination_center_name']) ? 'SENT_TO_CENTER' : (string) ($request['status'] ?? 'PENDING');
                    $currentIndex = array_search($status, $statusFlow, true);
                    $currentIndex = $currentIndex === false ? 0 : $currentIndex;
                    $timeline = [[
                        'status' => 'PENDING',
                        'note' => 'Request Created',
                        'photo_path' => null,
                        'created_at' => $request['created_at'],
                        'collector_name' => null
                    ]];
                    $seenStatuses = ['PENDING' => true];
                    foreach ($updatesByRequest[$requestId] ?? [] as $update) {
                        $timeline[] = $update;
                        $seenStatuses[(string) $update['status']] = true;
                    }
                    if (!empty($request['assigned_collector_id']) && empty($seenStatuses['ASSIGNED'])) {
                        $timeline[] = [
                            'status' => 'ASSIGNED',
                            'note' => 'Collector Assigned',
                            'photo_path' => null,
                            'created_at' => $request['updated_at'] ?: $request['created_at'],
                            'collector_name' => $request['collector_name']
                        ];
                    }
                    usort($timeline, static fn ($a, $b) => strcmp((string) $a['created_at'], (string) $b['created_at']));
                ?>
                <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-display text-xl text-slate-900">Request REQ-<?php echo $requestId; ?></h2>
                            <p class="text-sm text-slate-500">
                                <?php echo htmlspecialchars($request['pickup_type'] ?? '—', ENT_QUOTES, 'UTF-8'); ?>
                                · <?php echo htmlspecialchars($request['waste_type'] ?? '—', ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>
                        <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                            <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <div class="mt-4 grid gap-3 text-sm text-slate-600 md:grid-cols-2">
                        <p><span class="font-semibold text-slate-700">Pickup date:</span> <?php echo htmlspecialchars(($request['pickup_date'] ?? 'Unscheduled') . ' / ' . ($request['preferred_time_slot'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><span class="font-semibold text-slate-700">Assigned collector:</span> <?php echo htmlspecialchars($request['collector_name'] ?? 'Pending assignment', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><span class="font-semibold text-slate-700">Assigned zone:</span> <?php echo htmlspecialchars($request['zone_name'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><span class="font-semibold text-slate-700">Destination recycling center:</span> <?php echo htmlspecialchars($request['destination_center_name'] ?? 'Pending center delivery', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><span class="font-semibold text-slate-700">Current status:</span> <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <?php foreach ($statusFlow as $index => $step): ?>
                            <span class="rounded-full px-3 py-1 <?php echo $index <= $currentIndex ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'; ?>">
                                <?php echo htmlspecialchars(str_replace('_', ' ', $step), ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-5 space-y-2">
                        <?php foreach ($timeline as $entry): ?>
                            <div class="rounded-xl border border-emerald-100 bg-white p-3 text-sm text-slate-600">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-semibold text-slate-800"><?php echo htmlspecialchars(str_replace('_', ' ', (string) $entry['status']), ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-xs text-slate-500"><?php echo htmlspecialchars(date('m/d/Y, h:i A', strtotime((string) $entry['created_at'])), ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <p><?php echo htmlspecialchars((string) ($entry['note'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php if (!empty($entry['collector_name'])): ?>
                                    <p class="text-xs text-slate-500">Collector: <?php echo htmlspecialchars($entry['collector_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($entry['photo_path'])): ?>
                                    <a class="text-xs font-semibold text-emerald-700 hover:text-emerald-800" href="../<?php echo htmlspecialchars(ltrim((string) $entry['photo_path'], '/'), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">View proof image</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
