<?php
require_once __DIR__ . '/../database.php';

function ensureHallOfFameTable(PDO $pdo) {
    static $ensured = false;
    if ($ensured) return;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS session_hall_of_fame (
            hof_id INT AUTO_INCREMENT PRIMARY KEY,
            session_id INT NOT NULL UNIQUE,
            champion_name VARCHAR(120) DEFAULT NULL,
            champion_photo VARCHAR(255) DEFAULT NULL,
            runner_up_name VARCHAR(120) DEFAULT NULL,
            runner_up_photo VARCHAR(255) DEFAULT NULL,
            second_runner_up_name VARCHAR(120) DEFAULT NULL,
            second_runner_up_photo VARCHAR(255) DEFAULT NULL,
            group_caption VARCHAR(255) DEFAULT NULL,
            group_photo VARCHAR(255) DEFAULT NULL,
            updated_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_hof_session FOREIGN KEY (session_id) REFERENCES game_sessions(session_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $ensured = true;
}

function getSessionTopThree($sessionId) {
    try {
        $pdo = getDBConnection();
        $sessStmt = $pdo->prepare("SELECT game_mode FROM game_sessions WHERE session_id = ?");
        $sessStmt->execute([$sessionId]);
        $mode = $sessStmt->fetchColumn();

        if ($mode === 'Team') {
            $stmt = $pdo->prepare("
                SELECT COALESCE(NULLIF(gs.team_name, ''), 'Team') AS display_name,
                       SUM(COALESCE(gs.scratch_score, gs.player_score) + COALESCE(gs.hdcp_applied, 0)) AS total_score
                FROM game_scores gs
                WHERE gs.session_id = ? AND gs.status = 'Completed'
                GROUP BY gs.team_name
                ORDER BY total_score DESC
                LIMIT 3
            ");
            $stmt->execute([$sessionId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT TRIM(CONCAT(u.first_name, ' ', u.last_name)) AS display_name,
                       SUM(COALESCE(gs.scratch_score, gs.player_score) + COALESCE(gs.hdcp_applied, 0)) AS total_score
                FROM game_scores gs
                JOIN users u ON u.user_id = gs.user_id
                WHERE gs.session_id = ? AND gs.status = 'Completed'
                GROUP BY gs.user_id, u.first_name, u.last_name
                ORDER BY total_score DESC
                LIMIT 3
            ");
            $stmt->execute([$sessionId]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

function getSessionHallOfFame($sessionId) {
    try {
        $pdo = getDBConnection();
        ensureHallOfFameTable($pdo);

        $stmt = $pdo->prepare("SELECT * FROM session_hall_of_fame WHERE session_id = ?");
        $stmt->execute([$sessionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $topThree = getSessionTopThree($sessionId);
        return [
            'session_id' => (int)$sessionId,
            'champion_name' => $row['champion_name'] ?? ($topThree[0]['display_name'] ?? ''),
            'champion_photo' => $row['champion_photo'] ?? null,
            'runner_up_name' => $row['runner_up_name'] ?? ($topThree[1]['display_name'] ?? ''),
            'runner_up_photo' => $row['runner_up_photo'] ?? null,
            'second_runner_up_name' => $row['second_runner_up_name'] ?? ($topThree[2]['display_name'] ?? ''),
            'second_runner_up_photo' => $row['second_runner_up_photo'] ?? null,
            'group_caption' => $row['group_caption'] ?? '',
            'group_photo' => $row['group_photo'] ?? null,
        ];
    } catch (Exception $e) {
        return null;
    }
}

function getAllHallOfFameSessions($limit = 20) {
    try {
        $pdo = getDBConnection();
        ensureHallOfFameTable($pdo);

        $stmt = $pdo->prepare("
            SELECT h.*, gs.session_name, gs.session_date, gs.session_time, gs.game_mode
            FROM session_hall_of_fame h
            JOIN game_sessions gs ON gs.session_id = h.session_id
            WHERE h.champion_photo IS NOT NULL
               OR h.runner_up_photo IS NOT NULL
               OR h.second_runner_up_photo IS NOT NULL
               OR h.group_photo IS NOT NULL
            ORDER BY gs.session_date DESC, gs.session_id DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}
