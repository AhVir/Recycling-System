<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('admin');
$pageTitle = 'Smart Waste System - Centers';
$role = 'admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$db = getDbConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $centerId = (int) ($_POST['center_id'] ?? 0);

    if ($action === 'edit_center') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid center name and email.';
        }
        if (!$error) {
        $ok = dbExecute($db, "UPDATE users SET name = ?, email = ? WHERE id = ? AND role = 'center'", 'ssi', [$name, $email, $centerId]);
        $success = $ok ? 'Center updated.' : 'Unable to update center.';
        }
    }

    if ($action === 'delete_center') {
        $usage = dbFetchOne(
            $db,
            "SELECT
                (SELECT COUNT(*) FROM recycling_records WHERE center_id = ?) +
                (SELECT COUNT(*) FROM center_collection_requests WHERE center_id = ?) +
                (SELECT COUNT(*) FROM messages WHERE sender_id = ? OR receiver_id = ?) AS total",
            'iiii',
            [$centerId, $centerId, $centerId, $centerId]
        );
        if ((int) ($usage['total'] ?? 0) > 0) {
            $error = 'Center has workflow history and cannot be deleted.';
        } else {
            $ok = dbExecute($db, "DELETE FROM users WHERE id = ? AND role = 'center'", 'i', [$centerId]);
            $success = $ok ? 'Center deleted.' : 'Unable to delete center.';
        }
    }
}

$centers = dbFetchAll(
    $db,
    "SELECT u.id, u.name, u.email,
            (SELECT COUNT(*) FROM recycling_records rr WHERE rr.center_id = u.id) AS records
     FROM users u
     WHERE u.role = 'center' AND u.approval_status = 'APPROVED'
     ORDER BY u.id DESC"
);
?>
<div class="space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="font-display text-3xl">Recycling Centers</h1>
            <a href="overview.php" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 bg-brand-600 text-white hover:bg-brand-700 shadow-glow">Pending Approvals</a>
        </div>
        <?php if ($error): ?>
            <p class="text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <div class="mb-4 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-slate-600">
                New recycling center accounts are approved from the admin overview. Use this page for reviewing and maintaining existing center records.
            </div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-3 font-semibold">Center Name</th><th class="px-3 py-3 font-semibold">Location</th><th class="px-3 py-3 font-semibold">Contact Person</th><th class="px-3 py-3 font-semibold">Email</th><th class="px-3 py-3 font-semibold">Records</th><th class="px-3 py-3 font-semibold">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-emerald-50">
                    <?php if (!$centers): ?>
                        <tr><td class="px-3 py-3 text-slate-700" colspan="6">No centers found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($centers as $center): ?>
                            <tr>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($center['name'] ?? 'Center', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700">Location pending update</td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($center['name'] ?? 'Center', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($center['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="px-3 py-3 text-slate-700"><?php echo (int) $center['records']; ?></td>
                                <td class="px-3 py-3 text-slate-700"><div class="flex gap-2"><form method="POST"><input type="hidden" name="action" value="edit_center"><input type="hidden" name="center_id" value="<?php echo (int) $center['id']; ?>"><input type="hidden" name="name" value="<?php echo htmlspecialchars($center['name'] ?? 'Center', ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="email" value="<?php echo htmlspecialchars($center['email'], ENT_QUOTES, 'UTF-8'); ?>"><button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Edit</button></form><form method="POST"><input type="hidden" name="action" value="delete_center"><input type="hidden" name="center_id" value="<?php echo (int) $center['id']; ?>"><button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-60 border border-brand-200 bg-white text-brand-700 hover:bg-brand-50" type="submit">Delete</button></form></div></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
