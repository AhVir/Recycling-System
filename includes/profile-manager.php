<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/workflow.php';

class ProfileManager {
    private mysqli $db;
    
    public function __construct(mysqli $db) {
        $this->db = $db;
    }

    /**
     * Check if table exists
     */
    private function tableExists(string $tableName): bool {
        $result = $this->db->query(
            "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$tableName' LIMIT 1"
        );
        return $result && $result->num_rows > 0;
    }

    /**
     * Get user profile by ID
     */
    public function getUserProfile(int $userId): ?array {
        $user = dbFetchOne(
            $this->db,
            'SELECT id, name, email, role, phone, address, profile_image, worker_id, organization_name, 
                    created_at, updated_at, approval_status, is_active FROM users WHERE id = ? LIMIT 1',
            'i',
            [$userId]
        );
        
        return $user;
    }

    /**
     * Update user profile information
     */
    public function updateProfile(int $userId, array $data): array {
        $response = ['success' => false, 'message' => '', 'errors' => []];

        // Validate input
        if (empty($data['name'])) {
            $response['errors']['name'] = 'Name is required';
        }
        if (!empty($data['email'])) {
            // Check email uniqueness
            $existing = dbFetchOne(
                $this->db,
                'SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1',
                'si',
                [$data['email'], $userId]
            );
            if ($existing) {
                $response['errors']['email'] = 'Email already in use';
            }
        }
        if (!empty($data['phone'])) {
            // Validate phone format (basic)
            if (!preg_match('/^\+?[\d\s\-\(\)]{10,}$/', $data['phone'])) {
                $response['errors']['phone'] = 'Invalid phone format';
            }
        }

        if (!empty($response['errors'])) {
            $response['message'] = 'Validation failed';
            return $response;
        }

        // Prepare update query
        $updates = [];
        $types = '';
        $params = [];

        if (!empty($data['name'])) {
            $updates[] = 'name = ?';
            $types .= 's';
            $params[] = $data['name'];
        }
        if (isset($data['email']) && !empty($data['email'])) {
            $updates[] = 'email = ?';
            $types .= 's';
            $params[] = $data['email'];
        }
        if (isset($data['phone'])) {
            $updates[] = 'phone = ?';
            $types .= 's';
            $params[] = $data['phone'];
        }
        if (isset($data['address'])) {
            $updates[] = 'address = ?';
            $types .= 's';
            $params[] = $data['address'];
        }
        if (!empty($data['profile_image'])) {
            $updates[] = 'profile_image = ?';
            $types .= 's';
            $params[] = $data['profile_image'];
        }

        if (empty($updates)) {
            $response['message'] = 'No fields to update';
            return $response;
        }

        $updates[] = 'updated_at = NOW()';
        $types .= 'i';
        $params[] = $userId;

        $sql = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = ? LIMIT 1';
        $ok = dbExecute($this->db, $sql, $types, $params);

        if ($ok) {
            $response['success'] = true;
            $response['message'] = 'Profile updated successfully';
        } else {
            $response['message'] = 'Failed to update profile';
        }

        return $response;
    }

    /**
     * Change user password
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): array {
        $response = ['success' => false, 'message' => ''];

        // Validate inputs
        if (strlen($newPassword) < 8) {
            $response['message'] = 'New password must be at least 8 characters';
            return $response;
        }

        if ($newPassword !== $confirmPassword) {
            $response['message'] = 'New passwords do not match';
            return $response;
        }

        // Get current password hash
        $user = dbFetchOne(
            $this->db,
            'SELECT password FROM users WHERE id = ? LIMIT 1',
            'i',
            [$userId]
        );

        if (!$user) {
            $response['message'] = 'User not found';
            return $response;
        }

        // Verify current password
        if (!password_verify($currentPassword, $user['password'])) {
            $response['message'] = 'Current password is incorrect';
            return $response;
        }

        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update password
        $ok = dbExecute(
            $this->db,
            'UPDATE users SET password = ?, updated_at = NOW() WHERE id = ? LIMIT 1',
            'si',
            [$hashedPassword, $userId]
        );

        if ($ok) {
            $response['success'] = true;
            $response['message'] = 'Password changed successfully';
        } else {
            $response['message'] = 'Failed to change password';
        }

        return $response;
    }

    /**
     * Save profile image
     */
    public function saveProfileImage(array $file, string $uploadDir): ?string {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        if (($file['size'] ?? 0) <= 0 || (int)$file['size'] > 5 * 1024 * 1024) {
            return null; // File too large
        }

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
        
        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            return null;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file((string)$file['tmp_name']);
        if (!in_array($mimeType, $allowedMimeTypes, true)) {
            return null;
        }

        // Create upload directory if doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Generate unique filename
        $filename = time() . '-' . md5($file['name']) . '.' . $extension;
        $filepath = $uploadDir . '/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return $filename;
        }

        return null;
    }

    /**
     * Get resident statistics
     */
    public function getResidentStats(int $userId): array {
        $stats = [
            'total_requests' => 0,
            'completed_pickups' => 0,
            'active_requests' => 0,
            'ratings_submitted' => 0
        ];

        // Get total and completed requests
        $result = dbFetchOne(
            $this->db,
            'SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status IN ("COMPLETED", "COLLECTED") THEN 1 ELSE 0 END) as completed
             FROM pickup_requests WHERE resident_id = ?',
            'i',
            [$userId]
        );
        
        if ($result) {
            $stats['total_requests'] = (int)$result['total'];
            $stats['completed_pickups'] = (int)$result['completed'];
        }

        // Get active requests
        $active = dbFetchOne(
            $this->db,
            'SELECT COUNT(*) as count FROM pickup_requests WHERE resident_id = ? AND status NOT IN ("COMPLETED", "CANCELLED", "COLLECTED")',
            'i',
            [$userId]
        );
        
        if ($active) {
            $stats['active_requests'] = (int)$active['count'];
        }

        // Get ratings submitted (if ratings table exists)
        if ($this->tableExists('ratings')) {
            $ratings = dbFetchOne(
                $this->db,
                'SELECT COUNT(*) as count FROM ratings WHERE resident_id = ? OR user_id = ?',
                'ii',
                [$userId, $userId]
            );
            
            if ($ratings) {
                $stats['ratings_submitted'] = (int)$ratings['count'];
            }
        }

        return $stats;
    }

    /**
     * Get collector statistics
     */
    public function getCollectorStats(int $userId): array {
        $stats = [
            'assigned_tasks' => 0,
            'completed_pickups' => 0,
            'assigned_zones' => 0,
            'average_rating' => 0.0
        ];

        // Get assigned and completed tasks
        if ($this->tableExists('task_updates')) {
            $result = dbFetchOne(
                $this->db,
                'SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status IN ("COMPLETED", "COLLECTED") THEN 1 ELSE 0 END) as completed
                 FROM task_updates WHERE collector_id = ?',
                'i',
                [$userId]
            );
            
            if ($result) {
                $stats['assigned_tasks'] = (int)$result['total'];
                $stats['completed_pickups'] = (int)$result['completed'];
            }
        }

        // Get assigned zones
        if ($this->tableExists('waste_collector_zones')) {
            $zones = dbFetchOne(
                $this->db,
                'SELECT COUNT(DISTINCT zone_id) as count FROM waste_collector_zones WHERE collector_id = ?',
                'i',
                [$userId]
            );
            
            if ($zones) {
                $stats['assigned_zones'] = (int)$zones['count'];
            }
        }

        // Get average rating (if ratings table exists)
        if ($this->tableExists('ratings')) {
            $rating = dbFetchOne(
                $this->db,
                'SELECT AVG(rating) as avg_rating FROM ratings WHERE collector_id = ?',
                'i',
                [$userId]
            );
            
            if ($rating && $rating['avg_rating']) {
                $stats['average_rating'] = round((float)$rating['avg_rating'], 2);
            }
        }

        return $stats;
    }

    /**
     * Get center statistics
     */
    public function getCenterStats(int $userId): array {
        $stats = [
            'total_intake_records' => 0,
            'total_recycled_weight' => 0.0,
            'estimated_value' => 0.0,
            'processed_records' => 0
        ];

        // Get intake records count and weight
        $result = dbFetchOne(
            $this->db,
            'SELECT 
                COUNT(*) as total,
                SUM(weight_kg) as total_weight
             FROM intake_records WHERE center_id = ?',
            'i',
            [$userId]
        );
        
        if ($result) {
            $stats['total_intake_records'] = (int)$result['total'];
            $stats['total_recycled_weight'] = (float)($result['total_weight'] ?? 0);
        }

        // Get processed records count
        $processed = dbFetchOne(
            $this->db,
            'SELECT COUNT(*) as count FROM task_updates WHERE destination_center_id = ? AND status IN ("ARRIVED", "COLLECTED", "COMPLETED")',
            'i',
            [$userId]
        );
        
        if ($processed) {
            $stats['processed_records'] = (int)$processed['count'];
        }

        // Estimate value (basic: weight * rate per kg, adjust as needed)
        $pricePerKg = 5; // Assume 5 units per kg
        $stats['estimated_value'] = round($stats['total_recycled_weight'] * $pricePerKg, 2);

        return $stats;
    }

    /**
     * Get admin statistics
     */
    public function getAdminStats(): array {
        $stats = [
            'total_users' => 0,
            'total_zones' => 0,
            'total_requests' => 0,
            'total_recycling_volume' => 0.0
        ];

        // Get total users by role
        $users = dbFetchOne(
            $this->db,
            'SELECT COUNT(*) as count FROM users WHERE is_active = 1',
            '',
            []
        );
        
        if ($users) {
            $stats['total_users'] = (int)$users['count'];
        }

        // Get total zones
        $zones = dbFetchOne(
            $this->db,
            'SELECT COUNT(*) as count FROM pickup_zones',
            '',
            []
        );
        
        if ($zones) {
            $stats['total_zones'] = (int)$zones['count'];
        }

        // Get total requests
        $requests = dbFetchOne(
            $this->db,
            'SELECT COUNT(*) as count FROM pickup_requests',
            '',
            []
        );
        
        if ($requests) {
            $stats['total_requests'] = (int)$requests['count'];
        }

        // Get total recycling volume
        $volume = dbFetchOne(
            $this->db,
            'SELECT SUM(weight_kg) as total FROM intake_records',
            '',
            []
        );
        
        if ($volume) {
            $stats['total_recycling_volume'] = (float)($volume['total'] ?? 0);
        }

        return $stats;
    }
}
