<?php
/**
 * Duo Match System - Helper Functions
 * Handles duo pairing logic, scoring, and calculations
 */

require_once __DIR__ . '/../database.php';

/**
 * Calculate a player's average score from their last N games
 * Gets the latest games from ALL modes (Solo, Doubles, Team) regardless of game_mode
 * @param int $userId User ID
 * @param int $gameCount Number of recent games to consider (default: 5)
 * @return float Average score
 */
function calculatePlayerAverage($userId, $gameCount = 5) {
    try {
        $pdo = getDBConnection();
        // Get latest N games from ALL modes (Solo, Doubles, Team)
        // Order by game_date DESC (most recent first), then by created_at as fallback
        $stmt = $pdo->prepare("
            SELECT ROUND(AVG(player_score), 2) as avg_score
            FROM (
                SELECT 
                    gs.player_score
                FROM game_scores gs
                WHERE gs.user_id = ? 
                AND gs.status = 'Completed'
                AND gs.player_score IS NOT NULL
                AND gs.player_score > 0
                ORDER BY 
                    COALESCE(gs.game_date, DATE(gs.created_at)) DESC,
                    gs.created_at DESC
                LIMIT ?
            ) as recent_games
        ");
        $stmt->execute([$userId, $gameCount]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // If no games found, return 0
        if (!$result || $result['avg_score'] === null) {
            return 0;
        }
        
        return (float)$result['avg_score'];
    } catch (PDOException $e) {
        error_log("Error calculating player average: " . $e->getMessage());
        return 0;
    }
}

/**
 * Auto-pair players based on pairing mode
 * @param int $sessionId Session ID
 * @return array Array of created duos or error
 */
function autoPairPlayers($sessionId) {
    try {
        $pdo = getDBConnection();
        
        // Get pairing mode from session (check if column exists first)
        $checkColumnStmt = $pdo->prepare("SHOW COLUMNS FROM game_sessions LIKE 'pairing_mode'");
        $checkColumnStmt->execute();
        $columnExists = $checkColumnStmt->fetch();
        
        $pairingMode = 'auto'; // Default
        if ($columnExists) {
            $modeStmt = $pdo->prepare("SELECT pairing_mode FROM game_sessions WHERE session_id = ?");
            $modeStmt->execute([$sessionId]);
            $session = $modeStmt->fetch(PDO::FETCH_ASSOC);
            $pairingMode = $session['pairing_mode'] ?? 'auto';
        }
        
        // Get all players in lobby who aren't paired yet
        $stmt = $pdo->prepare("
            SELECT 
                djl.user_id,
                djl.avg_score,
                u.first_name,
                u.last_name,
                u.profile_picture
            FROM duo_join_lobby djl
            JOIN users u ON djl.user_id = u.user_id
            WHERE djl.session_id = ? AND djl.is_paired = FALSE
            ORDER BY djl.avg_score DESC
        ");
        $stmt->execute([$sessionId]);
        $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $playerCount = count($players);
        
        if ($playerCount < 2) {
            return ['success' => false, 'message' => 'Not enough players to form duos (minimum 2)'];
        }
        
        $duos = [];
        
        // Handle different pairing modes
        if ($pairingMode === 'manual') {
            // For manual mode, match players to existing duos
            return matchPlayersToExistingDuos($sessionId, $players);
        } elseif ($pairingMode === 'semi_auto') {
            // Semi-auto: Pair Group A with Group B
            return pairSemiAuto($sessionId, $players);
        } else {
            // Auto: Sequential pairing by skill
            return pairAuto($sessionId, $players);
        }
        
    } catch (PDOException $e) {
        error_log("Error auto-pairing players: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Auto pairing: Sequential pairing by skill (highest with next highest)
 */
function pairAuto($sessionId, $players) {
    $pdo = getDBConnection();
    $duos = [];
    $pairsCount = (int) floor(count($players) / 2);
    
    for ($i = 0; $i < $pairsCount; $i++) {
        $idx1 = $i * 2;
        $idx2 = $idx1 + 1;
        
        $player1 = $players[$idx1];
        $player2 = $players[$idx2];
        
        $duoName = "Duo " . ($i + 1);
        $duoId = createDuo($pdo, $sessionId, $duoName, $player1, $player2);
        
        if ($duoId) {
            markPlayersAsPaired($pdo, $sessionId, $player1['user_id'], $player2['user_id'], $duoId);
            $duos[] = buildDuoArray($duoId, $duoName, $player1, $player2);
            sendPairingNotifications($sessionId, $player1, $player2, $duoId);
        }
    }
    
    $oddPlayer = (count($players) % 2 != 0) ? $players[count($players) - 1] : null;
    
    return [
        'success' => true,
        'duos' => $duos,
        'odd_player' => $oddPlayer,
        'message' => count($duos) . ' duo(s) created successfully!'
    ];
}

/**
 * Semi-auto pairing: Pair Group A with Group B
 */
function pairSemiAuto($sessionId, $players) {
    $pdo = getDBConnection();
    
    // Get group assignments from session_participants
    $groupStmt = $pdo->prepare("
        SELECT sp.user_id, sp.group_assignment
        FROM session_participants sp
        WHERE sp.session_id = ?
    ");
    $groupStmt->execute([$sessionId]);
    $groupData = $groupStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Separate players into groups
    $groupA = [];
    $groupB = [];
    
    foreach ($players as $player) {
        $groupId = $groupData[$player['user_id']] ?? null;
        if ($groupId === 'A') {
            $groupA[] = $player;
        } elseif ($groupId === 'B') {
            $groupB[] = $player;
        } else {
            // If not assigned, add to smaller group
            if (count($groupA) <= count($groupB)) {
                $groupA[] = $player;
            } else {
                $groupB[] = $player;
            }
        }
    }
    
    // Sort each group by average score
    usort($groupA, function($a, $b) {
        return $b['avg_score'] <=> $a['avg_score'];
    });
    usort($groupB, function($a, $b) {
        return $b['avg_score'] <=> $a['avg_score'];
    });
    
    // Pair A[i] with B[i]
    $duos = [];
    $pairsCount = min(count($groupA), count($groupB));
    
    for ($i = 0; $i < $pairsCount; $i++) {
        $player1 = $groupA[$i];
        $player2 = $groupB[$i];
        
        $duoName = "Duo " . ($i + 1);
        $duoId = createDuo($pdo, $sessionId, $duoName, $player1, $player2);
        
        if ($duoId) {
            markPlayersAsPaired($pdo, $sessionId, $player1['user_id'], $player2['user_id'], $duoId);
            $duos[] = buildDuoArray($duoId, $duoName, $player1, $player2);
            sendPairingNotifications($sessionId, $player1, $player2, $duoId);
        }
    }
    
    return [
        'success' => true,
        'duos' => $duos,
        'odd_player' => null,
        'message' => count($duos) . ' duo(s) created successfully!'
    ];
}

/**
 * Manual pairing: Match players to existing duos
 */
function matchPlayersToExistingDuos($sessionId, $players) {
    $pdo = getDBConnection();
    
    // Get existing duos for this session
    $duoStmt = $pdo->prepare("
        SELECT duo_id, duo_name, player1_id, player2_id
        FROM duo_teams
        WHERE session_id = ? AND status = 'Pending'
    ");
    $duoStmt->execute([$sessionId]);
    $existingDuos = $duoStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $matched = 0;
    foreach ($existingDuos as $duo) {
        $player1Id = $duo['player1_id'];
        $player2Id = $duo['player2_id'];
        
        // Check if both players are in lobby
        $p1InLobby = array_search($player1Id, array_column($players, 'user_id')) !== false;
        $p2InLobby = array_search($player2Id, array_column($players, 'user_id')) !== false;
        
        if ($p1InLobby && $p2InLobby) {
            // Mark both players as paired
            markPlayersAsPaired($pdo, $sessionId, $player1Id, $player2Id, $duo['duo_id']);
            $matched++;
        }
    }
    
    return [
        'success' => true,
        'duos' => [],
        'odd_player' => null,
        'message' => "Matched $matched existing duo(s)!"
    ];
}

// Helper functions
function createDuo($pdo, $sessionId, $duoName, $player1, $player2) {
    $insertStmt = $pdo->prepare("
        INSERT INTO duo_teams (
            session_id, duo_name, 
            player1_id, player2_id, 
            player1_avg, player2_avg, 
            status
        ) VALUES (?, ?, ?, ?, ?, ?, 'Pending')
    ");
    $insertStmt->execute([
        $sessionId,
        $duoName,
        $player1['user_id'],
        $player2['user_id'],
        $player1['avg_score'],
        $player2['avg_score']
    ]);
    return $pdo->lastInsertId();
}

function markPlayersAsPaired($pdo, $sessionId, $player1Id, $player2Id, $duoId) {
    $updateStmt = $pdo->prepare("
        UPDATE duo_join_lobby 
        SET is_paired = TRUE, duo_id = ? 
        WHERE session_id = ? AND user_id IN (?, ?)
    ");
    $updateStmt->execute([$duoId, $sessionId, $player1Id, $player2Id]);
}

function buildDuoArray($duoId, $duoName, $player1, $player2) {
    return [
        'duo_id' => $duoId,
        'duo_name' => $duoName,
        'player1' => $player1,
        'player2' => $player2,
        'combined_avg' => round(($player1['avg_score'] + $player2['avg_score']) / 2, 2)
    ];
}

function sendPairingNotifications($sessionId, $player1, $player2, $duoId) {
    createDuoNotification($sessionId, $player1['user_id'], $duoId, 'pairing_complete', 
        "You've been paired with {$player2['first_name']} {$player2['last_name']}!");
    createDuoNotification($sessionId, $player2['user_id'], $duoId, 'pairing_complete', 
        "You've been paired with {$player1['first_name']} {$player1['last_name']}!");
}

/**
 * Get all duos for a specific session
 * @param int $sessionId Session ID
 * @return array Array of duos with player details
 */
function getDuosBySession($sessionId) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT 
                dt.duo_id,
                dt.duo_name,
                dt.combined_total_score,
                dt.lane_number,
                dt.lane_vote_player1,
                dt.lane_vote_player2,
                dt.status,
                dt.player1_avg,
                dt.player2_avg,
                u1.user_id as player1_id,
                u1.first_name as player1_first_name,
                u1.last_name as player1_last_name,
                u1.profile_picture as player1_picture,
                u2.user_id as player2_id,
                u2.first_name as player2_first_name,
                u2.last_name as player2_last_name,
                u2.profile_picture as player2_picture
            FROM duo_teams dt
            JOIN users u1 ON dt.player1_id = u1.user_id
            JOIN users u2 ON dt.player2_id = u2.user_id
            WHERE dt.session_id = ?
            ORDER BY dt.combined_total_score DESC, dt.duo_name
        ");
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting duos: " . $e->getMessage());
        return [];
    }
}

/**
 * Get individual and combined scores for a duo
 * @param int $duoId Duo ID
 * @param int|null $gameNumber Specific game number (null for all games)
 * @return array Score data
 */
function getDuoScores($duoId, $gameNumber = null) {
    try {
        $pdo = getDBConnection();
        
        $query = "
            SELECT 
                gs.score_id,
                gs.user_id,
                u.first_name,
                u.last_name,
                u.profile_picture,
                gs.game_number,
                gs.player_score,
                COALESCE(gs.scratch_score, gs.player_score) as scratch_score,
                COALESCE(gs.hdcp_applied, 0) as hdcp_applied,
                gs.strikes,
                gs.spares,
                gs.open_frames,
                gs.lane_number,
                gs.created_at
            FROM game_scores gs
            JOIN users u ON gs.user_id = u.user_id
            WHERE gs.duo_id = ?
        ";
        
        $params = [$duoId];
        
        if ($gameNumber !== null) {
            $query .= " AND gs.game_number = ?";
            $params[] = $gameNumber;
        }
        
        $query .= " ORDER BY gs.game_number, gs.user_id";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $scores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group by game number and calculate combined scores
        $gameScores = [];
        foreach ($scores as $score) {
            $game = $score['game_number'];
            if (!isset($gameScores[$game])) {
                $gameScores[$game] = [
                    'game_number' => $game,
                    'players' => [],
                    'combined_score' => 0,
                    'scratch_score' => 0,
                    'hdcp_applied' => 0,
                    'total_strikes' => 0,
                    'total_spares' => 0
                ];
            }
            
            $gameScores[$game]['players'][] = $score;
            $gameScores[$game]['scratch_score'] += $score['scratch_score'];
            $gameScores[$game]['hdcp_applied'] += $score['hdcp_applied'];
            $gameScores[$game]['combined_score'] += $score['scratch_score'] + $score['hdcp_applied'];
            $gameScores[$game]['total_strikes'] += $score['strikes'];
            $gameScores[$game]['total_spares'] += $score['spares'];
        }
        
        return array_values($gameScores);
        
    } catch (PDOException $e) {
        error_log("Error getting duo scores: " . $e->getMessage());
        return [];
    }
}

/**
 * Update duo's combined total score
 * @param int $duoId Duo ID
 * @return bool Success status
 */
function updateDuoCombinedScore($duoId) {
    try {
        $pdo = getDBConnection();
        
        // Calculate total combined score from all games
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(COALESCE(scratch_score, player_score) + COALESCE(hdcp_applied, 0)), 0) as total
            FROM game_scores
            WHERE duo_id = ? AND status = 'Completed'
        ");
        $stmt->execute([$duoId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalScore = $result['total'];
        
        // Update duo team
        $updateStmt = $pdo->prepare("
            UPDATE duo_teams 
            SET combined_total_score = ? 
            WHERE duo_id = ?
        ");
        return $updateStmt->execute([$totalScore, $duoId]);
        
    } catch (PDOException $e) {
        error_log("Error updating duo combined score: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if a player is already in a duo for a session
 * @param int $userId User ID
 * @param int $sessionId Session ID
 * @return array|false Duo info if found, false otherwise
 */
function isPlayerInDuo($userId, $sessionId) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT duo_id, duo_name, status
            FROM duo_teams
            WHERE session_id = ? 
            AND (player1_id = ? OR player2_id = ?)
        ");
        $stmt->execute([$sessionId, $userId, $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error checking player duo: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if a player has joined the lobby
 * @param int $userId User ID
 * @param int $sessionId Session ID
 * @return bool
 */
function hasPlayerJoinedLobby($userId, $sessionId) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM duo_join_lobby
            WHERE session_id = ? AND user_id = ?
        ");
        $stmt->execute([$sessionId, $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    } catch (PDOException $e) {
        error_log("Error checking lobby status: " . $e->getMessage());
        return false;
    }
}

/**
 * Get lobby status (who joined, how many, etc.)
 * @param int $sessionId Session ID
 * @return array Lobby information
 */
function getLobbyStatus($sessionId) {
    try {
        $pdo = getDBConnection();
        
        // Get all players in lobby
        $stmt = $pdo->prepare("
            SELECT 
                djl.user_id,
                djl.avg_score,
                djl.joined_at,
                djl.is_paired,
                u.first_name,
                u.last_name,
                u.profile_picture,
                u.team_name
            FROM duo_join_lobby djl
            JOIN users u ON djl.user_id = u.user_id
            WHERE djl.session_id = ?
            ORDER BY djl.joined_at
        ");
        $stmt->execute([$sessionId]);
        $players = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get session details
        $sessionStmt = $pdo->prepare("
            SELECT session_name, session_date, status
            FROM game_sessions
            WHERE session_id = ?
        ");
        $sessionStmt->execute([$sessionId]);
        $session = $sessionStmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'success' => true,
            'session' => $session,
            'players' => $players,
            'total_joined' => count($players),
            'all_paired' => count(array_filter($players, fn($p) => $p['is_paired'])) === count($players)
        ];
        
    } catch (PDOException $e) {
        error_log("Error getting lobby status: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error'];
    }
}

/**
 * Create a notification for duo events
 * @param int $sessionId Session ID
 * @param int $userId User ID
 * @param int|null $duoId Duo ID
 * @param string $type Notification type
 * @param string $message Message text
 * @return bool Success status
 */
function createDuoNotification($sessionId, $userId, $duoId, $type, $message) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            INSERT INTO duo_notifications (session_id, user_id, duo_id, notification_type, message)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$sessionId, $userId, $duoId, $type, $message]);
    } catch (PDOException $e) {
        error_log("Error creating notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Get unread notifications for a user
 * @param int $userId User ID
 * @return array Array of notifications
 */
function getUnreadNotifications($userId) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT 
                notification_id,
                session_id,
                duo_id,
                notification_type,
                message,
                created_at
            FROM duo_notifications
            WHERE user_id = ? AND is_read = FALSE
            ORDER BY created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting notifications: " . $e->getMessage());
        return [];
    }
}

/**
 * Mark notification as read
 * @param int $notificationId Notification ID
 * @return bool Success status
 */
function markNotificationRead($notificationId) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("UPDATE duo_notifications SET is_read = TRUE WHERE notification_id = ?");
        return $stmt->execute([$notificationId]);
    } catch (PDOException $e) {
        error_log("Error marking notification read: " . $e->getMessage());
        return false;
    }
}

/**
 * Assign a lane to a duo (either by consensus vote or admin override)
 * @param int $duoId Duo ID
 * @param int $laneNumber Lane number
 * @return bool Success status
 */
function assignLaneToDuo($duoId, $laneNumber) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            UPDATE duo_teams 
            SET lane_number = ? 
            WHERE duo_id = ?
        ");
        return $stmt->execute([$laneNumber, $duoId]);
    } catch (PDOException $e) {
        error_log("Error assigning lane: " . $e->getMessage());
        return false;
    }
}

/**
 * Update duo name
 * @param int $duoId Duo ID
 * @param string $duoName New duo name
 * @return bool Success status
 */
function updateDuoName($duoId, $duoName) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            UPDATE duo_teams 
            SET duo_name = ? 
            WHERE duo_id = ?
        ");
        return $stmt->execute([trim($duoName), $duoId]);
    } catch (PDOException $e) {
        error_log("Error updating duo name: " . $e->getMessage());
        return false;
    }
}

/**
 * Record a lane choice for a duo.
 * Only ONE player per duo may successfully vote.
 * The first valid vote immediately assigns lane_number.
 *
 * @param int $duoId Duo ID
 * @param int $userId User ID (to determine player1 or player2)
 * @param int $laneNumber Lane number preference
 * @return array
 */
function recordLaneVote($duoId, $userId, $laneNumber = null) {
    try {
        require_once __DIR__ . '/session-management.php';
        $pdo = getDBConnection();
        $pdo->beginTransaction();

        // Lock duo row
        $stmt = $pdo->prepare("
            SELECT session_id, player1_id, player2_id, lane_number, lane_vote_player1, lane_vote_player2
            FROM duo_teams
            WHERE duo_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$duoId]);
        $duo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$duo) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Duo not found'];
        }

        if ($userId != $duo['player1_id'] && $userId != $duo['player2_id']) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'You are not in this duo'];
        }

        if (!empty($duo['lane_number'])) {
            $pdo->rollBack();
            return [
                'success' => false,
                'message' => 'Lane already assigned for this duo.',
                'consensus' => true,
                'assigned_lane' => (int)$duo['lane_number']
            ];
        }

        if (!empty($duo['lane_vote_player1']) || !empty($duo['lane_vote_player2'])) {
            $pdo->rollBack();
            return [
                'success' => false,
                'message' => 'Lane vote has already been cast for this duo.',
                'consensus' => false,
                'assigned_lane' => null
            ];
        }

        $sessionId = (int)$duo['session_id'];
        $config = getLaneConfig($sessionId);
        if (!empty($config['assignment_locked'])) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Lane assignments are locked by admin'];
        }
        if (isset($config['lane_selection_open']) && (int)$config['lane_selection_open'] === 0) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Lane selection is currently closed'];
        }

        $availableLanes = getAvailableLanes($sessionId);
        if (empty($availableLanes)) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'No lanes configured for this session'];
        }

        // Lock occupancy counts and find lanes with room for both duo players
        $countStmt = $pdo->prepare("
            SELECT lane_number, COUNT(*) AS player_count
            FROM session_participants
            WHERE session_id = ? AND lane_number IS NOT NULL
            GROUP BY lane_number
            FOR UPDATE
        ");
        $countStmt->execute([$sessionId]);
        $laneCounts = $countStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $eligibleLanes = [];
        foreach ($availableLanes as $lane) {
            $currentCount = isset($laneCounts[$lane]) ? (int)$laneCounts[$lane] : 0;
            if (($currentCount + 2) <= (int)$config['players_per_lane']) {
                $eligibleLanes[] = (int)$lane;
            }
        }

        if (empty($eligibleLanes)) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'All lanes are currently full'];
        }

        if ($laneNumber !== null && (int)$laneNumber > 0) {
            $chosenLane = (int)$laneNumber;
            if (!in_array($chosenLane, $availableLanes, true)) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Selected lane is not available for this session'];
            }
            if (!in_array($chosenLane, $eligibleLanes, true)) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Selected lane is full'];
            }
        } else {
            $chosenLane = $eligibleLanes[array_rand($eligibleLanes)];
        }

        $isPlayer1 = ($userId == $duo['player1_id']);
        $voteColumn = $isPlayer1 ? 'lane_vote_player1' : 'lane_vote_player2';

        $updateStmt = $pdo->prepare("
            UPDATE duo_teams
            SET {$voteColumn} = ?, lane_number = ?
            WHERE duo_id = ?
        ");
        $updateStmt->execute([$chosenLane, $chosenLane, $duoId]);

        // Sync session_participants for both players
        foreach ([(int)$duo['player1_id'], (int)$duo['player2_id']] as $pid) {
            $checkP = $pdo->prepare("SELECT participant_id FROM session_participants WHERE session_id = ? AND user_id = ? FOR UPDATE");
            $checkP->execute([$sessionId, $pid]);
            if ($checkP->fetch(PDO::FETCH_ASSOC)) {
                $updP = $pdo->prepare("UPDATE session_participants SET lane_number = ? WHERE session_id = ? AND user_id = ?");
                $updP->execute([$chosenLane, $sessionId, $pid]);
            } else {
                $insP = $pdo->prepare("INSERT INTO session_participants (session_id, user_id, lane_number, joined_at) VALUES (?, ?, ?, NOW())");
                $insP->execute([$sessionId, $pid, $chosenLane]);
            }
        }

        $pdo->commit();

        return [
            'success' => true,
            'consensus' => true,
            'assigned_lane' => $chosenLane,
            'lane_number' => $chosenLane,
            'player1_vote' => $isPlayer1 ? $chosenLane : null,
            'player2_vote' => $isPlayer1 ? null : $chosenLane
        ];
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Error recording lane vote: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error'];
    }
}
?>
