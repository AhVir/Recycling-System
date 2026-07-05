<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('resident');
$pageTitle = 'Smart Waste System';
$role = 'resident';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/resident-sidebar.php';

$db = getDbConnection();
$residentId = (int) ($_SESSION['user_id'] ?? 0);
$admin = dbFetchOne($db, "SELECT id, name FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
$tab = $_GET['tab'] ?? 'collectors';
$tab = in_array($tab, ['collectors', 'support'], true) ? $tab : 'collectors';
$chatWith = (int) ($_GET['chat_with'] ?? 0);
$requestId = (int) ($_GET['request_id'] ?? 0);

$collectorContacts = dbFetchAll(
    $db,
    "SELECT pr.id AS request_id, pr.status, pr.pickup_date, pr.preferred_time_slot, pr.updated_at,
            u.id AS collector_id, u.name AS collector_name, u.email AS collector_email,
            pz.name AS zone_name
     FROM pickup_requests pr
     JOIN users u ON u.id = pr.assigned_collector_id
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     WHERE pr.resident_id = ? AND pr.assigned_collector_id IS NOT NULL
     ORDER BY pr.updated_at DESC, pr.id DESC",
    'i',
    [$residentId]
);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_message') {
    $message = trim($_POST['message'] ?? '');
    $receiverId = (int) ($_POST['receiver_id'] ?? 0);
    $tab = $_POST['tab'] ?? $tab;
    $tab = in_array($tab, ['collectors', 'support'], true) ? $tab : 'collectors';
    $requestId = (int) ($_POST['request_id'] ?? 0);
    $allowedReceiver = false;
    $messageRequestId = null;
    if ($tab === 'support' && $admin && $receiverId === (int) $admin['id']) {
        $allowedReceiver = true;
    } elseif ($tab === 'collectors') {
        foreach ($collectorContacts as $contact) {
            if ((int) $contact['collector_id'] === $receiverId && (int) $contact['request_id'] === $requestId) {
                $allowedReceiver = true;
                $messageRequestId = $requestId;
                break;
            }
        }
    }

    if ($message !== '' && $receiverId > 0 && $allowedReceiver) {
        dbExecute(
            $db,
            'INSERT INTO messages (sender_id, receiver_id, pickup_request_id, body, created_at) VALUES (?, ?, ?, ?, NOW())',
            'iiis',
            [$residentId, $receiverId, $messageRequestId, $message]
        );
        if ($admin && $receiverId === (int) $admin['id']) {
            addNotification($db, (int) $admin['id'], 'Resident Support Message', 'A resident sent a support message.');
        }
        $chatWith = $receiverId;
    }
}

$activeCollectorContact = null;
if ($tab === 'collectors') {
    foreach ($collectorContacts as $contact) {
        if ((int) $contact['request_id'] === $requestId && (int) $contact['collector_id'] === $chatWith) {
            $activeCollectorContact = $contact;
            break;
        }
    }
    if (!$activeCollectorContact && $collectorContacts) {
        $activeCollectorContact = $collectorContacts[0];
        $chatWith = (int) $activeCollectorContact['collector_id'];
        $requestId = (int) $activeCollectorContact['request_id'];
    }
}

$currentContact = null;
if ($tab === 'support' && $admin) {
    $currentContact = [
        'id' => (int) $admin['id'],
        'name' => $admin['name'],
        'subtitle' => 'System Support'
    ];
    $chatWith = (int) $admin['id'];
} elseif ($activeCollectorContact) {
    $schedule = trim(((string) ($activeCollectorContact['pickup_date'] ?? '')) . ' ' . ((string) ($activeCollectorContact['preferred_time_slot'] ?? '')));
    $currentContact = [
        'id' => (int) $activeCollectorContact['collector_id'],
        'name' => $activeCollectorContact['collector_name'],
        'subtitle' => trim($activeCollectorContact['zone_name'] . ' · ' . ($schedule !== '' ? $schedule : 'Schedule pending'))
    ];
}

$messages = [];
if ($chatWith > 0) {
    if ($tab === 'collectors') {
        dbExecute($db, 'UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND receiver_id = ? AND pickup_request_id = ? AND read_at IS NULL', 'iii', [$chatWith, $residentId, $requestId]);
    $messages = dbFetchAll(
        $db,
        "SELECT sender_id, body, created_at
         FROM messages
         WHERE pickup_request_id = ?
           AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
         ORDER BY created_at ASC
         LIMIT 50",
        'iiiii',
        [$requestId, $residentId, $chatWith, $chatWith, $residentId]
    );
    } else {
        dbExecute($db, 'UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND receiver_id = ? AND pickup_request_id IS NULL AND read_at IS NULL', 'ii', [$chatWith, $residentId]);
        $messages = dbFetchAll(
            $db,
            "SELECT sender_id, body, created_at
             FROM messages
             WHERE pickup_request_id IS NULL
               AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
             ORDER BY created_at ASC
             LIMIT 50",
            'iiii',
            [$residentId, $chatWith, $chatWith, $residentId]
        );
    }
}
?>

<div class="space-y-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Chat</h1>
        <p class="text-sm text-slate-500">Messages with collectors and support</p>
    </div>

    <div class="grid gap-4 md:grid-cols-[300px_1fr]">
        <div class="space-y-2">
            <div class="flex gap-2 border-b border-slate-200">
                <a href="?tab=collectors" class="px-4 py-2 text-sm font-medium <?php echo $tab === 'collectors' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'text-slate-600'; ?>">Collectors</a>
                <a href="?tab=support" class="px-4 py-2 text-sm font-medium <?php echo $tab === 'support' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'text-slate-600'; ?>">Support</a>
            </div>
            <div class="max-h-[600px] overflow-y-auto rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
                <div class="space-y-2">
                    <?php if ($tab === 'collectors'): ?>
                        <?php foreach ($collectorContacts as $contact): ?>
                            <form method="GET">
                                <input type="hidden" name="tab" value="collectors">
                                <input type="hidden" name="chat_with" value="<?php echo (int) $contact['collector_id']; ?>">
                                <input type="hidden" name="request_id" value="<?php echo (int) $contact['request_id']; ?>">
                                <button class="w-full rounded-lg border px-3 py-2 text-left text-sm transition <?php echo $requestId === (int) $contact['request_id'] && $chatWith === (int) $contact['collector_id'] ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 hover:bg-slate-50'; ?>" type="submit">
                                    <p class="font-medium text-slate-900"><?php echo htmlspecialchars($contact['collector_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-xs text-slate-500"><?php echo htmlspecialchars($contact['zone_name'], ENT_QUOTES, 'UTF-8'); ?> · Request #<?php echo (int) $contact['request_id']; ?></p>
                                    <p class="text-xs text-slate-500"><?php echo htmlspecialchars(trim(($contact['pickup_date'] ?: 'Schedule pending') . ' ' . ($contact['preferred_time_slot'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></p>
                                </button>
                            </form>
                        <?php endforeach; ?>
                        <?php if (!$collectorContacts): ?>
                            <p class="text-sm text-slate-500">No assigned collector conversations yet.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if ($admin): ?>
                            <form method="GET">
                                <input type="hidden" name="tab" value="support">
                                <input type="hidden" name="chat_with" value="<?php echo (int) $admin['id']; ?>">
                                <button class="w-full rounded-lg border px-3 py-2 text-left text-sm transition <?php echo $chatWith === (int) $admin['id'] ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 hover:bg-slate-50'; ?>" type="submit">
                                    <p class="font-medium text-slate-900"><?php echo htmlspecialchars($admin['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-xs text-slate-500">System Support</p>
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="text-sm text-slate-500">Support is unavailable.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div>
            <div class="rounded-2xl border border-emerald-100 bg-white/90 p-6 shadow-sm">
                <?php if ($chatWith === 0 || !$currentContact): ?>
                    <p class="text-slate-500">Select a conversation to start messaging</p>
                <?php else: ?>
                    <div class="mb-4 border-b border-emerald-100 pb-3">
                        <p class="font-medium text-slate-900"><?php echo htmlspecialchars($currentContact['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="text-xs text-slate-500"><?php echo htmlspecialchars($currentContact['subtitle'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <?php if (!$messages): ?>
                        <p class="text-slate-500">No messages yet. Say hello.</p>
                    <?php else: ?>
                        <div class="max-h-[460px] space-y-2 overflow-y-auto">
                            <?php foreach ($messages as $message): ?>
                                <div class="rounded-xl border border-emerald-100 bg-white p-3">
                                    <p class="mb-1 text-xs text-slate-500"><?php echo $message['sender_id'] == $residentId ? 'You' : htmlspecialchars($currentContact['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-sm text-slate-700"><?php echo htmlspecialchars($message['body'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php if ($chatWith > 0 && $currentContact): ?>
                <form method="POST" class="mt-3 flex gap-2">
                    <input type="hidden" name="action" value="send_message">
                    <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="request_id" value="<?php echo (int) $requestId; ?>">
                    <input type="hidden" name="receiver_id" value="<?php echo (int) $chatWith; ?>">
                    <input class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" name="message" placeholder="Type a message" value="">
                    <button class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-glow transition-all hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500" type="submit">Send</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
