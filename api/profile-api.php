<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/profile-manager.php';
require_once __DIR__ . '/../includes/schema-migration.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

ensureProfileSchema(getDbConnection());
$db = getDbConnection();
$manager = new ProfileManager($db);
$userId = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get-profile':
            $profile = $manager->getUserProfile($userId);
            if ($profile) {
                // Mask password
                unset($profile['password']);
                echo json_encode(['success' => true, 'data' => $profile]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Profile not found']);
            }
            break;

        case 'update-profile':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'POST required']);
                break;
            }

            $data = [
                'name' => $_POST['name'] ?? '',
                'email' => $_POST['email'] ?? '',
                'phone' => $_POST['phone'] ?? '',
                'address' => $_POST['address'] ?? ''
            ];

            // Handle profile image upload
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../uploads/profile';
                $filename = $manager->saveProfileImage($_FILES['profile_image'], $uploadDir);
                if ($filename) {
                    $data['profile_image'] = $filename;
                    // Delete old image if exists
                    $old = $manager->getUserProfile($userId);
                    if ($old && $old['profile_image']) {
                        $oldPath = $uploadDir . '/' . $old['profile_image'];
                        if (file_exists($oldPath)) {
                            unlink($oldPath);
                        }
                    }
                }
            }

            $result = $manager->updateProfile($userId, $data);
            
            if ($result['success']) {
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode($result);
            }
            break;

        case 'change-password':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'POST required']);
                break;
            }

            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            $result = $manager->changePassword($userId, $currentPassword, $newPassword, $confirmPassword);
            
            if ($result['success']) {
                echo json_encode($result);
            } else {
                http_response_code(400);
                echo json_encode($result);
            }
            break;

        case 'get-stats':
            $role = $_SESSION['role'] ?? '';
            $stats = [];

            switch ($role) {
                case 'resident':
                    $stats = $manager->getResidentStats($userId);
                    break;
                case 'waste-collector':
                    $stats = $manager->getCollectorStats($userId);
                    break;
                case 'center':
                    $stats = $manager->getCenterStats($userId);
                    break;
                case 'admin':
                    $stats = $manager->getAdminStats();
                    break;
            }

            echo json_encode(['success' => true, 'data' => $stats]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
