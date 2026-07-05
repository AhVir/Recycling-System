<?php
require_once __DIR__ . '/includes/workflow.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $roleInput = $_POST['role'] ?? '';
    $workerId = trim($_POST['worker_id'] ?? '');
    $organizationName = trim($_POST['organization_name'] ?? '');

    $roleMap = [
        'RESIDENT' => 'resident',
        'WASTE_COLLECTOR' => 'waste-collector',
        'RECYCLING_CENTER' => 'center'
    ];

    if ($fullName === '' || $email === '' || $password === '' || $roleInput === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (!isset($roleMap[$roleInput])) {
        $error = 'Invalid role selection.';
    } else {
        $role = $roleMap[$roleInput];
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $db = getDbConnection();
        ensureAdminWorkflowSchema($db);
        $existingUser = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $existingPending = $db->prepare('SELECT id FROM pending_users WHERE email = ? LIMIT 1');
        $emailExists = false;
        if ($existingUser) {
            $existingUser->bind_param('s', $email);
            $existingUser->execute();
            $emailExists = (bool) ($existingUser->get_result()?->fetch_assoc());
            $existingUser->close();
        }
        if (!$emailExists && $existingPending) {
            $existingPending->bind_param('s', $email);
            $existingPending->execute();
            $emailExists = (bool) ($existingPending->get_result()?->fetch_assoc());
            $existingPending->close();
        }

        if ($emailExists) {
            $error = 'Email already exists.';
        } else {
            $approvalStatus = $role === 'resident' ? 'APPROVED' : 'PENDING';
            $isActive = $role === 'resident' ? 1 : 0;
            $verificationDocument = null;

            if ($role !== 'resident') {
                if ($workerId === '') {
                    $error = 'Worker ID or certification number is required.';
                } elseif ($role === 'center' && $organizationName === '') {
                    $error = 'Organization name is required for recycling centers.';
                } elseif (empty($_FILES['verification_document']['name'])) {
                    $error = 'Upload a PDF, JPG, JPEG, or PNG verification document.';
                } else {
                    $verificationDocument = saveVerificationDocument(
                        $_FILES['verification_document'],
                        __DIR__ . '/uploads/verification'
                    );
                    if ($verificationDocument === null) {
                        $error = 'Verification document must be PDF, JPG, JPEG, or PNG and 5 MB or smaller.';
                    }
                }
            }
        }

        if (!$error) {
            $stmt = $db->prepare(
                'INSERT INTO users
                 (name, email, password, role, is_active, approval_status, verification_document, worker_id, organization_name, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            if ($stmt) {
                $stmt->bind_param(
                    'ssssissss',
                    $fullName,
                    $email,
                    $hashedPassword,
                    $role,
                    $isActive,
                    $approvalStatus,
                    $verificationDocument,
                    $workerId,
                    $organizationName
                );
                if ($stmt->execute()) {
                    $stmt->close();
                    if ($role !== 'resident') {
                        $admin = dbFetchOne($db, "SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
                        if ($admin) {
                            addNotification($db, (int) $admin['id'], 'Account Approval Needed', $fullName . ' submitted verification for admin approval.');
                        }
                    }

                    header('Location: login.php?' . ($approvalStatus === 'APPROVED' ? 'registered=1' : 'pending=1'));
                    exit;
                }

                if ($verificationDocument) {
                    $path = __DIR__ . '/' . $verificationDocument;
                    if (is_file($path)) {
                        unlink($path);
                    }
                }
                $error = 'Registration failed. Please try again.';
                $stmt->close();
            } else {
                $error = 'Registration failed. Please try again.';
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
    <div class="mx-auto mt-20 max-w-md rounded-2xl border border-emerald-100 bg-white p-6">
        <div class="mb-4">
            <a href="landingpage.php" class="text-sm font-semibold text-emerald-600 hover:text-emerald-700">← Back to Home</a>
        </div>
        <h1 class="font-display text-3xl">Register</h1>
        <?php if ($error): ?>
            <p class="mt-2 text-sm text-red-600"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data" class="mt-6 space-y-3">
            <input 
                class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" 
                type="text"
                name="fullName"
                placeholder="Full name" 
                required>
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
            <select 
                id="role"
                class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" 
                name="role"
                required>
                <option value="">Select role</option>
                <option value="RESIDENT">Resident</option>
                <option value="WASTE_COLLECTOR">Waste Collector</option>
                <option value="RECYCLING_CENTER">Recycling Center</option>
            </select>
            <div id="verification-fields" class="hidden space-y-3">
                <input 
                    class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" 
                    type="text"
                    name="worker_id"
                    placeholder="Worker ID / certification number">
                <input 
                    id="organization_name"
                    class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" 
                    type="text"
                    name="organization_name"
                    placeholder="Organization name">
                <input 
                    class="w-full rounded-xl border border-emerald-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" 
                    type="file"
                    name="verification_document"
                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
            </div>
            <button 
                class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 bg-emerald-600 text-white hover:bg-emerald-700 shadow-lg w-full" 
                type="submit">Create account</button>
        </form>
        <div class="mt-4 text-sm text-slate-600">
            <a href="login.php" class="hover:underline">Back to login</a>
        </div>
    </div>
    <script>
        const roleSelect = document.getElementById('role');
        const verificationFields = document.getElementById('verification-fields');
        const organizationName = document.getElementById('organization_name');

        function syncVerificationFields() {
            const needsVerification = roleSelect.value === 'WASTE_COLLECTOR' || roleSelect.value === 'RECYCLING_CENTER';
            verificationFields.classList.toggle('hidden', !needsVerification);
            organizationName.classList.toggle('hidden', roleSelect.value !== 'RECYCLING_CENTER');
        }

        roleSelect.addEventListener('change', syncVerificationFields);
        syncVerificationFields();
    </script>
</body>
</html>
