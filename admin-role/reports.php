<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('admin');
$pageTitle = 'Smart Waste System - Reports';
$role = 'admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$db = getDbConnection();
$adminId = (int) ($_SESSION['user_id'] ?? 0);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'generate_report') {
        addNotification($db, $adminId, 'Report Generated', 'Summary report generated from live system metrics.');
        $success = 'Summary report generated.';
    }

    if ($action === 'delete_report') {
        $reportId = (int) ($_POST['report_id'] ?? 0);
        if ($reportId > 0) {
            $ok = dbExecute(
                $db,
                'DELETE FROM notifications WHERE id = ? AND user_id = ? AND title = ? LIMIT 1',
                'iis',
                [$reportId, $adminId, 'Report Generated']
            );
            $success = $ok ? 'Report removed.' : 'Unable to remove report.';
        }
    }

    if ($action === 'download_report') {
        $totalRequests = dbFetchOne($db, 'SELECT COUNT(*) AS total FROM pickup_requests');
        $completedRequests = dbFetchOne($db, "SELECT COUNT(*) AS total FROM pickup_requests WHERE status = 'COLLECTED'");
        $pendingRequests = dbFetchOne($db, "SELECT COUNT(*) AS total FROM pickup_requests WHERE status = 'PENDING'");
        $recyclingValue = dbFetchOne($db, 'SELECT COALESCE(SUM(revenue_bdt), 0) AS total FROM recycling_records');

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="smart-waste-report-' . date('Ymd-His') . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Generated At', date('Y-m-d H:i:s')]);
        fputcsv($output, []);
        fputcsv($output, ['Total Requests', (int) ($totalRequests['total'] ?? 0)]);
        fputcsv($output, ['Completed Requests', (int) ($completedRequests['total'] ?? 0)]);
        fputcsv($output, ['Pending Requests', (int) ($pendingRequests['total'] ?? 0)]);
        fputcsv($output, ['Recycling Value (BDT)', number_format((float) ($recyclingValue['total'] ?? 0), 0, '.', '')]);
        fclose($output);
        exit;
    }
}

$totalRequests = dbFetchOne($db, 'SELECT COUNT(*) AS total FROM pickup_requests');
$completedRequests = dbFetchOne($db, "SELECT COUNT(*) AS total FROM pickup_requests WHERE status = 'COLLECTED'");
$pendingRequests = dbFetchOne($db, "SELECT COUNT(*) AS total FROM pickup_requests WHERE status = 'PENDING'");

$adminUser = dbFetchOne($db, "SELECT name FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
$adminName = $adminUser['name'] ?? 'System Admin';

$reportHistory = dbFetchAll(
    $db,
    'SELECT id, body, created_at FROM notifications WHERE user_id = ? AND title = ? ORDER BY created_at DESC LIMIT 5',
    'is',
    [$adminId, 'Report Generated']
);
$latestReport = $reportHistory[0] ?? null;
?>
<div class="space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="font-display text-3xl">Reports</h1>
            <form method="POST">
                <input type="hidden" name="action" value="generate_report">
                <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 bg-brand-600 text-white hover:bg-brand-700 shadow-glow" type="submit">Generate Summary Report</button>
            </form>
        </div>
        <?php if ($error): ?>
            <p class="text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm"><p class="text-sm text-slate-500">Total Requests</p><p class="mt-2 font-display text-2xl"><?php echo (int) ($totalRequests['total'] ?? 0); ?></p></div>
            <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm"><p class="text-sm text-slate-500">Completed Requests</p><p class="mt-2 font-display text-2xl"><?php echo (int) ($completedRequests['total'] ?? 0); ?></p></div>
            <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm"><p class="text-sm text-slate-500">Pending Requests</p><p class="mt-2 font-display text-2xl"><?php echo (int) ($pendingRequests['total'] ?? 0); ?></p></div>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <h2 class="mb-3 font-display text-xl">Latest Generated Report</h2>
            <?php if ($latestReport): ?>
                <p class="text-sm text-gray-500"><?php echo htmlspecialchars($latestReport['body'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="mt-2 text-xs text-slate-500">Generated <?php echo htmlspecialchars(date('m/d/Y, h:i A', strtotime($latestReport['created_at'])), ENT_QUOTES, 'UTF-8'); ?></p>
            <?php else: ?>
                <p class="text-sm text-gray-500">No report generated in this session yet.</p>
            <?php endif; ?>
        </div>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <h2 class="mb-3 font-display text-xl">Report History</h2>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-3 font-semibold">Title</th><th class="px-3 py-3 font-semibold">Type</th><th class="px-3 py-3 font-semibold">Generated By</th><th class="px-3 py-3 font-semibold">Created At</th><th class="px-3 py-3 font-semibold">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$reportHistory): ?>
                        <tr><td class="px-3 py-3 text-slate-700" colspan="5">No report history yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($reportHistory as $report): ?>
                            <tr>
                                <td class="px-3 py-3 text-slate-700">Summary Report #<?php echo (int) $report['id']; ?></td>
                                <td class="px-3 py-3 text-slate-700">COLLECTION</td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars(date('m/d/Y, h:i A', strtotime($report['created_at'])), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700">
                                    <div class="flex gap-2">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="download_report">
                                            <input type="hidden" name="report_id" value="<?php echo (int) $report['id']; ?>">
                                            <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Download</button>
                                        </form>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="delete_report">
                                            <input type="hidden" name="report_id" value="<?php echo (int) $report['id']; ?>">
                                            <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Delete</button>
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
