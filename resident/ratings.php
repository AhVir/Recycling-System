<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('resident');
$pageTitle = 'Collector Ratings';
$role = 'resident';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/resident-sidebar.php';

$db = getDbConnection();
$userId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_rating') {
    $requestId = (int) ($_POST['pickup_request_id'] ?? 0);
    $ratingValue = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    $request = dbFetchOne(
        $db,
        "SELECT pr.id, pr.assigned_collector_id, cr.id AS rating_id
         FROM pickup_requests pr
         LEFT JOIN collector_ratings cr ON cr.pickup_request_id = pr.id
         WHERE pr.id = ? AND pr.resident_id = ? AND pr.status = 'COLLECTED'
         LIMIT 1",
        'ii',
        [$requestId, $userId]
    );

    if (!$request || !$request['assigned_collector_id']) {
        $error = 'Choose a completed pickup to rate.';
    } elseif ($request['rating_id']) {
        $error = 'This pickup has already been rated.';
    } elseif ($ratingValue < 1 || $ratingValue > 5) {
        $error = 'Rating must be between 1 and 5 stars.';
    } else {
        $ok = dbExecute(
            $db,
            'INSERT INTO collector_ratings (pickup_request_id, resident_id, collector_id, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            'iiiis',
            [(int) $request['id'], $userId, (int) $request['assigned_collector_id'], $ratingValue, $comment]
        );
        $success = $ok ? 'Rating submitted.' : 'Unable to submit rating.';
    }
}

$rateableRequests = dbFetchAll(
    $db,
    "SELECT pr.id, pr.updated_at, u.name AS collector_name
     FROM pickup_requests pr
     JOIN users u ON u.id = pr.assigned_collector_id
     LEFT JOIN collector_ratings cr ON cr.pickup_request_id = pr.id
     WHERE pr.resident_id = ? AND pr.status = 'COLLECTED' AND cr.id IS NULL
     ORDER BY pr.updated_at DESC",
    'i',
    [$userId]
);

$ratings = dbFetchAll(
    $db,
    "SELECT cr.rating, cr.comment, cr.created_at, u.name AS collector_name
     FROM collector_ratings cr
     JOIN users u ON u.id = cr.collector_id
     WHERE cr.resident_id = ?
     ORDER BY cr.created_at DESC",
    'i',
    [$userId]
);
?>

<div class="space-y-6">
    <div>
        <h1 class="font-display text-3xl text-slate-900">Collector Ratings</h1>
        <p class="text-sm text-slate-500">Review recent pickups and leave feedback</p>
    </div>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-display text-xl text-slate-900">Recent Ratings</h2>
        </div>
        <?php if ($error): ?>
            <p class="mb-3 text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="mb-3 text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form method="POST" class="mb-5 grid gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 md:grid-cols-2">
            <input type="hidden" name="action" value="add_rating">
            <select class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="pickup_request_id" required>
                <option value="">Completed pickup</option>
                <?php foreach ($rateableRequests as $request): ?>
                    <option value="<?php echo (int) $request['id']; ?>">
                        REQ-<?php echo (int) $request['id']; ?> - <?php echo htmlspecialchars($request['collector_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="rating" required>
                <option value="">Star rating</option>
                <option value="5">5 stars</option>
                <option value="4">4 stars</option>
                <option value="3">3 stars</option>
                <option value="2">2 stars</option>
                <option value="1">1 star</option>
            </select>
            <textarea class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 md:col-span-2" name="comment" placeholder="Optional comment"></textarea>
            <div class="md:col-span-2">
                <button class="inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-700 transition-all hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500" type="submit">Add Rating</button>
            </div>
        </form>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-3 font-semibold">Collector</th>
                    <th class="px-3 py-3 font-semibold">Score</th>
                    <th class="px-3 py-3 font-semibold">Comment</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$ratings): ?>
                    <tr>
                        <td class="px-3 py-3 text-slate-700" colspan="3">No ratings yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($ratings as $rating): ?>
                        <tr>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($rating['collector_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo (int) $rating['rating']; ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($rating['comment'], ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
