<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('resident');
header('Location: requests.php');
exit;
$pageTitle = 'Resident Dashboard';
$role = 'resident';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/resident-sidebar.php';

$db = getDbConnection();
$userId = (int) ($_SESSION['user_id'] ?? 0);

$totalRequests = dbFetchOne($db, 'SELECT COUNT(*) AS total FROM pickup_requests WHERE resident_id = ?', 'i', [$userId]);
$completedRequests = dbFetchOne($db, "SELECT COUNT(*) AS total FROM pickup_requests WHERE resident_id = ? AND status = 'COLLECTED'", 'i', [$userId]);
$openRequests = dbFetchOne($db, "SELECT COUNT(*) AS total FROM pickup_requests WHERE resident_id = ? AND status IN ('PENDING','ASSIGNED','ON_THE_WAY','ARRIVED')", 'i', [$userId]);
$avgRating = dbFetchOne($db, 'SELECT COALESCE(AVG(rating), 0) AS avg_rating FROM collector_ratings WHERE resident_id = ?', 'i', [$userId]);

$collectionTrend = 0;
if (($totalRequests['total'] ?? 0) > 0) {
    $collectionTrend = round(((int) ($completedRequests['total'] ?? 0) / (int) $totalRequests['total']) * 100);
}

$requestRows = dbFetchAll(
    $db,
    "SELECT pr.id, pr.status, pr.created_at, pz.name AS zone_name
     FROM pickup_requests pr
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     WHERE pr.resident_id = ?
     ORDER BY pr.created_at DESC
     LIMIT 5",
    'i',
    [$userId]
);

$ratingRows = dbFetchAll(
    $db,
    "SELECT u.name AS collector_name, cr.rating, cr.comment
     FROM collector_ratings cr
     JOIN users u ON u.id = cr.collector_id
     WHERE cr.resident_id = ?
     ORDER BY cr.created_at DESC
     LIMIT 5",
    'i',
    [$userId]
);

?>

<div class="space-y-6">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="font-display text-3xl text-slate-900">Resident Dashboard</h1>
            <p class="text-sm text-slate-500">Manage pickup requests and track service updates</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="requests.php?form=zone" class="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 transition-all hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500">Request New Zone</a>
            <a href="requests.php?form=pickup" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-glow transition-all hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">Request Pickup</a>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <p class="text-sm text-slate-500">Collection Trends</p>
            <p class="mt-2 font-display text-3xl text-slate-900"><?php echo (int) $collectionTrend; ?>%</p>
            <p class="mt-1 text-xs text-emerald-700">Based on completed pickups</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <p class="text-sm text-slate-500">Open Requests</p>
            <p class="mt-2 font-display text-3xl text-slate-900"><?php echo (int) ($openRequests['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs text-emerald-700">Awaiting completion</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <p class="text-sm text-slate-500">Completed Pickups</p>
            <p class="mt-2 font-display text-3xl text-slate-900"><?php echo (int) ($completedRequests['total'] ?? 0); ?></p>
            <p class="mt-1 text-xs text-emerald-700">Total completed</p>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <p class="text-sm text-slate-500">Collector Rating</p>
            <p class="mt-2 font-display text-3xl text-slate-900"><?php echo number_format((float) ($avgRating['avg_rating'] ?? 0), 1); ?></p>
            <p class="mt-1 text-xs text-emerald-700">Average rating</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <h2 class="mb-4 font-display text-xl text-slate-900">Pickup Request Status</h2>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-3 py-3 font-semibold">Request ID</th>
                        <th class="px-3 py-3 font-semibold">Zone</th>
                        <th class="px-3 py-3 font-semibold">Status</th>
                        <th class="px-3 py-3 font-semibold">Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$requestRows): ?>
                        <tr>
                            <td class="px-3 py-3 text-slate-700" colspan="4">No requests yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requestRows as $row): ?>
                            <tr>
                                <td class="px-3 py-3 text-slate-700">REQ-<?php echo (int) $row['id']; ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['zone_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><span class="inline-flex rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700"><?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars(date('m/d/Y, h:i A', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <h2 class="mb-4 font-display text-xl text-slate-900">Collector Ratings</h2>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-3 py-3 font-semibold">Collector</th>
                        <th class="px-3 py-3 font-semibold">Score</th>
                        <th class="px-3 py-3 font-semibold">Comment</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$ratingRows): ?>
                        <tr>
                            <td class="px-3 py-3 text-slate-700" colspan="3">No ratings yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ratingRows as $row): ?>
                            <tr>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['collector_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo (int) $row['rating']; ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($row['comment'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
