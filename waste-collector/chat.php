<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/workflow.php';
requireRole('waste-collector');
$pageTitle = 'Chat';
$role = 'waste-collector';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/waste-collector-sidebar.php';

$db = getDbConnection();
$collectorId = (int) ($_SESSION['user_id'] ?? 0);
$tab = $_GET['tab'] ?? 'residents';
$tab = in_array($tab, ['residents', 'admin', 'centers'], true) ? $tab : 'residents';
$chatWith = (int) ($_GET['chat_with'] ?? 0);
$requestId = (int) ($_GET['request_id'] ?? 0);

$residentContacts = dbFetchAll(
    $db,
    "SELECT pr.id AS request_id, pr.status, pr.pickup_date, pr.preferred_time_slot,
            u.id, u.name, u.email, pz.name AS zone_name
     FROM pickup_requests pr
     JOIN users u ON u.id = pr.resident_id
     JOIN pickup_zones pz ON pz.id = pr.zone_id
     WHERE pr.assigned_collector_id = ?
     ORDER BY pr.updated_at DESC, pr.id DESC",
    'i',
    [$collectorId]
);
$adminContacts = dbFetchAll($db, "SELECT id, name, email FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 5");
$centerContacts = dbFetchAll(
    $db,
    "SELECT DISTINCT contacts.id, contacts.name, contacts.email
     FROM (
         SELECT u.id, u.name, u.email
         FROM center_collection_requests ccr
         JOIN users u ON u.id = ccr.center_id
         WHERE ccr.assigned_collector_id = ?
           AND u.role = 'center'
           AND u.is_active = 1
           AND u.approval_status = 'APPROVED'
         UNION
         SELECT u.id, u.name, u.email
         FROM intake_records ir
         JOIN users u ON u.id = ir.center_id
         WHERE ir.collector_id = ?
           AND u.role = 'center'
           AND u.is_active = 1
           AND u.approval_status = 'APPROVED'
     ) AS contacts
     ORDER BY contacts.name ASC",
    'ii',
    [$collectorId, $collectorId]
);
$activeContacts = $tab === 'admin'
    ? $adminContacts
    : ($tab === 'centers' ? $centerContacts : $residentContacts);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_message') {
    $message = trim($_POST['message'] ?? '');
    $receiverId = (int) ($_POST['receiver_id'] ?? 0);
    $postedRequestId = (int) ($_POST['request_id'] ?? 0);
    $tab = $_POST['tab'] ?? $tab;
    $tab = in_array($tab, ['residents', 'admin', 'centers'], true) ? $tab : 'residents';
    $activeContacts = $tab === 'admin'
        ? $adminContacts
        : ($tab === 'centers' ? $centerContacts : $residentContacts);

    $allowedReceiver = false;
    $messageRequestId = null;
    foreach ($activeContacts as $contact) {
        if ((int) $contact['id'] === $receiverId) {
            if ($tab !== 'residents' || (int) ($contact['request_id'] ?? 0) === $postedRequestId) {
                $allowedReceiver = true;
                $messageRequestId = $tab === 'residents' ? $postedRequestId : null;
                break;
            }
        }
    }

    if ($message !== '' && $receiverId > 0 && $allowedReceiver) {
        dbExecute(
            $db,
            'INSERT INTO messages (sender_id, receiver_id, pickup_request_id, body, created_at) VALUES (?, ?, ?, ?, NOW())',
            'iiis',
            [$collectorId, $receiverId, $messageRequestId, $message]
        );
        $chatWith = $receiverId;
        $requestId = (int) ($messageRequestId ?? 0);
    }
}

$currentContact = null;
foreach ($activeContacts as $contact) {
    if ((int) $contact['id'] === $chatWith && ($tab !== 'residents' || (int) ($contact['request_id'] ?? 0) === $requestId)) {
        $currentContact = $contact;
        break;
    }
}
if (!$currentContact) {
    $chatWith = 0;
    $requestId = 0;
}

$messages = [];
if ($chatWith > 0) {
    if ($tab === 'residents') {
        dbExecute($db, 'UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND receiver_id = ? AND pickup_request_id = ? AND read_at IS NULL', 'iii', [$chatWith, $collectorId, $requestId]);
        $messages = dbFetchAll(
            $db,
            "SELECT sender_id, body, created_at
             FROM messages
             WHERE pickup_request_id = ?
               AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
             ORDER BY created_at ASC
             LIMIT 50",
            'iiiii',
            [$requestId, $collectorId, $chatWith, $chatWith, $collectorId]
        );
    } else {
        dbExecute($db, 'UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND receiver_id = ? AND pickup_request_id IS NULL AND read_at IS NULL', 'ii', [$chatWith, $collectorId]);
        $messages = dbFetchAll(
            $db,
            "SELECT sender_id, body, created_at
             FROM messages
             WHERE pickup_request_id IS NULL
               AND ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
             ORDER BY created_at ASC
             LIMIT 50",
            'iiii',
            [$collectorId, $chatWith, $chatWith, $collectorId]
        );
    }
}
?>

<div class="space-y-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Chat</h1>
        <p class="text-sm text-slate-500">Messages with residents, admin, and centers</p>
    </div>

    <div class="grid gap-4 md:grid-cols-[300px_1fr]">
        <div class="space-y-2">
            <div class="flex gap-2 border-b border-slate-200">
                <a href="?tab=residents" class="px-4 py-2 text-sm font-medium <?php echo $tab === 'residents' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'text-slate-600'; ?>">Residents</a>
                <a href="?tab=admin" class="px-4 py-2 text-sm font-medium <?php echo $tab === 'admin' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'text-slate-600'; ?>">Admin</a>
                <a href="?tab=centers" class="px-4 py-2 text-sm font-medium <?php echo $tab === 'centers' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'text-slate-600'; ?>">Centers</a>
            </div>
            <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm max-h-[600px] overflow-y-auto">
                <div class="space-y-2 p-3">
                    <?php foreach ($activeContacts as $contact): ?>
                        <?php
                            $contactRequestId = (int) ($contact['request_id'] ?? 0);
                            $unread = $tab === 'residents'
                                ? dbFetchOne($db, 'SELECT COUNT(*) AS total FROM messages WHERE sender_id = ? AND receiver_id = ? AND pickup_request_id = ? AND read_at IS NULL', 'iii', [(int) $contact['id'], $collectorId, $contactRequestId])
                                : dbFetchOne($db, 'SELECT COUNT(*) AS total FROM messages WHERE sender_id = ? AND receiver_id = ? AND pickup_request_id IS NULL AND read_at IS NULL', 'ii', [(int) $contact['id'], $collectorId]);
                        ?>
                        <form method="GET">
                            <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="chat_with" value="<?php echo (int) $contact['id']; ?>">
                            <?php if ($tab === 'residents'): ?>
                                <input type="hidden" name="request_id" value="<?php echo $contactRequestId; ?>">
                            <?php endif; ?>
                            <button class="w-full rounded-lg border px-3 py-2 text-left text-sm transition <?php echo $chatWith === (int) $contact['id'] && ($tab !== 'residents' || $requestId === $contactRequestId) ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 hover:bg-slate-50'; ?>" type="submit">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="font-medium text-slate-900"><?php echo htmlspecialchars($contact['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        <?php if ($tab === 'residents'): ?>
                                            <p class="text-xs text-slate-500"><?php echo htmlspecialchars($contact['zone_name'], ENT_QUOTES, 'UTF-8'); ?> · Request #<?php echo $contactRequestId; ?></p>
                                            <p class="text-xs text-slate-500"><?php echo htmlspecialchars(trim(($contact['pickup_date'] ?: 'Schedule pending') . ' ' . ($contact['preferred_time_slot'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></p>
                                        <?php else: ?>
                                            <p class="text-xs text-slate-500"><?php echo htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ((int) ($unread['total'] ?? 0) > 0): ?>
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700"><?php echo (int) $unread['total']; ?></span>
                                    <?php endif; ?>
                                </div>
                            </button>
                        </form>
                    <?php endforeach; ?>
                    <?php if (!$activeContacts): ?>
                        <p class="text-sm text-slate-500">No <?php echo $tab === 'admin' ? 'admin contacts' : ($tab === 'centers' ? 'centers' : 'resident conversations'); ?> available yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div>
            <div class="rounded-2xl border border-emerald-100 bg-white/90 shadow-sm flex items-center justify-center p-8">
                <div class="text-center w-full">
                    <?php if ($chatWith === 0): ?>
                        <p class="text-slate-500">Select a <?php echo $tab === 'admin' ? 'admin contact' : ($tab === 'centers' ? 'center' : 'resident'); ?> to start chatting</p>
                    <?php elseif (!$messages): ?>
                        <p class="text-slate-500">No messages yet. Say hello.</p>
                    <?php else: ?>
                        <?php if ($currentContact): ?>
                            <div class="mb-4 border-b border-emerald-100 pb-3 text-left">
                                <p class="font-medium text-slate-900"><?php echo htmlspecialchars($currentContact['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="text-xs text-slate-500">
                                    <?php echo $tab === 'residents'
                                        ? htmlspecialchars('Request #' . $requestId . ' · ' . ($currentContact['zone_name'] ?? ''), ENT_QUOTES, 'UTF-8')
                                        : htmlspecialchars($currentContact['email'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            </div>
                        <?php endif; ?>
                        <div class="max-h-[460px] space-y-2 overflow-y-auto text-left">
                            <?php foreach ($messages as $message): ?>
                                <div class="rounded-xl border border-emerald-100 bg-white p-3">
                                    <p class="text-xs text-slate-500 mb-1"><?php echo $message['sender_id'] == $collectorId ? 'You' : 'Contact'; ?></p>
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
                            <input type="hidden" name="request_id" value="<?php echo (int) $requestId; ?>">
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
