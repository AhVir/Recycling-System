<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('admin');
$pageTitle = 'Smart Waste System - Chat';
$role = 'admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/admin-sidebar.php';

$db = getDbConnection();
$adminId = (int) ($_SESSION['user_id'] ?? 0);
$tab = $_GET['tab'] ?? 'residents';
$tab = in_array($tab, ['residents', 'collectors', 'centers'], true) ? $tab : 'residents';
$chatWith = (int) ($_GET['chat_with'] ?? 0);

$residentContacts = dbFetchAll($db, "SELECT id, name, email FROM users WHERE role = 'resident' ORDER BY name ASC LIMIT 20");
$collectorContacts = dbFetchAll($db, "SELECT id, name, email FROM users WHERE role = 'waste-collector' AND approval_status = 'APPROVED' ORDER BY name ASC LIMIT 20");
$centerContacts = dbFetchAll($db, "SELECT id, name, email FROM users WHERE role = 'center' AND approval_status = 'APPROVED' ORDER BY name ASC LIMIT 20");
$activeContacts = $tab === 'collectors'
    ? $collectorContacts
    : ($tab === 'centers' ? $centerContacts : $residentContacts);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_message') {
    $message = trim($_POST['message'] ?? '');
    $receiverId = (int) ($_POST['receiver_id'] ?? 0);
    $tab = $_POST['tab'] ?? $tab;
    $tab = in_array($tab, ['residents', 'collectors', 'centers'], true) ? $tab : 'residents';
    $activeContacts = $tab === 'collectors'
        ? $collectorContacts
        : ($tab === 'centers' ? $centerContacts : $residentContacts);
    $allowedReceiver = false;
    foreach ($activeContacts as $contact) {
        if ((int) $contact['id'] === $receiverId) {
            $allowedReceiver = true;
            break;
        }
    }

    if ($message !== '' && $receiverId > 0 && $allowedReceiver) {
        dbExecute(
            $db,
            'INSERT INTO messages (sender_id, receiver_id, body, created_at) VALUES (?, ?, ?, NOW())',
            'iis',
            [$adminId, $receiverId, $message]
        );
        $chatWith = $receiverId;
    }
}

$currentContact = null;
foreach ($activeContacts as $contact) {
    if ((int) $contact['id'] === $chatWith) {
        $currentContact = $contact;
        break;
    }
}
if (!$currentContact) {
    $chatWith = 0;
}

$messages = [];
if ($chatWith > 0) {
    dbExecute($db, 'UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND receiver_id = ? AND pickup_request_id IS NULL AND read_at IS NULL', 'ii', [$chatWith, $adminId]);
    $messages = dbFetchAll(
        $db,
        "SELECT sender_id, body, created_at
         FROM messages
         WHERE pickup_request_id IS NULL
           AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
         ORDER BY created_at ASC
         LIMIT 50",
        'iiii',
        [$adminId, $chatWith, $chatWith, $adminId]
    );
}
?>
<div class="space-y-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Chat Management</h1>
            <p class="text-sm text-slate-500">Manage conversations with residents, collectors, and centers</p>
        </div>
        <div class="grid gap-4 md:grid-cols-[300px_1fr]">
            <div class="space-y-2">
                <div class="flex gap-2 border-b border-slate-200">
                    <a href="?tab=residents" class="px-4 py-2 text-sm font-medium <?php echo $tab === 'residents' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'text-slate-600'; ?>">Residents</a>
                    <a href="?tab=collectors" class="px-4 py-2 text-sm font-medium <?php echo $tab === 'collectors' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'text-slate-600'; ?>">Collectors</a>
                    <a href="?tab=centers" class="px-4 py-2 text-sm font-medium <?php echo $tab === 'centers' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'text-slate-600'; ?>">Centers</a>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm max-h-[600px] overflow-y-auto">
                    <div class="space-y-2 p-3">
                        <?php foreach ($activeContacts as $contact): ?>
                            <form method="GET">
                                <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="chat_with" value="<?php echo (int) $contact['id']; ?>">
                                <button class="w-full rounded-lg border px-3 py-2 text-left text-sm transition <?php echo $chatWith === (int) $contact['id'] ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 hover:bg-slate-50'; ?>" type="submit">
                                    <p class="font-medium text-slate-900"><?php echo htmlspecialchars($contact['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-xs text-slate-500"><?php echo htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </button>
                            </form>
                        <?php endforeach; ?>
                        <?php if (!$activeContacts): ?>
                            <p class="text-sm text-slate-500">No <?php echo $tab === 'collectors' ? 'collectors' : ($tab === 'centers' ? 'centers' : 'residents'); ?> available yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div>
                <div class="rounded-2xl border border-emerald-100 bg-white/90 shadow-sm flex items-center justify-center p-8">
                    <div class="text-center w-full">
                        <?php if ($chatWith === 0): ?>
                            <p class="text-slate-500">Select a <?php echo $tab === 'collectors' ? 'collector' : ($tab === 'centers' ? 'center' : 'resident'); ?> to start chatting</p>
                        <?php elseif (!$messages): ?>
                            <p class="text-slate-500">No messages yet. Say hello.</p>
                        <?php else: ?>
                            <?php if ($currentContact): ?>
                                <div class="mb-4 border-b border-emerald-100 pb-3 text-left">
                                    <p class="font-medium text-slate-900"><?php echo htmlspecialchars($currentContact['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-xs text-slate-500"><?php echo htmlspecialchars($currentContact['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                            <?php endif; ?>
                            <div class="max-h-[460px] space-y-2 overflow-y-auto text-left">
                                <?php foreach ($messages as $message): ?>
                                    <div class="rounded-xl border border-emerald-100 bg-white p-3">
                                        <p class="text-xs text-slate-500 mb-1"><?php echo $message['sender_id'] == $adminId ? 'You' : 'Contact'; ?></p>
                                        <p class="text-sm text-slate-700"><?php echo htmlspecialchars($message['body'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($chatWith > 0): ?>
                            <form method="POST" class="mt-3 flex gap-2">
                                <input type="hidden" name="action" value="send_message">
                                <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="receiver_id" value="<?php echo (int) $chatWith; ?>">
                                <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="message" placeholder="Type a message" value="">
                                <button class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-glow transition-all hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500" type="submit">Send</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
