<?php
require_once __DIR__ . '/includes/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $newPassword = trim($_POST['newPassword'] ?? '');

    if ($email === '' || $newPassword === '') {
        $error = 'Email and new password are required.';
    } else {
        $db = getDbConnection();
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 0) {
                $error = 'No account found with that email.';
            } else {
                $stmt->close();
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $update = $db->prepare('UPDATE users SET password = ? WHERE email = ?');
                if ($update) {
                    $update->bind_param('ss', $hashedPassword, $email);
                    if ($update->execute()) {
                        $success = 'Password updated. You can now log in.';
                    } else {
                        $error = 'Password update failed. Please try again.';
                    }
                    $update->close();
                } else {
                    $error = 'Password update failed. Please try again.';
                }
            }

            if ($stmt && $stmt->num_rows === 0) {
                $stmt->close();
            }
        } else {
            $error = 'Password update failed. Please try again.';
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
    <div class="mx-auto mt-20 max-w-md rounded-2xl border border-emerald-100 bg-white p-6">
        <div class="mb-4">
            <a href="landingpage.php" class="text-sm font-semibold text-emerald-600 hover:text-emerald-700">← Back to Home</a>
        </div>
        <h1 class="font-display text-3xl">Forgot Password</h1>
        <?php if ($error): ?>
            <p class="mt-2 text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif ($success): ?>
            <p class="mt-2 text-sm text-emerald-600"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form method="POST" class="mt-6 space-y-3">
            <input 
                class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" 
                type="email" 
                name="email"
                placeholder="Registered email" 
                required>
            <input 
                class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" 
                type="password" 
                name="newPassword"
                placeholder="New password" 
                required>
            <button 
                class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700 shadow-lg w-full" 
                type="submit">Send reset link</button>
        </form>
        <div class="mt-4 text-sm text-slate-600">
            <a href="login.php" class="hover:underline">Back to login</a>
        </div>
    </div>
</body>
</html>
