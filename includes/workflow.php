<?php
require_once __DIR__ . '/db.php';

function dbFetchAll(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return [];
    }

    if ($types !== '' && $params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $rows;
}

function dbFetchOne(mysqli $db, string $sql, string $types = '', array $params = []): ?array
{
    $rows = dbFetchAll($db, $sql, $types, $params);
    return $rows[0] ?? null;
}

function dbExecute(mysqli $db, string $sql, string $types = '', array $params = []): bool
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return false;
    }

    if ($types !== '' && $params) {
        $stmt->bind_param($types, ...$params);
    }

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function dbColumnExists(mysqli $db, string $table, string $column): bool
{
    $row = dbFetchOne(
        $db,
        'SELECT COUNT(*) AS total
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        'ss',
        [$table, $column]
    );

    return (int) ($row['total'] ?? 0) > 0;
}

function dbConstraintExists(mysqli $db, string $constraint): bool
{
    $row = dbFetchOne(
        $db,
        'SELECT COUNT(*) AS total
         FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = ?',
        's',
        [$constraint]
    );

    return (int) ($row['total'] ?? 0) > 0;
}

function ensureAdminWorkflowSchema(mysqli $db): void
{
    static $done = false;
    if ($done) {
        return;
    }

    if (!dbColumnExists($db, 'users', 'is_active')) {
        dbExecute($db, "ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
    }
    if (!dbColumnExists($db, 'users', 'approval_status')) {
        dbExecute($db, "ALTER TABLE users ADD COLUMN approval_status ENUM('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'APPROVED'");
        dbExecute($db, "UPDATE users SET approval_status = 'APPROVED' WHERE approval_status IS NULL OR approval_status = ''");
    }
    if (!dbColumnExists($db, 'users', 'verification_document')) {
        dbExecute($db, 'ALTER TABLE users ADD COLUMN verification_document VARCHAR(255) NULL');
    }
    if (!dbColumnExists($db, 'users', 'worker_id')) {
        dbExecute($db, 'ALTER TABLE users ADD COLUMN worker_id VARCHAR(120) NULL');
    }
    if (!dbColumnExists($db, 'users', 'organization_name')) {
        dbExecute($db, 'ALTER TABLE users ADD COLUMN organization_name VARCHAR(150) NULL');
    }

    if (!dbColumnExists($db, 'center_collection_requests', 'assigned_zone_id')) {
        dbExecute($db, 'ALTER TABLE center_collection_requests ADD COLUMN assigned_zone_id INT NULL');
        dbExecute($db, 'ALTER TABLE center_collection_requests ADD INDEX idx_center_collection_assigned_zone (assigned_zone_id)');
    }
    if (!dbConstraintExists($db, 'fk_center_collection_assigned_zone')) {
        dbExecute(
            $db,
            'ALTER TABLE center_collection_requests
             ADD CONSTRAINT fk_center_collection_assigned_zone
             FOREIGN KEY (assigned_zone_id) REFERENCES pickup_zones(id)
             ON DELETE SET NULL'
        );
    }

    if (!dbColumnExists($db, 'pickup_requests', 'destination_center_id')) {
        dbExecute($db, 'ALTER TABLE pickup_requests ADD COLUMN destination_center_id INT NULL');
        dbExecute($db, 'ALTER TABLE pickup_requests ADD INDEX idx_pickup_destination_center (destination_center_id)');
    }
    if (!dbConstraintExists($db, 'fk_pickup_destination_center')) {
        dbExecute(
            $db,
            'ALTER TABLE pickup_requests
             ADD CONSTRAINT fk_pickup_destination_center
             FOREIGN KEY (destination_center_id) REFERENCES users(id)
             ON DELETE SET NULL'
        );
    }

    if (!dbColumnExists($db, 'task_updates', 'destination_center_id')) {
        dbExecute($db, 'ALTER TABLE task_updates ADD COLUMN destination_center_id INT NULL');
        dbExecute($db, 'ALTER TABLE task_updates ADD INDEX idx_task_updates_destination_center (destination_center_id)');
    }
    if (!dbConstraintExists($db, 'fk_task_update_destination_center')) {
        dbExecute(
            $db,
            'ALTER TABLE task_updates
             ADD CONSTRAINT fk_task_update_destination_center
             FOREIGN KEY (destination_center_id) REFERENCES users(id)
             ON DELETE SET NULL'
        );
    }
    dbExecute(
        $db,
        "ALTER TABLE task_updates
         MODIFY status ENUM('ASSIGNED','ON_THE_WAY','ARRIVED','COLLECTED','SENT_TO_CENTER') NOT NULL"
    );

    dbExecute(
        $db,
        "CREATE TABLE IF NOT EXISTS intake_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            center_id INT NOT NULL,
            collector_id INT NOT NULL,
            pickup_request_id INT NULL,
            waste_type VARCHAR(100) NOT NULL,
            weight_kg DECIMAL(10,2) NULL,
            received_date DATE NOT NULL,
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_intake_center_date (center_id, received_date),
            INDEX idx_intake_collector (collector_id),
            INDEX idx_intake_pickup_request (pickup_request_id)
        )"
    );

    $done = true;
}

function addNotification(mysqli $db, int $userId, string $title, string $body): void
{
    dbExecute(
        $db,
        'INSERT INTO notifications (user_id, title, body, is_read, created_at) VALUES (?, ?, ?, 0, NOW())',
        'iss',
        [$userId, $title, $body]
    );
}

function saveVerificationDocument(array $file, string $uploadDir): ?string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    if (($file['size'] ?? 0) <= 0 || (int) $file['size'] > 5 * 1024 * 1024) {
        return null;
    }

    $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
    $allowedMimeTypes = [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];
    $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions, true)) {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file((string) $file['tmp_name']);
    if (!in_array($mimeType, $allowedMimeTypes, true)) {
        return null;
    }

    if (!is_uploaded_file((string) $file['tmp_name'])) {
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
    $targetPath = rtrim($uploadDir, '/') . '/' . $filename;

    if (!move_uploaded_file((string) $file['tmp_name'], $targetPath)) {
        return null;
    }

    chmod($targetPath, 0644);
    return 'uploads/verification/' . $filename;
}

function savePickupProof(array $file, string $uploadDir): ?string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    if (($file['size'] ?? 0) <= 0 || (int) $file['size'] > 5 * 1024 * 1024) {
        return null;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return null;
    }

    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file((string) $file['tmp_name']);
    if (!in_array($mimeType, $allowedMimeTypes, true) || !is_uploaded_file((string) $file['tmp_name'])) {
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = rtrim($uploadDir, '/') . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return null;
    }

    return 'uploads/' . $filename;
}

function pdfEscapeText(string $text): string
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
}

function sendSimplePdf(string $filename, array $lines): void
{
    $pages = array_chunk($lines, 38);
    if (!$pages) {
        $pages = [[]];
    }

    $objects = [];
    $pageObjectNumbers = [];
    $contentObjectNumbers = [];
    $objectNumber = 3;

    foreach ($pages as $pageIndex => $pageLines) {
        $pageObjectNumbers[$pageIndex] = $objectNumber++;
        $contentObjectNumbers[$pageIndex] = $objectNumber++;
    }

    foreach ($pages as $pageIndex => $pageLines) {
        $content = "BT\n/F1 10 Tf\n50 790 Td\n14 TL\n";
        foreach ($pageLines as $line) {
            $content .= '(' . pdfEscapeText((string) $line) . ") Tj\nT*\n";
        }
        $content .= "ET\n";
        $contentNumber = $contentObjectNumbers[$pageIndex];
        $objects[$contentNumber] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";

        $pageNumber = $pageObjectNumbers[$pageIndex];
        $objects[$pageNumber] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 1 0 R >> >> /Contents {$contentNumber} 0 R >>";
    }

    $kids = '';
    foreach ($pageObjectNumbers as $pageNumber) {
        $kids .= $pageNumber . ' 0 R ';
    }

    $objects[1] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
    $objects[2] = '<< /Type /Pages /Kids [' . trim($kids) . '] /Count ' . count($pages) . ' >>';
    $catalogNumber = $objectNumber;
    $objects[$catalogNumber] = '<< /Type /Catalog /Pages 2 0 R >>';
    ksort($objects);

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $number => $body) {
        $offsets[$number] = strlen($pdf);
        $pdf .= $number . " 0 obj\n" . $body . "\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . ($catalogNumber + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= $catalogNumber; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
    }
    $pdf .= "trailer\n<< /Size " . ($catalogNumber + 1) . " /Root {$catalogNumber} 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
    exit;
}
