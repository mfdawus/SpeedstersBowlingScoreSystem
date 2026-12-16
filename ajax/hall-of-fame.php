<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

function hofProcessUpload($fieldName, $sessionId, $existingFilename = null) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return $existingFilename;
    }

    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Upload error on {$fieldName} (code {$file['error']})");
    }

    $maxBytes = 8 * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        throw new Exception("File for {$fieldName} must be under 8MB");
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMimes[$mime]) || getimagesize($file['tmp_name']) === false) {
        throw new Exception("Invalid image for {$fieldName}. Only JPG, PNG, GIF, and WEBP are allowed.");
    }

    $uploadDir = __DIR__ . '/../uploads/hall_of_fame/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $ext = $allowedMimes[$mime];
    $newFilename = 'session_' . (int)$sessionId . '_' . $fieldName . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $destPath = $uploadDir . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new Exception("Failed to save uploaded file for {$fieldName}");
    }

    // Remove previous file if replaced
    if (!empty($existingFilename)) {
        $oldPath = $uploadDir . basename($existingFilename);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    return $newFilename;
}

try {
    require_once __DIR__ . '/../database.php';
    require_once __DIR__ . '/../includes/auth.php';
    require_once __DIR__ . '/../includes/hall-of-fame.php';

    if (!isset($_SESSION['user_id'])) {
        throw new Exception('User not logged in');
    }

    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $sessionId = (int)($_POST['session_id'] ?? $_GET['session_id'] ?? 0);

    if (!$sessionId) {
        throw new Exception('Session ID is required');
    }

    $pdo = getDBConnection();
    ensureHallOfFameTable($pdo);

    if ($action === 'get') {
        $data = getSessionHallOfFame($sessionId);
        if (!$data) {
            throw new Exception('Failed to load Venoms Champion\'s Legacy data');
        }
        $response = ['success' => true, 'data' => $data];
    } elseif ($action === 'save') {
        if (($_SESSION['user_role'] ?? '') !== 'Admin') {
            throw new Exception('Admin access required');
        }

        $stmt = $pdo->prepare("SELECT * FROM session_hall_of_fame WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $championPhoto = hofProcessUpload('champion_photo', $sessionId, $existing['champion_photo'] ?? null);
        $runnerUpPhoto = hofProcessUpload('runner_up_photo', $sessionId, $existing['runner_up_photo'] ?? null);
        $secondRunnerUpPhoto = hofProcessUpload('second_runner_up_photo', $sessionId, $existing['second_runner_up_photo'] ?? null);
        $groupPhoto = hofProcessUpload('group_photo', $sessionId, $existing['group_photo'] ?? null);

        $championName = trim($_POST['champion_name'] ?? '');
        $runnerUpName = trim($_POST['runner_up_name'] ?? '');
        $secondRunnerUpName = trim($_POST['second_runner_up_name'] ?? '');
        $groupCaption = trim($_POST['group_caption'] ?? '');

        $upsert = $pdo->prepare("
            INSERT INTO session_hall_of_fame
                (session_id, champion_name, champion_photo, runner_up_name, runner_up_photo,
                 second_runner_up_name, second_runner_up_photo, group_caption, group_photo, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                champion_name = VALUES(champion_name),
                champion_photo = VALUES(champion_photo),
                runner_up_name = VALUES(runner_up_name),
                runner_up_photo = VALUES(runner_up_photo),
                second_runner_up_name = VALUES(second_runner_up_name),
                second_runner_up_photo = VALUES(second_runner_up_photo),
                group_caption = VALUES(group_caption),
                group_photo = VALUES(group_photo),
                updated_by = VALUES(updated_by)
        ");
        $upsert->execute([
            $sessionId,
            $championName !== '' ? $championName : null,
            $championPhoto,
            $runnerUpName !== '' ? $runnerUpName : null,
            $runnerUpPhoto,
            $secondRunnerUpName !== '' ? $secondRunnerUpName : null,
            $secondRunnerUpPhoto,
            $groupCaption !== '' ? $groupCaption : null,
            $groupPhoto,
            (int)$_SESSION['user_id']
        ]);

        $response = [
            'success' => true,
            'message' => 'Venoms Champion\'s Legacy saved successfully',
            'data' => getSessionHallOfFame($sessionId)
        ];
    } else {
        throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

ob_clean();
echo json_encode($response);
exit;
