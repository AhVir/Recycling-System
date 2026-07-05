<?php 
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('center');
header('Location: overview.php');
exit;
$pageTitle = 'Recycling Centers';
$role = 'center';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/center-sidebar.php';

$db = getDbConnection();
$success = '';
$viewCenterId = (int) ($_GET['view_center'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_center') {
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $plainPassword = $_POST['password'] ?? '';
        if ($name === '' || $email === '' || $plainPassword === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $success = 'Enter a valid center name, email, and password.';
        }
        $password = password_hash($plainPassword, PASSWORD_DEFAULT);
        if ($name !== '' && $email !== '' && $plainPassword !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $ok = dbExecute(
            $db,
            "INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, 'center', NOW())",
            'sss',
            [$name, $email, $password]
        );
        $success = $ok ? 'Center added.' : 'Unable to add center.';
        }
    }

    if ($action === 'edit_center') {
        $editCenterId = (int) ($_POST['center_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $success = 'Enter a valid center name and email.';
        }
        $ok = $name !== '' && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && dbExecute($db, "UPDATE users SET name = ?, email = ? WHERE id = ? AND role = 'center'", 'ssi', [$name, $email, $editCenterId]);
        $success = $ok ? 'Center updated.' : 'Unable to update center.';
    }
}

$centers = dbFetchAll(
    $db,
    "SELECT u.id, u.name, u.email
     FROM users u
     WHERE u.role = 'center'
     ORDER BY u.id DESC"
);
$viewCenter = null;
if ($viewCenterId > 0) {
    $viewCenter = dbFetchOne($db, "SELECT id, name, email FROM users WHERE id = ? AND role = 'center'", 'i', [$viewCenterId]);
}
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-display text-3xl text-slate-900">Recycling Centers</h1>
            <p class="text-sm text-slate-500">Manage recycling facilities</p>
        </div>
        <a href="#add-center" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700">
                Add Center
        </a>
    </div>
    <?php if ($success): ?>
        <p class="text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <?php if ($viewCenter): ?>
        <p class="text-sm text-slate-600">Viewing <?php echo htmlspecialchars($viewCenter['name'], ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars($viewCenter['email'], ENT_QUOTES, 'UTF-8'); ?>.</p>
    <?php endif; ?>
    <form id="add-center" method="POST" class="grid gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 md:grid-cols-3">
        <input type="hidden" name="action" value="add_center">
        <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="name" placeholder="Center name" required>
        <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="email" name="email" placeholder="Email" required>
        <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" type="password" name="password" placeholder="Password" required>
        <div class="md:col-span-3">
            <button class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700" type="submit">Save Center</button>
        </div>
    </form>

    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-emerald-100 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-3 font-semibold">Center Name</th>
                    <th class="px-3 py-3 font-semibold">Manager</th>
                    <th class="px-3 py-3 font-semibold">Location</th>
                    <th class="px-3 py-3 font-semibold">Status</th>
                    <th class="px-3 py-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-emerald-50">
                <?php if (!$centers): ?>
                    <tr>
                        <td class="px-3 py-3 text-slate-700" colspan="5">No recycling centers found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($centers as $center): ?>
                        <tr>
                            <td class="px-3 py-3 font-medium text-slate-900"><?php echo htmlspecialchars($center['name'] ?? 'Center', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700"><?php echo htmlspecialchars($center['email'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="px-3 py-3 text-slate-700">Location pending update</td>
                            <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs bg-emerald-100 text-emerald-700">ACTIVE</span></td>
                            <td class="px-3 py-3">
                                <div class="flex gap-2">
                                    <form method="GET">
                                        <input type="hidden" name="view_center" value="<?php echo (int) $center['id']; ?>">
                                        <button class="text-emerald-600 hover:text-emerald-700 text-xs font-semibold" type="submit">View</button>
                                    </form>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="edit_center">
                                        <input type="hidden" name="center_id" value="<?php echo (int) $center['id']; ?>">
                                        <input type="hidden" name="name" value="<?php echo htmlspecialchars($center['name'] ?? 'Center', ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="email" value="<?php echo htmlspecialchars($center['email'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button class="text-blue-600 hover:text-blue-700 text-xs font-semibold" type="submit">Edit</button>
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
