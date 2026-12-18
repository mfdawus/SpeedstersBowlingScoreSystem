<?php
require_once __DIR__ . '/../database.php';

/**
 * Ensure the teams table exists and is seeded with existing teams from users.
 */
function ensureTeamsTable(PDO $pdo) {
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teams (
            team_id INT AUTO_INCREMENT PRIMARY KEY,
            team_name VARCHAR(100) NOT NULL UNIQUE,
            logo_path VARCHAR(255) DEFAULT NULL,
            created_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Seed any existing team names from users that aren't in teams yet
    $pdo->exec("
        INSERT IGNORE INTO teams (team_name)
        SELECT DISTINCT TRIM(team_name)
        FROM users
        WHERE team_name IS NOT NULL AND TRIM(team_name) <> ''
    ");

    $ensured = true;
}

/**
 * Return public URL for a stored team logo filename, or null if none.
 */
function getTeamLogoUrl($logoPath) {
    if (empty($logoPath)) {
        return null;
    }
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';
    return $basePath . '/uploads/team_logos/' . basename($logoPath);
}

/**
 * Fetch all teams with logo URLs and active member counts.
 */
function getAllTeamsWithLogos() {
    try {
        $pdo = getDBConnection();
        ensureTeamsTable($pdo);

        $stmt = $pdo->query("
            SELECT
                t.team_id,
                t.team_name,
                t.logo_path,
                t.created_at,
                COUNT(u.user_id) AS member_count
            FROM teams t
            LEFT JOIN users u
              ON u.team_name = t.team_name AND u.status = 'Active'
            GROUP BY t.team_id, t.team_name, t.logo_path, t.created_at
            ORDER BY (t.team_name = 'VipersVenoms') DESC, t.team_name ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['member_count'] = (int)$row['member_count'];
            $row['logo_url'] = getTeamLogoUrl($row['logo_path']);
        }
        return $rows;
    } catch (Exception $e) {
        error_log("getAllTeamsWithLogos error: " . $e->getMessage());
        return [];
    }
}

/**
 * Return associative map [team_name => logo_url] for teams that have logos.
 */
function getTeamLogoMap() {
    $map = [];
    foreach (getAllTeamsWithLogos() as $team) {
        if (!empty($team['logo_url'])) {
            $map[$team['team_name']] = $team['logo_url'];
        }
    }
    return $map;
}

/**
 * Validate and save an uploaded team logo image file.
 * Returns stored filename on success, or throws InvalidArgumentException/RuntimeException.
 */
function saveUploadedTeamLogo(array $file, $teamName) {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Logo upload failed (code ' . (int)$file['error'] . ').');
    }

    $maxBytes = 5 * 1024 * 1024; // 5MB
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new InvalidArgumentException('Team logo must be 5MB or smaller.');
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!isset($allowedMimes[$mime])) {
        throw new InvalidArgumentException('Logo must be a JPG, PNG, GIF, or WEBP image.');
    }

    $uploadDir = __DIR__ . '/../uploads/team_logos';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Unable to create team logos directory.');
    }

    $slug = preg_replace('/[^a-z0-9]+/i', '_', strtolower(trim($teamName)));
    $slug = trim($slug, '_') ?: 'team';
    $filename = 'team_' . $slug . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $allowedMimes[$mime];
    $destPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        // Fallback for CLI tests where file was not uploaded via HTTP POST
        if (!rename($file['tmp_name'], $destPath)) {
            throw new RuntimeException('Failed to save uploaded logo file.');
        }
    }

    return $filename;
}

/**
 * Create a new team (with optional logo).
 */
function createTeamWithLogo($teamName, $logoFile = null, $createdBy = null) {
    $teamName = trim((string)$teamName);
    if ($teamName === '') {
        throw new InvalidArgumentException('Team name is required.');
    }
    if (mb_strlen($teamName) > 100) {
        throw new InvalidArgumentException('Team name must be 100 characters or fewer.');
    }

    $pdo = getDBConnection();
    ensureTeamsTable($pdo);

    $checkStmt = $pdo->prepare("SELECT team_id FROM teams WHERE LOWER(team_name) = LOWER(?) LIMIT 1");
    $checkStmt->execute([$teamName]);
    if ($checkStmt->fetch()) {
        throw new InvalidArgumentException('A team with that name already exists.');
    }

    $logoFilename = null;
    if (is_array($logoFile) && ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $logoFilename = saveUploadedTeamLogo($logoFile, $teamName);
    }

    $stmt = $pdo->prepare("INSERT INTO teams (team_name, logo_path, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$teamName, $logoFilename, $createdBy]);

    return [
        'team_id' => (int)$pdo->lastInsertId(),
        'team_name' => $teamName,
        'logo_path' => $logoFilename,
        'logo_url' => getTeamLogoUrl($logoFilename),
        'member_count' => 0,
    ];
}

/**
 * Update an existing team's logo.
 */
function updateTeamLogo($teamId, array $logoFile) {
    $teamId = (int)$teamId;
    if ($teamId <= 0) {
        throw new InvalidArgumentException('Valid team ID is required.');
    }

    $pdo = getDBConnection();
    ensureTeamsTable($pdo);

    $stmt = $pdo->prepare("SELECT team_id, team_name, logo_path FROM teams WHERE team_id = ? LIMIT 1");
    $stmt->execute([$teamId]);
    $team = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$team) {
        throw new InvalidArgumentException('Team not found.');
    }

    $newLogo = saveUploadedTeamLogo($logoFile, $team['team_name']);
    if (!$newLogo) {
        throw new InvalidArgumentException('Please choose a logo image to upload.');
    }

    $upd = $pdo->prepare("UPDATE teams SET logo_path = ? WHERE team_id = ?");
    $upd->execute([$newLogo, $teamId]);

    // Remove old logo file if it existed
    if (!empty($team['logo_path'])) {
        $oldPath = __DIR__ . '/../uploads/team_logos/' . basename($team['logo_path']);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    return [
        'team_id' => $teamId,
        'team_name' => $team['team_name'],
        'logo_path' => $newLogo,
        'logo_url' => getTeamLogoUrl($newLogo),
    ];
}
