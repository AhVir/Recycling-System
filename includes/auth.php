<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/workflow.php';

function requireRole(string $role): void
{
    if (!isset($_SESSION['user_id']) || empty($_SESSION['role'])) {
        header('Location: /login.php');
        exit;
    }

    if ($_SESSION['role'] !== $role) {
        header('Location: /login.php');
        exit;
    }

    $db = getDbConnection();
    ensureAdminWorkflowSchema($db);
    $user = dbFetchOne(
        $db,
        'SELECT approval_status, is_active FROM users WHERE id = ? LIMIT 1',
        'i',
        [(int) $_SESSION['user_id']]
    );

    if (!$user) {
        session_unset();
        session_destroy();
        header('Location: /login.php');
        exit;
    }

    $approvalStatus = $user['approval_status'] ?? 'APPROVED';
    if ($approvalStatus !== 'APPROVED' || (int) ($user['is_active'] ?? 1) !== 1) {
        session_unset();
        session_destroy();
        $reason = $approvalStatus === 'PENDING' ? 'pending' : 'declined';
        header('Location: /login.php?approval=' . $reason);
        exit;
    }
}
