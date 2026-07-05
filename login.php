<?php
require_once __DIR__ . '/includes/workflow.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $db = getDbConnection();
        ensureAdminWorkflowSchema($db);
        $stmt = $db->prepare('SELECT id, email, password, role, approval_status, is_active FROM users WHERE email = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($user && password_verify($password, $user['password'])) {
                if (($user['approval_status'] ?? 'APPROVED') === 'PENDING') {
                    $error = 'Your account is awaiting admin approval.';
                } elseif (($user['approval_status'] ?? 'APPROVED') === 'DECLINED') {
                    $error = 'Your account approval was declined.';
                } elseif ((int) ($user['is_active'] ?? 1) !== 1) {
                    $error = 'Your account is inactive. Contact the administrator.';
                } else {
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];

                $redirects = [
                    'admin' => 'admin-role/overview.php',
                    'waste-collector' => 'waste-collector/overview.php',
                    'resident' => 'resident/overview.php',
                    'center' => 'center/overview.php'
                ];

                $destination = $redirects[$_SESSION['role']] ?? 'login.php';
                header('Location: ' . $destination);
                exit;
                }
            }
        }

        if ($error === '') {
        $pendingStmt = $db->prepare('SELECT status FROM pending_users WHERE email = ? LIMIT 1');
        if ($pendingStmt) {
            $pendingStmt->bind_param('s', $email);
            $pendingStmt->execute();
            $pending = $pendingStmt->get_result()?->fetch_assoc();
            $pendingStmt->close();
            if ($pending) {
                if ($pending['status'] === 'PENDING') {
                    $error = 'Your account is awaiting admin approval.';
                } elseif ($pending['status'] === 'DECLINED') {
                    $error = 'Your account approval was declined.';
                } else {
                    $error = 'Your account has already been approved. Please sign in again.';
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } else {
            $error = 'Invalid email or password.';
        }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <title>Smart Waste System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="antialiased">
    <div class="mx-auto mt-20 max-w-md rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm">
        <div class="mb-4">
            <a href="landingpage.php" class="text-sm font-semibold text-emerald-600 hover:text-emerald-700">← Back to Home</a>
        </div>
        <h1 class="font-display text-3xl">Login</h1>
        <?php if (isset($_GET['registered'])): ?>
            <p class="mt-2 text-sm text-emerald-600">Account created. Please sign in.</p>
        <?php elseif (isset($_GET['pending'])): ?>
            <p class="mt-2 text-sm text-emerald-600">Registration submitted. Wait for admin approval before signing in.</p>
        <?php elseif (($_GET['approval'] ?? '') === 'pending'): ?>
            <p class="mt-2 text-sm text-red-600">Your account is awaiting admin approval.</p>
        <?php elseif (($_GET['approval'] ?? '') === 'declined'): ?>
            <p class="mt-2 text-sm text-red-600">Your account approval was declined.</p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="mt-2 text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form method="POST" class="mt-6 space-y-3">
            <input 
                class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" 
                type="email" 
                name="email"
                placeholder="Email" 
                required>
            <input 
                class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" 
                type="password" 
                name="password"
                placeholder="Password" 
                required>
            <button 
                class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700 shadow-lg w-full" 
                type="submit">Sign in</button>
        </form>
        <div class="mt-4 text-sm text-slate-600">
            <a href="create_account.php" class="hover:underline">Create account</a> | <a href="forget_pass.php" class="hover:underline">Forgot password</a>
        </div>
    </div>
</body>
</html>
