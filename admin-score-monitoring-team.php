<?php
require_once 'includes/auth.php';
require_once 'includes/session-management.php';
requireAdmin(); // Ensure only admins can access this page

// Get current user info
$currentUser = getCurrentUser();
$requestedSessionId = isset($_GET['session']) && is_numeric($_GET['session']) ? (int)$_GET['session'] : null;

// Resolve target Team session for banner and KPI stats (matching Solo UI)
$currentSession = null;
$activeSessionId = null;
$sessionStats = [
  'registered' => 0,
  'players_scored' => 0,
  'avg_score' => 0,
  'games_completed' => 0,
  'teams_count' => 0,
];
try {
  $pdo = getDBConnection();
  if ($requestedSessionId) {
    $stmt = $pdo->prepare("SELECT * FROM game_sessions WHERE session_id = ? AND game_mode = 'Team' LIMIT 1");
    $stmt->execute([$requestedSessionId]);
    $currentSession = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
  }
  if (!$currentSession) {
    $stmt = $pdo->prepare("
      SELECT * FROM game_sessions
      WHERE game_mode = 'Team' AND status IN ('Active', 'Completed')
      ORDER BY (status = 'Active') DESC, session_date DESC, created_at DESC
      LIMIT 1
    ");
    $stmt->execute();
    $currentSession = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
  }
  if ($currentSession) {
    $activeSessionId = (int)$currentSession['session_id'];
    $sessionStats['registered'] = getSessionParticipantCount($activeSessionId);

    $tStmt = $pdo->prepare("
      SELECT COUNT(DISTINCT COALESCE(NULLIF(TRIM(u.team_name), ''), 'No Team'))
      FROM session_participants sp
      JOIN users u ON u.user_id = sp.user_id
      WHERE sp.session_id = ?
    ");
    $tStmt->execute([$activeSessionId]);
    $sessionStats['teams_count'] = (int)$tStmt->fetchColumn();

    $sStmt = $pdo->prepare("
      SELECT COUNT(*) AS games_completed,
             COUNT(DISTINCT user_id) AS players_scored,
             COALESCE(ROUND(AVG(player_score), 1), 0) AS avg_score
      FROM game_scores
      WHERE session_id = ? AND status = 'Completed' AND game_mode = 'Team'
    ");
    $sStmt->execute([$activeSessionId]);
    $sRow = $sStmt->fetch(PDO::FETCH_ASSOC);
    if ($sRow) {
      $sessionStats['games_completed'] = (int)$sRow['games_completed'];
      $sessionStats['players_scored'] = (int)$sRow['players_scored'];
      $sessionStats['avg_score'] = (float)$sRow['avg_score'];
    }
  }
} catch (Exception $e) {
  error_log('admin-score-monitoring-team stats error: ' . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - Team Score Monitoring - VIPERS VENOMS Bowling System</title>
  <link rel="shortcut icon" type="image/x-icon" href="./assets/images/logos/favicon.ico" />
  <link rel="stylesheet" href="./assets/css/styles.min.css" />
  <link rel="stylesheet" href="./assets/css/vipersvenoms-theme.css" />
  <style>
    .bg-gradient-primary {
      background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
    }
    .admin-card {
      transition: all 0.3s ease;
      border-left: 4px solid #0d6efd;
    }
    .admin-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .rank-badge {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      color: white;
    }
    .rank-1 { background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); }
    .rank-2 { background: linear-gradient(135deg, #C0C0C0 0%, #A9A9A9 100%); }
    .rank-3 { background: linear-gradient(135deg, #CD7F32 0%, #B8860B 100%); }
    .rank-other { background: linear-gradient(135deg, #6c757d 0%, #495057 100%); }
    .player-avatar {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      object-fit: cover;
    }
    .team-avatars {
      display: flex;
      margin-right: 10px;
    }
    .team-avatars img {
      margin-left: -5px;
      border: 2px solid white;
    }
    .team-avatars img:first-child {
      margin-left: 0;
    }
    .admin-actions {
      display: flex;
      gap: 5px;
    }
    .loading-spinner {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid #f3f3f3;
      border-top: 3px solid #3498db;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }
    .team-logo-sm {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.1);
      padding: 4px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      overflow: hidden;
    }
    .team-logo-sm img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
    }
    .team-chip {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 4px 10px 4px 6px;
      border-radius: 8px;
      background: #f8fafc;
      border: 1px solid rgba(15, 23, 42, 0.08);
      color: #1e293b;
      font-size: 0.82rem;
      font-weight: 500;
      white-space: nowrap;
    }
    .team-chip img {
      width: 22px;
      height: 22px;
      border-radius: 5px;
      object-fit: contain;
      background: #ffffff;
      padding: 1px;
      flex-shrink: 0;
    }
    .tabular-nums {
      font-variant-numeric: tabular-nums;
    }
    .score-input {
      min-width: 80px;
    }
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
  </style>
</head>

<body>
  <!--  Body Wrapper -->
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed" style="margin-top: 0; padding-top: 0;">
   <?php include 'includes/app-topstrip.php'; ?>

    <?php include 'includes/sidebar.php'; ?>
    
    <!--  Main wrapper -->
    <div class="body-wrapper">
      <?php include 'includes/header.php'; ?>
      
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          <!-- Page Header -->
          <div class="row">
            <div class="col-12">
              <div class="page-title-box d-flex align-items-center justify-content-between">
                <div class="page-title-right">
                  <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="./index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="./admin-dashboard.php">Admin Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="javascript:void(0)">Score Monitoring</a></li>
                    <li class="breadcrumb-item active">Team</li>
                  </ol>
                </div>
              </div>
            </div>
          </div>

          <!-- Active Team Session Banner (Matching Solo UI) -->
          <?php if ($currentSession): ?>
            <?php
              $hdcpStatusVal = $currentSession['hdcp_status'] ?? 'Disabled';
              $hdcpPillClass = $hdcpStatusVal === 'Locked' ? 'bg-success' : (($hdcpStatusVal === 'Draft' || $hdcpStatusVal === 'Approved') ? 'bg-warning text-dark' : 'bg-secondary');
            ?>
            <div class="row mb-4">
              <div class="col-12">
                <div class="alert <?php echo $currentSession['status'] === 'Active' ? 'alert-success' : 'alert-info'; ?> d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0">
                  <div class="d-flex align-items-center gap-2">
                    <i class="ti <?php echo $currentSession['status'] === 'Active' ? 'ti-play-circle' : 'ti-calendar-event'; ?> fs-4"></i>
                    <div>
                      <strong><?php echo $currentSession['status'] === 'Active' ? 'Active Team Event:' : 'Selected Team Event:'; ?></strong>
                      <?php echo htmlspecialchars($currentSession['session_name']); ?>
                      <span class="badge <?php echo $hdcpPillClass; ?> ms-2" id="teamHdcpBadge">HDCP: <?php echo htmlspecialchars($hdcpStatusVal); ?></span>
                      <div class="small mt-1 d-flex flex-wrap gap-3 tabular-nums">
                        <span><i class="ti ti-calendar me-1"></i><?php echo date('l, M j, Y', strtotime($currentSession['session_date'])); ?></span>
                        <span><i class="ti ti-clock me-1"></i><?php echo date('g:i A', strtotime($currentSession['session_time'])); ?></span>
                        <span><i class="ti ti-users me-1"></i><?php echo $sessionStats['registered']; ?> players across <?php echo $sessionStats['teams_count']; ?> teams</span>
                        <span><i class="ti ti-target me-1"></i><?php echo $sessionStats['games_completed']; ?> scores entered</span>
                      </div>
                    </div>
                  </div>
                  <div class="d-flex gap-2">
                    <a href="admin-session-management.php?session=<?php echo (int)$currentSession['session_id']; ?>" id="teamManageHdcpLink" class="btn btn-outline-primary btn-sm">
                      <i class="ti ti-settings me-1"></i>HDCP &amp; Lanes
                    </a>
                    <button class="btn btn-primary btn-sm" onclick="refreshTable()" title="Refresh Scores">
                      <i class="ti ti-refresh"></i>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          <?php else: ?>
            <div class="row mb-4">
              <div class="col-12">
                <div class="alert alert-info d-flex align-items-center justify-content-between mb-0">
                  <div>
                    <i class="ti ti-info-circle me-2"></i>
                    <strong>No Active Team Session</strong> — Create a Team session in Session Management to begin.
                  </div>
                  <a href="admin-session-management.php" class="btn btn-primary btn-sm">Create Session</a>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <!-- Admin Statistics Overview (Matching Solo UI) -->
          <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
              <div class="card admin-card mb-0">
                <div class="card-body">
                  <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                      <h6 class="card-title text-muted mb-1">Registered Players</h6>
                      <h3 class="mb-0 text-primary tabular-nums" id="statRegisteredPlayers"><?php echo $sessionStats['registered']; ?></h3>
                      <small class="text-muted"><?php echo $sessionStats['teams_count']; ?> competing teams</small>
                    </div>
                    <div class="ms-3">
                      <i class="ti ti-users fs-1 text-muted"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3 mb-lg-0">
              <div class="card admin-card mb-0">
                <div class="card-body">
                  <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                      <h6 class="card-title text-muted mb-1">Players Scored</h6>
                      <h3 class="mb-0 text-success tabular-nums" id="statPlayersScored"><?php echo $sessionStats['players_scored']; ?></h3>
                      <small class="text-muted">In selected session</small>
                    </div>
                    <div class="ms-3">
                      <i class="ti ti-trophy fs-1 text-success"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3 mb-md-0">
              <div class="card admin-card mb-0">
                <div class="card-body">
                  <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                      <h6 class="card-title text-muted mb-1">Avg Scratch Score</h6>
                      <h3 class="mb-0 text-warning tabular-nums" id="statAvgScore"><?php echo number_format($sessionStats['avg_score'], 1); ?></h3>
                      <small class="text-muted">Across completed games</small>
                    </div>
                    <div class="ms-3">
                      <i class="ti ti-target fs-1 text-warning"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-lg-3 col-md-6">
              <div class="card admin-card mb-0">
                <div class="card-body">
                  <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                      <h6 class="card-title text-muted mb-1">Games Completed</h6>
                      <h3 class="mb-0 text-info tabular-nums" id="statGamesCompleted"><?php echo $sessionStats['games_completed']; ?></h3>
                      <small class="text-muted">Total game entries</small>
                    </div>
                    <div class="ms-3">
                      <i class="ti ti-bowling fs-1 text-info"></i>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Page Content -->
          <div class="row">
            <div class="col-12">
              <div class="card admin-card">
                <div class="card-body">
                  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                    <div>
                      <h5 class="card-title fw-semibold mb-1">Team Score Monitoring</h5>
                      <span class="fw-normal text-muted">Team standings, player breakdown, and game score entry</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                      <button class="btn btn-success btn-sm" onclick="exportTeamData()">
                        <i class="ti ti-file-excel me-1"></i>
                        Export to CSV
                      </button>
                      <select class="form-select form-select-sm" id="dateFilter" style="width: auto;">
                        <?php 
                        // Get Team sessions individually so multiple sessions on the same date appear separately (matching Solo UI)
                        try {
                          $pdo = getDBConnection();
                          $stmt = $pdo->prepare("
                            SELECT 
                              gs.session_id,
                              gs.session_name,
                              DATE(gs.session_date) as match_date,
                              COUNT(gc.score_id) as score_count
                            FROM game_sessions gs
                            LEFT JOIN game_scores gc ON gs.session_id = gc.session_id AND gc.status = 'Completed'
                            WHERE (gs.status = 'Active' OR gs.status = 'Completed') AND gs.game_mode = 'Team'
                            GROUP BY gs.session_id, gs.session_name, gs.session_date
                            ORDER BY (gs.status = 'Active') DESC, gs.session_date DESC, gs.created_at DESC
                            LIMIT 25
                          ");
                          $stmt->execute();
                          $sessionList = $stmt->fetchAll(PDO::FETCH_ASSOC);

                          $selectedSessionId = $activeSessionId;
                          if (!empty($sessionList)) {
                            foreach ($sessionList as $sessItem) {
                              $sid = (int)$sessItem['session_id'];
                              $formattedDate = date('M j, Y', strtotime($sessItem['match_date']));
                              $scoreInfo = $sessItem['score_count'] > 0 ? " ({$sessItem['score_count']} scores)" : " (no scores)";
                              $label = $formattedDate . ' — ' . htmlspecialchars($sessItem['session_name']) . $scoreInfo;
                              $isSelected = ($selectedSessionId === $sid) ? ' selected' : '';
                              echo '<option value="' . htmlspecialchars($sessItem['match_date']) . '" data-session-id="' . $sid . '"' . $isSelected . '>' . $label . '</option>';
                            }
                          } else {
                            echo '<option value="today" selected>Today</option>';
                          }
                          echo '<option value="all">All Time</option>';
                        } catch (Exception $e) {
                          echo '<option value="today" selected>Today</option>';
                          echo '<option value="all">All Time</option>';
                        }
                        ?>
                      </select>
                      <button class="btn btn-primary btn-sm" onclick="refreshTable()">
                        <i class="ti ti-refresh"></i>
                      </button>
                    </div>
                  </div>
                  
                  <!-- Game Selection Tabs -->
                  <ul class="nav nav-tabs mb-3" id="gameTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                      <button class="nav-link active" id="overall-tab" data-bs-toggle="tab" data-bs-target="#overall" type="button" role="tab">
                        Overall Rankings
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="players-tab" data-bs-toggle="tab" data-bs-target="#players" type="button" role="tab">
                        Player Standings
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="game1-tab" data-bs-toggle="tab" data-bs-target="#game1" type="button" role="tab">
                        Game 1
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="game2-tab" data-bs-toggle="tab" data-bs-target="#game2" type="button" role="tab">
                        Game 2
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="game3-tab" data-bs-toggle="tab" data-bs-target="#game3" type="button" role="tab">
                        Game 3
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="game4-tab" data-bs-toggle="tab" data-bs-target="#game4" type="button" role="tab">
                        Game 4
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="game5-tab" data-bs-toggle="tab" data-bs-target="#game5" type="button" role="tab">
                        Game 5
                      </button>
                    </li>
                  </ul>

                  <div class="tab-content" id="gameTabContent">
                    <!-- Overall Tab -->
                    <div class="tab-pane fade show active" id="overall" role="tabpanel">
                      <div class="table-responsive">
                        <table class="table table-hover align-middle">
                          <thead>
                            <tr>
                              <th scope="col">Rank</th>
                              <th scope="col">Team</th>
                              <th scope="col">Players</th>
                              <th scope="col">Total Score</th>
                              <th scope="col">HDCP</th>
                              <th scope="col">Avg/Game</th>
                              <th scope="col">Games Played</th>
                              <th scope="col">Best Game</th>
                              <th scope="col">Combined Strikes</th>
                              <th scope="col">Combined Spares</th>
                              <th scope="col">Status</th>
                              <th scope="col">Last Updated</th>
                            </tr>
                          </thead>
                          <tbody id="overallTableBody">
                            <tr>
                              <td colspan="12" class="text-center py-4">
                                <div class="loading-spinner"></div>
                                <span class="ms-2">Loading team data...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <!-- Player Standings Tab (Matching Solo Overall Tab) -->
                    <div class="tab-pane fade" id="players" role="tabpanel">
                      <div class="table-responsive">
                        <table class="table table-hover align-middle">
                          <thead>
                            <tr>
                              <th scope="col">Player</th>
                              <th scope="col">Team</th>
                              <th scope="col">Lane</th>
                              <th scope="col">Total Score</th>
                              <th scope="col">HDCP</th>
                              <th scope="col">Avg/Game</th>
                              <th scope="col">Games Played</th>
                              <th scope="col">Best Game</th>
                              <th scope="col">Strikes</th>
                              <th scope="col">Spares</th>
                              <th scope="col">Last Updated</th>
                            </tr>
                          </thead>
                          <tbody id="playerStandingsTableBody">
                            <tr>
                              <td colspan="11" class="text-center py-4">
                                <div class="loading-spinner"></div>
                                <span class="ms-2">Loading player standings...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <!-- Game 1 Tab -->
                    <div class="tab-pane fade" id="game1" role="tabpanel">
                      <div class="card">
                        <div class="card-header">
                          <div class="d-flex align-items-center justify-content-between">
                            <h5 class="card-title mb-0">Game 1 Score Entry</h5>
                            <button class="btn btn-success btn-sm" onclick="saveAllScores(1)">
                              <i class="ti ti-device-floppy me-1"></i>Save All Scores
                                  </button>
                                </div>
                        </div>
                        <div class="card-body">
                          <div class="table-responsive">
                            <table class="table table-bordered" id="game1Table">
                              <thead class="table-dark">
                                <tr>
                                  <th scope="col" style="width: 22%;">Player</th>
                                  <th scope="col" style="width: 8%;">Team Name</th>
                                  <th scope="col" style="width: 7%;">Lane</th>
                                  <th scope="col" style="width: 10%;">Score</th>
                                  <th scope="col" style="width: 10%;">Strikes</th>
                                  <th scope="col" style="width: 10%;">Spares</th>
                                  <th scope="col" style="width: 10%;">Open Frames</th>
                                  <th scope="col" style="width: 10%;">Status</th>
                                  <th scope="col" style="width: 13%;">Actions</th>
                            </tr>
                              </thead>
                              <tbody id="game1TableBody">
                                <tr>
                                  <td colspan="9" class="text-center py-4">
                                    <div class="loading-spinner"></div>
                                    <span class="ms-2">Loading Game 1 data...</span>
                              </td>
                            </tr>
                              </tbody>
                            </table>
                                  </div>
                                  </div>
                                </div>
                    </div>

                    <!-- Game 2 Tab -->
                    <div class="tab-pane fade" id="game2" role="tabpanel">
                      <div class="card">
                        <div class="card-header">
                          <div class="d-flex align-items-center justify-content-between">
                            <h5 class="card-title mb-0">Game 2 Score Entry</h5>
                            <button class="btn btn-success btn-sm" onclick="saveAllScores(2)">
                              <i class="ti ti-device-floppy me-1"></i>Save All Scores
                                  </button>
                                </div>
                        </div>
                        <div class="card-body">
                          <div class="table-responsive">
                            <table class="table table-bordered" id="game2Table">
                              <thead class="table-dark">
                                <tr>
                                  <th scope="col" style="width: 22%;">Player</th>
                                  <th scope="col" style="width: 8%;">Team Name</th>
                                  <th scope="col" style="width: 7%;">Lane</th>
                                  <th scope="col" style="width: 10%;">Score</th>
                                  <th scope="col" style="width: 10%;">Strikes</th>
                                  <th scope="col" style="width: 10%;">Spares</th>
                                  <th scope="col" style="width: 10%;">Open Frames</th>
                                  <th scope="col" style="width: 10%;">Status</th>
                                  <th scope="col" style="width: 13%;">Actions</th>
                            </tr>
                              </thead>
                              <tbody id="game2TableBody">
                                <tr>
                                  <td colspan="9" class="text-center py-4">
                                    <div class="loading-spinner"></div>
                                    <span class="ms-2">Loading Game 2 data...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                          </div>
                        </div>
                      </div>
                    </div>

                    <!-- Game 3 Tab -->
                    <div class="tab-pane fade" id="game3" role="tabpanel">
                      <div class="card">
                        <div class="card-header">
                          <div class="d-flex align-items-center justify-content-between">
                            <h5 class="card-title mb-0">Game 3 Score Entry</h5>
                            <button class="btn btn-success btn-sm" onclick="saveAllScores(3)">
                              <i class="ti ti-device-floppy me-1"></i>Save All Scores
                            </button>
                          </div>
                        </div>
                        <div class="card-body">
                      <div class="table-responsive">
                            <table class="table table-bordered" id="game3Table">
                              <thead class="table-dark">
                                <tr>
                                  <th scope="col" style="width: 22%;">Player</th>
                                  <th scope="col" style="width: 8%;">Team Name</th>
                                  <th scope="col" style="width: 7%;">Lane</th>
                                  <th scope="col" style="width: 10%;">Score</th>
                                  <th scope="col" style="width: 10%;">Strikes</th>
                                  <th scope="col" style="width: 10%;">Spares</th>
                                  <th scope="col" style="width: 10%;">Open Frames</th>
                                  <th scope="col" style="width: 10%;">Status</th>
                                  <th scope="col" style="width: 13%;">Actions</th>
                            </tr>
                          </thead>
                              <tbody id="game3TableBody">
                                <tr>
                                  <td colspan="9" class="text-center py-4">
                                    <div class="loading-spinner"></div>
                                    <span class="ms-2">Loading Game 3 data...</span>
                              </td>
                            </tr>
                              </tbody>
                            </table>
                                  </div>
                                  </div>
                                </div>
                    </div>

                    <!-- Game 4 Tab -->
                    <div class="tab-pane fade" id="game4" role="tabpanel">
                      <div class="card">
                        <div class="card-header">
                          <div class="d-flex align-items-center justify-content-between">
                            <h5 class="card-title mb-0">Game 4 Score Entry</h5>
                            <button class="btn btn-success btn-sm" onclick="saveAllScores(4)">
                              <i class="ti ti-device-floppy me-1"></i>Save All Scores
                                  </button>
                                </div>
                        </div>
                        <div class="card-body">
                          <div class="table-responsive">
                            <table class="table table-bordered" id="game4Table">
                              <thead class="table-dark">
                                <tr>
                                  <th scope="col" style="width: 22%;">Player</th>
                                  <th scope="col" style="width: 8%;">Team Name</th>
                                  <th scope="col" style="width: 7%;">Lane</th>
                                  <th scope="col" style="width: 10%;">Score</th>
                                  <th scope="col" style="width: 10%;">Strikes</th>
                                  <th scope="col" style="width: 10%;">Spares</th>
                                  <th scope="col" style="width: 10%;">Open Frames</th>
                                  <th scope="col" style="width: 10%;">Status</th>
                                  <th scope="col" style="width: 13%;">Actions</th>
                            </tr>
                              </thead>
                              <tbody id="game4TableBody">
                                <tr>
                                  <td colspan="9" class="text-center py-4">
                                    <div class="loading-spinner"></div>
                                    <span class="ms-2">Loading Game 4 data...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>
                      </div>
                    </div>

                    <!-- Game 5 Tab -->
                    <div class="tab-pane fade" id="game5" role="tabpanel">
                      <div class="card">
                        <div class="card-header">
                          <div class="d-flex align-items-center justify-content-between">
                            <h5 class="card-title mb-0">Game 5 Score Entry</h5>
                            <button class="btn btn-success btn-sm" onclick="saveAllScores(5)">
                              <i class="ti ti-device-floppy me-1"></i>Save All Scores
                            </button>
                      </div>
                    </div>
                        <div class="card-body">
                          <div class="table-responsive">
                            <table class="table table-bordered" id="game5Table">
                              <thead class="table-dark">
                                <tr>
                                  <th scope="col" style="width: 22%;">Player</th>
                                  <th scope="col" style="width: 8%;">Team Name</th>
                                  <th scope="col" style="width: 7%;">Lane</th>
                                  <th scope="col" style="width: 10%;">Score</th>
                                  <th scope="col" style="width: 10%;">Strikes</th>
                                  <th scope="col" style="width: 10%;">Spares</th>
                                  <th scope="col" style="width: 10%;">Open Frames</th>
                                  <th scope="col" style="width: 10%;">Status</th>
                                  <th scope="col" style="width: 13%;">Actions</th>
                                </tr>
                              </thead>
                              <tbody id="game5TableBody">
                                <tr>
                                  <td colspan="9" class="text-center py-4">
                                    <div class="loading-spinner"></div>
                                    <span class="ms-2">Loading Game 5 data...</span>
                                  </td>
                                </tr>
                              </tbody>
                            </table>
                      </div>
                    </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <script src="./assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="./assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="./assets/js/sidebarmenu.js"></script>
  <script src="./assets/js/app.min.js"></script>
  <script src="./assets/libs/simplebar/dist/simplebar.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/iconify-icon@1.0.8/dist/iconify-icon.min.js"></script>
  
  <script>
    // Team Admin Functions
    function viewTeamDetails(teamName) {
      showNotification('Opening detailed view for team: ' + teamName, 'info');
    }

    function editTeamScore(teamName) {
      showNotification('Opening score editor for team: ' + teamName, 'info');
    }

    function viewTeamHistory(teamName) {
      showNotification('Loading score history for team: ' + teamName, 'info');
    }

    function manageTeamMembers(teamName) {
      showNotification('Opening team management for: ' + teamName, 'info');
    }

    function exportTeamData() {
      const dateFilter = document.getElementById('dateFilter');
      const selectedDate = dateFilter ? dateFilter.value : 'today';
      const targetDate = (selectedDate === 'today' || selectedDate === 'all') ? new Date().toISOString().slice(0, 10) : selectedDate;
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = 'ajax/export-scores-excel.php';
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'selected_date';
      input.value = targetDate;
      form.appendChild(input);
      document.body.appendChild(form);
      form.submit();
      document.body.removeChild(form);
      showNotification('Exporting team scores CSV...', 'success');
    }

    function bulkEditTeams() {
      showNotification('Opening bulk edit interface...', 'info');
    }

    function teamAnalytics() {
      showNotification('Opening team analytics...', 'info');
    }

    // Date filter functionality
    document.getElementById('dateFilter').addEventListener('change', function() {
      const selectedDate = this.value;
      const opt = this.options[this.selectedIndex];
      const sid = opt ? opt.getAttribute('data-session-id') : null;
      activeRequestedSessionId = sid ? Number(sid) : null;
      loadDataForDateFilter(selectedDate);
    });

    // Refresh table functionality - removed duplicate function

    // Tab switching with data loading simulation
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
      tab.addEventListener('shown.bs.tab', function(e) {
        const targetId = e.target.getAttribute('data-bs-target');
        console.log('Switched to team tab:', targetId);
        
        if (targetId !== '#overall') {
          const gameNumber = targetId.replace('#game', '');
          showNotification('Loading Game ' + gameNumber + ' team data...', 'info');
        }
      });
    });

    // Notification function
    function showNotification(message, type = 'info') {
      const alertType = type === 'error' ? 'danger' : type;
      const notification = document.createElement('div');
      notification.className = `alert alert-${alertType} alert-dismissible fade show position-fixed`;
      notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
      notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      `;
      
      document.body.appendChild(notification);
      
      setTimeout(() => {
        if (notification.parentNode) {
          notification.remove();
        }
      }, 3000);
    }

    // Cache for loaded data
    const dataCache = {};
    let teamLogosMap = {};
    let sessionAvailableLanes = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
    const initialRequestedSessionId = <?php echo $activeSessionId ? (int)$activeSessionId : 'null'; ?>;
    let activeRequestedSessionId = initialRequestedSessionId;
    
    function updateHdcpBanner(sessionId, hdcpStatus) {
      const badge = document.getElementById('teamHdcpBadge');
      const link = document.getElementById('teamManageHdcpLink');
      if (badge) {
        const status = hdcpStatus || 'Disabled';
        const badgeClass = status === 'Locked' ? 'bg-success' : (status === 'Draft' || status === 'Approved' ? 'bg-warning text-dark' : 'bg-secondary');
        badge.className = 'badge ' + badgeClass + ' ms-2';
        badge.textContent = 'HDCP: ' + status;
      }
      if (link && sessionId) {
        link.href = 'admin-session-management.php?session=' + encodeURIComponent(sessionId);
      }
    }

    function updateSummaryCards(players) {
      const regEl = document.getElementById('statRegisteredPlayers');
      const scoredEl = document.getElementById('statPlayersScored');
      const avgEl = document.getElementById('statAvgScore');
      const gamesEl = document.getElementById('statGamesCompleted');
      if (!Array.isArray(players)) return;
      let scoredPlayers = 0;
      let totalScratch = 0;
      let totalGames = 0;
      players.forEach(p => {
        const g = Number(p.games_played) || 0;
        if (g > 0) scoredPlayers++;
        totalGames += g;
        totalScratch += Number(p.total_score) || 0;
      });
      if (regEl) regEl.textContent = players.length;
      if (scoredEl) scoredEl.textContent = scoredPlayers;
      if (avgEl) avgEl.textContent = totalGames > 0 ? (totalScratch / totalGames).toFixed(1) : '0.0';
      if (gamesEl) gamesEl.textContent = totalGames;
    }

    function loadDataForDateFilter(selectedDate) {
      const cacheKey = activeRequestedSessionId ? ('session_' + activeRequestedSessionId) : selectedDate;
      if (dataCache[cacheKey]) {
        updateTablesWithData(dataCache[cacheKey]);
        return;
      }
      
      // Show loading state
      const tables = document.querySelectorAll('.table tbody');
      tables.forEach(table => {
        table.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-3">Loading...</td></tr>';
      });
      
      const xhr = new XMLHttpRequest();
      xhr.open('POST', 'ajax/session-management.php', true);
      xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
      
      xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
          if (xhr.status === 200) {
            try {
              const data = JSON.parse(xhr.responseText);
              if (data.success) {
                teamLogosMap = data.team_logos || {};
                if (Array.isArray(data.available_lanes) && data.available_lanes.length > 0) {
                  sessionAvailableLanes = data.available_lanes.map(Number);
                } else {
                  sessionAvailableLanes = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
                }
                dataCache[cacheKey] = data.players;
                window.currentSessionId = data.session_id || null;
                updateHdcpBanner(data.session_id, data.session_hdcp_status);
                updateSummaryCards(data.players);
                updateTablesWithData(data.players);
              } else {
                showNotification('Error: ' + data.message, 'error');
              }
            } catch (e) {
              console.log('Error parsing response:', e);
              showNotification('Error parsing response', 'error');
            }
          } else {
            showNotification('Error loading data', 'error');
          }
        }
      };
      
      let payload = 'action=get_players_data&selected_date=' + encodeURIComponent(selectedDate) + '&session_type=Team&t=' + Date.now();
      if (activeRequestedSessionId) {
        payload += '&session_id=' + encodeURIComponent(activeRequestedSessionId);
      }
      xhr.send(payload);
    }
    
    function updateTablesWithData(players) {
      updateOverallRankingsTable(players);
      updatePlayerStandingsTable(players);
      for (let game = 1; game <= 5; game++) {
        updateGameTable(game, players);
      }
    }

    function renderTeamBadgeWithLogo(teamName) {
      const safeName = teamName || 'No Team';
      const logoUrl = teamLogosMap[safeName];
      if (logoUrl) {
        return `<span class="team-chip"><img src="${logoUrl}" alt="${safeName}"><span>${safeName}</span></span>`;
      }
      return `<span class="team-chip" style="padding-left: 10px;"><span>${safeName}</span></span>`;
    }

    function updatePlayerStandingsTable(players) {
      const tbody = document.getElementById('playerStandingsTableBody');
      if (!tbody) return;
      if (!players || players.length === 0) {
        tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">No player data available</td></tr>';
        return;
      }
      const sorted = [...players].sort((a, b) =>
        ((Number(b.total_score) || 0) + (Number(b.hdcp_applied) || 0)) -
        ((Number(a.total_score) || 0) + (Number(a.hdcp_applied) || 0))
      );
      tbody.innerHTML = sorted.map(player => {
        const scratch = Number(player.total_score) || 0;
        const hdcp = Number(player.hdcp_applied) || 0;
        const adjusted = scratch + hdcp;
        const games = Number(player.games_played) || 0;
        const avg = games > 0 ? (adjusted / games).toFixed(1) : '0.0';
        const laneDisplay = player.lane_number ? `Lane ${player.lane_number}` : '<span class="text-muted">-</span>';
        return `
          <tr>
            <td>
              <div class="d-flex align-items-center">
                <img src="${getPlayerProfilePic(player)}" alt="Player" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;">
                <div>
                  <h6 class="mb-0">${player.first_name} ${player.last_name}</h6>
                  <small class="text-muted">${player.user_role || 'Player'}</small>
                </div>
              </div>
            </td>
            <td>${renderTeamBadgeWithLogo(player.team_name)}</td>
            <td class="tabular-nums">${laneDisplay}</td>
            <td class="tabular-nums">
              <span class="fw-bold text-success">${adjusted}</span>
              <br><small class="text-muted">Scratch ${scratch} + HDCP ${hdcp}</small>
            </td>
            <td class="tabular-nums"><span class="badge bg-info">${hdcp}</span></td>
            <td class="tabular-nums"><span class="fw-bold text-primary">${avg}</span></td>
            <td class="tabular-nums">${games}</td>
            <td class="tabular-nums"><span class="badge bg-info">${Number(player.best_score) > 0 ? player.best_score : '-'}</span></td>
            <td class="tabular-nums">${Number(player.total_strikes) || 0}</td>
            <td class="tabular-nums">${Number(player.total_spares) || 0}</td>
            <td><small class="text-muted">${player.last_updated || 'Never'}</small></td>
          </tr>
        `;
      }).join('');
    }
    
    function updateOverallRankingsTable(players) {
      const tbody = document.getElementById('overallTableBody');
      if (!tbody) return;
      
      // Group players by team and calculate team statistics
      const teamStats = {};
      players.forEach(player => {
        const teamName = player.team_name || 'No Team';
        
        if (!teamStats[teamName]) {
          teamStats[teamName] = {
            teamName: teamName,
            totalScore: 0,
            hdcpApplied: 0,
            totalGames: 0,
            players: [],
            totalStrikes: 0,
            totalSpares: 0,
            bestPlayer: null,
            bestScore: 0,
            lastUpdated: 'Never',
            playerNames: [],
            playerAvatars: ''
          };
        }
        
        teamStats[teamName].totalScore += Number(player.total_score) || 0;
        teamStats[teamName].hdcpApplied += Number(player.hdcp_applied) || 0;
        teamStats[teamName].totalGames += Number(player.games_played) || 0;
        teamStats[teamName].totalStrikes += Number(player.total_strikes) || 0;
        teamStats[teamName].totalSpares += Number(player.total_spares) || 0;
        if (player.last_updated && player.last_updated !== 'Never') {
          teamStats[teamName].lastUpdated = player.last_updated;
        }
        teamStats[teamName].players.push(player);
        teamStats[teamName].playerNames.push(player.first_name + ' ' + player.last_name);
        
        // Generate player avatars
        const basePath = (typeof BASE_PATH !== 'undefined') ? BASE_PATH : '';
        let avatarSrc;
        if (player.profile_picture && player.profile_picture !== '' && player.profile_picture !== null) {
          avatarSrc = basePath + '/uploads/profile_pictures/' + player.profile_picture;
        } else {
          const avatarNum = ((player.user_id - 1) % 8) + 1;
          avatarSrc = basePath + '/assets/images/profile/user-' + avatarNum + '.jpg';
        }
        teamStats[teamName].playerAvatars += `<img src="${avatarSrc}" alt="Player" class="player-avatar" onerror="this.src='${basePath}/assets/images/profile/user-1.jpg'">`;
        
        // Track best player
        if ((Number(player.best_score) || 0) > teamStats[teamName].bestScore) {
          teamStats[teamName].bestScore = Number(player.best_score) || 0;
          teamStats[teamName].bestPlayer = player.first_name + ' ' + player.last_name;
        }
      });

      // Convert to array and sort by total score
      const teamArray = Object.values(teamStats).sort((a, b) =>
        (b.totalScore + b.hdcpApplied) - (a.totalScore + a.hdcpApplied)
      );

      let html = '';
      teamArray.forEach((team, index) => {
        const rank = index + 1;
        const rankClass = rank === 1 ? 'rank-1' : rank === 2 ? 'rank-2' : rank === 3 ? 'rank-3' : 'rank-other';
        const adjustedTotal = team.totalScore + team.hdcpApplied;
        const avgScore = team.totalGames > 0 ? (adjustedTotal / team.totalGames).toFixed(1) : 0;
        
        const teamLogoUrl = teamLogosMap[team.teamName] || null;
        const teamVisualHtml = teamLogoUrl
          ? `<div class="team-logo-sm me-3"><img src="${teamLogoUrl}" alt="${team.teamName}"></div>`
          : `<div class="d-flex me-3">${team.playerAvatars}</div>`;

        html += `
          <tr>
            <td><span class="rank-badge ${rankClass}">${rank}</span></td>
            <td>
              <div class="d-flex align-items-center">
                ${teamVisualHtml}
                <div>
                  <h6 class="mb-0">${team.teamName}</h6>
                  <small class="text-muted">${team.players.length} players</small>
                </div>
              </div>
            </td>
            <td>${team.playerNames.join(', ')}</td>
            <td class="tabular-nums">
              <span class="fw-bold text-success">${adjustedTotal}</span>
              <br><small class="text-muted">Scratch ${team.totalScore} + HDCP ${team.hdcpApplied}</small>
            </td>
            <td class="tabular-nums"><span class="badge bg-info">${team.hdcpApplied}</span></td>
            <td class="tabular-nums"><span class="fw-bold text-primary">${avgScore}</span></td>
            <td class="tabular-nums">${team.totalGames}</td>
            <td class="tabular-nums"><span class="badge bg-info">${team.bestScore > 0 ? team.bestScore : '-'}</span></td>
            <td class="tabular-nums">${team.totalStrikes}</td>
            <td class="tabular-nums">${team.totalSpares}</td>
            <td><span class="badge ${team.totalGames > 0 ? 'bg-success' : 'bg-warning'}">${team.totalGames > 0 ? 'Scored' : 'Pending'}</span></td>
            <td><small class="text-muted">${team.lastUpdated}</small></td>
          </tr>
        `;
      });
      
      tbody.innerHTML = html || '<tr><td colspan="12" class="text-center text-muted py-4">No team data available for selected date range</td></tr>';
    }
    
    // Helper function to get player avatar
    function getPlayerProfilePic(player) {
      const basePath = (typeof BASE_PATH !== 'undefined') ? BASE_PATH : '';
      if (player.profile_picture && player.profile_picture !== '' && player.profile_picture !== null) {
        return basePath + '/uploads/profile_pictures/' + player.profile_picture;
      }
      const avatarNum = ((player.user_id - 1) % 8) + 1;
      return basePath + '/assets/images/profile/user-' + avatarNum + '.jpg';
    }
    
    function updateGameTable(gameNumber, players) {
      const tbody = document.getElementById(`game${gameNumber}TableBody`);
      if (!tbody) return;
      
      let html = '';
      
      players.forEach((player, index) => {
        const gameScore = player[`game_${gameNumber}_score`] || null;
        const score = gameScore ? gameScore.player_score : '';
        const strikes = gameScore ? gameScore.strikes : '';
        const spares = gameScore ? gameScore.spares : '';
        const openFrames = gameScore ? gameScore.open_frames : '';
        const createdAt = gameScore ? gameScore.created_at : '';
        
        html += `
          <tr>
            <td>
              <div class="d-flex align-items-center">
                <img src="${getPlayerProfilePic(player)}" alt="Player" class="rounded-circle me-2" width="32" onerror="this.src='${(typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/assets/images/profile/user-1.jpg'}'">
                <div>
                  <strong>${player.first_name} ${player.last_name}</strong>
                </div>
              </div>
            </td>
            <td class="text-center">
              ${renderTeamBadgeWithLogo(player.team_name)}
            </td>
            <td class="text-center">
              <select class="form-select form-select-sm" data-user-id="${player.user_id}" onchange="updatePlayerLane(${player.user_id}, this.value)" style="min-width: 90px;">
                <option value="">Select</option>
                ${(() => {
                  const lanes = [...sessionAvailableLanes];
                  const curLane = player.lane_number ? Number(player.lane_number) : null;
                  if (curLane && !lanes.includes(curLane)) lanes.push(curLane);
                  return lanes.map(lane => `<option value="${lane}" ${curLane === Number(lane) ? 'selected' : ''}>Lane ${lane}</option>`).join('');
                })()}
              </select>
            </td>
            <td>
              <input type="number" class="form-control form-control-sm score-input" 
                     data-user-id="${player.user_id}" data-field="score" data-game="${gameNumber}"
                     value="${score}" min="0" max="300" placeholder="0-300">
            </td>
            <td>
              <input type="number" class="form-control form-control-sm score-input" 
                     data-user-id="${player.user_id}" data-field="strikes" data-game="${gameNumber}"
                     value="${strikes}" min="0" max="12" placeholder="0-12">
            </td>
            <td>
              <input type="number" class="form-control form-control-sm score-input" 
                     data-user-id="${player.user_id}" data-field="spares" data-game="${gameNumber}"
                     value="${spares}" min="0" max="12" placeholder="0-12">
            </td>
            <td>
              <input type="number" class="form-control form-control-sm score-input" 
                     data-user-id="${player.user_id}" data-field="open_frames" data-game="${gameNumber}"
                     value="${openFrames}" min="0" max="12" placeholder="0-12">
            </td>
            <td class="text-center">
              ${gameScore ? 
                `<span class="badge bg-success">Completed</span><br><small class="text-muted">${new Date(createdAt).toLocaleTimeString()}</small>` : 
                '<span class="badge bg-warning">Pending</span>'
              }
            </td>
            <td class="text-center">
              <button class="btn btn-success btn-sm" onclick="savePlayerScore(${player.user_id}, ${gameNumber}, '${player.first_name} ${player.last_name}')" title="Save Score">
                <i class="ti ti-device-floppy me-1"></i>Save
              </button>
            </td>
          </tr>
        `;
      });
      
      tbody.innerHTML = html || '<tr><td colspan="8" class="text-center text-muted py-4">No player data available for selected date range</td></tr>';
    }
    
    function refreshTable() {
      console.log('refreshTable() called');
      const refreshBtn = document.querySelector('button[onclick="refreshTable()"]');
      const icon = refreshBtn ? refreshBtn.querySelector('i') : null;
      
      if (icon) {
        icon.classList.add('ti-spin');
      }
      
      const dateFilter = document.getElementById('dateFilter');
      const selectedDate = dateFilter ? dateFilter.value : 'today';
      const cacheKey = activeRequestedSessionId ? ('session_' + activeRequestedSessionId) : selectedDate;
      delete dataCache[cacheKey];
      delete dataCache[selectedDate];
      console.log('Refreshing with date:', selectedDate);
      
      loadDataForDateFilter(selectedDate);
      
      // Remove spinning after data loads
      setTimeout(() => {
        if (icon) {
          icon.classList.remove('ti-spin');
        }
        showNotification('Team table refreshed successfully!', 'success');
        console.log('Refresh completed');
      }, 1500);
    }
    
    // Load data on page load
    document.addEventListener('DOMContentLoaded', function() {
      const dateFilter = document.getElementById('dateFilter');
      const selectedDate = dateFilter ? dateFilter.value : 'today';
      loadDataForDateFilter(selectedDate);
    });

    // Auto-refresh every 30 seconds
    setInterval(() => {
      if (!document.hidden) {
        console.log('Auto-refreshing team table...');
      }
    }, 30000);

    // Session Management Functions
    const ongoingSubmissions = new Set();
    
    function updatePlayerLane(userId, laneNumber) {
      if (!userId) {
        showNotification('Invalid user ID', 'error');
        return;
      }
      
      // Show loading notification
      showNotification('Updating lane assignment...', 'info');
      
      // Get current session ID
      const sessionId = window.currentSessionId;
      
      if (!sessionId) {
        showNotification('Unable to determine current session. Please refresh the page.', 'error');
        return;
      }
      
      // Prepare form data
      const formData = new FormData();
      formData.append('action', 'update_player_lane');
      formData.append('user_id', userId);
      formData.append('lane_number', laneNumber);
      formData.append('session_id', sessionId);
      
      // Send AJAX request
      fetch('ajax/session-management.php?v=' + Date.now(), {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showNotification(`Lane updated successfully! Player assigned to ${laneNumber ? 'Lane ' + laneNumber : 'No lane'}`, 'success');
          
          // Sync all lane dropdowns for this player across Game 1-5 tabs without wiping unsaved score inputs
          document.querySelectorAll(`select[data-user-id="${userId}"]`).forEach(dropdown => {
            dropdown.value = laneNumber;
            dropdown.style.backgroundColor = '#d4edda';
            dropdown.style.borderColor = '#28a745';
            setTimeout(() => {
              dropdown.style.backgroundColor = '';
              dropdown.style.borderColor = '';
            }, 1500);
          });
          const dateFilter = document.getElementById('dateFilter');
          const selectedDate = dateFilter ? dateFilter.value : 'today';
          const cacheKey = activeRequestedSessionId ? ('session_' + activeRequestedSessionId) : selectedDate;
          if (Array.isArray(dataCache[cacheKey])) {
            const p = dataCache[cacheKey].find(item => Number(item.user_id) === Number(userId));
            if (p) p.lane_number = laneNumber ? Number(laneNumber) : null;
            updatePlayerStandingsTable(dataCache[cacheKey]);
          }
        } else {
          console.error('Lane update failed:', data.message);
          showNotification('Error updating lane: ' + data.message, 'error');
          
          // Revert the select value
          const select = document.querySelector(`select[data-user-id="${userId}"]`);
          if (select) {
            select.value = '';
          }
        }
      })
      .catch(error => {
        console.error('Error updating lane:', error);
        showNotification('Error updating lane: ' + error.message, 'error');
        
        // Revert the select value
        const select = document.querySelector(`select[data-user-id="${userId}"]`);
        if (select) {
          select.value = '';
        }
      });
    }
    
    function savePlayerScore(userId, gameNumber, playerName) {
      console.log('savePlayerScore called:', {userId, gameNumber, playerName});
      
      const submissionKey = `${userId}-${gameNumber}`;
      
      if (ongoingSubmissions.has(submissionKey)) {
        console.log('Submission already in progress for:', submissionKey);
        showNotification('Score is already being saved, please wait...', 'warning');
        return;
      }
      
      ongoingSubmissions.add(submissionKey);
      
      const tableId = `game${gameNumber}Table`;
      const table = document.getElementById(tableId);
      const row = table.querySelector(`tr [data-user-id="${userId}"]`).closest('tr');
      const inputs = row.querySelectorAll('.score-input');
      
      let scoreData = {
        user_id: userId,
        game_number: gameNumber,
        player_score: '',
        strikes: '',
        spares: '',
        open_frames: ''
      };
      
      let hasErrors = false;
      let errorMessages = [];
      
      inputs.forEach(input => {
        const field = input.getAttribute('data-field');
        const value = input.value.trim();
        
        // Map the field names correctly
        if (field === 'score') {
          scoreData.player_score = value;
        } else if (field === 'strikes') {
          scoreData.strikes = value;
        } else if (field === 'spares') {
          scoreData.spares = value;
        } else if (field === 'open_frames') {
          scoreData.open_frames = value;
        }
      });
      
      // Reset all invalid states
      inputs.forEach(input => input.classList.remove('is-invalid'));
      
      // Validate Score (Required)
      if (!scoreData.player_score || scoreData.player_score === '') {
        const scoreInput = row.querySelector('[data-field="score"]');
        if (scoreInput) scoreInput.classList.add('is-invalid');
        errorMessages.push('Score is required');
        hasErrors = true;
      } else {
        const score = parseInt(scoreData.player_score);
        if (isNaN(score) || score < 0 || score > 300) {
          const scoreInput = row.querySelector('[data-field="score"]');
          if (scoreInput) scoreInput.classList.add('is-invalid');
          errorMessages.push('Score must be between 0 and 300');
          hasErrors = true;
        }
      }
      
      // Validate Strikes (Required)
      if (!scoreData.strikes || scoreData.strikes === '') {
        const strikesInput = row.querySelector('[data-field="strikes"]');
        if (strikesInput) strikesInput.classList.add('is-invalid');
        errorMessages.push('Strikes is required');
        hasErrors = true;
      } else {
        const strikes = parseInt(scoreData.strikes);
        if (isNaN(strikes) || strikes < 0 || strikes > 12) {
          const strikesInput = row.querySelector('[data-field="strikes"]');
          if (strikesInput) strikesInput.classList.add('is-invalid');
          errorMessages.push('Strikes must be between 0 and 12');
          hasErrors = true;
        }
      }
      
      // Validate Spares (Required)
      if (!scoreData.spares || scoreData.spares === '') {
        const sparesInput = row.querySelector('[data-field="spares"]');
        if (sparesInput) sparesInput.classList.add('is-invalid');
        errorMessages.push('Spares is required');
        hasErrors = true;
      } else {
        const spares = parseInt(scoreData.spares);
        if (isNaN(spares) || spares < 0 || spares > 10) {
          const sparesInput = row.querySelector('[data-field="spares"]');
          if (sparesInput) sparesInput.classList.add('is-invalid');
          errorMessages.push('Spares must be between 0 and 10');
          hasErrors = true;
        }
      }
      
      // Validate Open Frames (Required)
      if (!scoreData.open_frames || scoreData.open_frames === '') {
        const openFramesInput = row.querySelector('[data-field="open_frames"]');
        if (openFramesInput) openFramesInput.classList.add('is-invalid');
        errorMessages.push('Open Frames is required');
        hasErrors = true;
      } else {
        const openFrames = parseInt(scoreData.open_frames);
        if (isNaN(openFrames) || openFrames < 0 || openFrames > 10) {
          const openFramesInput = row.querySelector('[data-field="open_frames"]');
          if (openFramesInput) openFramesInput.classList.add('is-invalid');
          errorMessages.push('Open Frames must be between 0 and 10');
          hasErrors = true;
        }
      }
      
      // Logical validation: Check frame totals
      // Note: Total can be up to 12 due to bonus balls in 10th frame
      // Perfect game = 12 strikes (9 frames + 3 balls in 10th frame)
      if (!hasErrors) {
        const score = parseInt(scoreData.player_score) || 0;
        const strikes = parseInt(scoreData.strikes) || 0;
        const spares = parseInt(scoreData.spares) || 0;
        const openFrames = parseInt(scoreData.open_frames) || 0;
        const total = strikes + spares + openFrames;
        
        // Total should be between 10-12 (accounting for 10th frame bonus balls)
        if (total < 10) {
          errorMessages.push('Total frames must equal 10 (Strikes + Spares + Open Frames)');
          hasErrors = true;
          row.querySelector('[data-field="strikes"]')?.classList.add('is-invalid');
          row.querySelector('[data-field="spares"]')?.classList.add('is-invalid');
          row.querySelector('[data-field="open_frames"]')?.classList.add('is-invalid');
        } else if (total > 12) {
          errorMessages.push('Total frames cannot exceed 12 (max with 10th frame bonus)');
          hasErrors = true;
          row.querySelector('[data-field="strikes"]')?.classList.add('is-invalid');
          row.querySelector('[data-field="spares"]')?.classList.add('is-invalid');
          row.querySelector('[data-field="open_frames"]')?.classList.add('is-invalid');
        }
        
        // Score-based validation: Perfect game logic
        if (score === 300) {
          if (strikes !== 12 || spares !== 0 || openFrames !== 0) {
            errorMessages.push('A perfect 300 game must have exactly 12 strikes, 0 spares, and 0 open frames');
            hasErrors = true;
            row.querySelector('[data-field="strikes"]')?.classList.add('is-invalid');
            row.querySelector('[data-field="spares"]')?.classList.add('is-invalid');
            row.querySelector('[data-field="open_frames"]')?.classList.add('is-invalid');
          }
        }
        
        // Score-based validation: Maximum possible with spares or opens
        if (score >= 290 && (spares > 0 || openFrames > 0)) {
          errorMessages.push('Scores 290+ require all strikes (12 strikes, 0 spares, 0 open frames)');
          hasErrors = true;
          row.querySelector('[data-field="strikes"]')?.classList.add('is-invalid');
          row.querySelector('[data-field="spares"]')?.classList.add('is-invalid');
          row.querySelector('[data-field="open_frames"]')?.classList.add('is-invalid');
        }
        
        // Logical check: Cannot have more strikes than the score allows
        if (strikes === 12 && score < 300) {
          errorMessages.push('12 strikes (perfect game) must result in a score of 300');
          hasErrors = true;
          row.querySelector('[data-field="score"]')?.classList.add('is-invalid');
          row.querySelector('[data-field="strikes"]')?.classList.add('is-invalid');
        }
        
        // Logical check: If all open frames, score should be low
        if (openFrames === 10 && score > 90) {
          errorMessages.push('All open frames cannot result in such a high score');
          hasErrors = true;
          row.querySelector('[data-field="score"]')?.classList.add('is-invalid');
          row.querySelector('[data-field="open_frames"]')?.classList.add('is-invalid');
        }
      }
      
      if (hasErrors) {
        const errorMsg = errorMessages.join('<br>');
        showNotification(errorMsg, 'error');
        ongoingSubmissions.delete(submissionKey);
        return;
      }
      
      const saveBtn = row.querySelector(`[onclick*="savePlayerScore(${userId}, ${gameNumber}"]`);
      
      if (!saveBtn) {
        showNotification('Save button not found', 'error');
        ongoingSubmissions.delete(submissionKey);
        return;
      }
      
      const originalText = saveBtn.innerHTML;
      saveBtn.innerHTML = '<i class="ti ti-loader me-1"></i>Saving...';
      saveBtn.disabled = true;
      
      const formData = new FormData();
      formData.append('action', 'add_score');
      formData.append('session_id', window.currentSessionId || null);
      formData.append('user_id', userId);
      formData.append('game_number', gameNumber);
      formData.append('player_score', scoreData.player_score);
      formData.append('strikes', scoreData.strikes || 0);
      formData.append('spares', scoreData.spares || 0);
      formData.append('open_frames', scoreData.open_frames || 0);
      formData.append('game_mode', 'Team');
      
      console.log('Sending data:', {
        action: 'add_score',
        session_id: window.currentSessionId || null,
        user_id: userId,
        game_number: gameNumber,
        player_score: scoreData.player_score,
        strikes: scoreData.strikes || 0,
        spares: scoreData.spares || 0,
        open_frames: scoreData.open_frames || 0
      });
      
      fetch('ajax/session-management.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        return response.text();
      })
      .then(text => {
        console.log('Raw response:', text);
        try {
          const data = JSON.parse(text);
          console.log('Parsed data:', data);
          if (data.success) {
            // Check if this was an update or a new save
            const isUpdate = saveBtn.innerHTML.includes('Update');
            const actionText = isUpdate ? 'updated' : 'saved';
            
            showNotification(`Score ${actionText} for ${playerName}: ${scoreData.player_score}`, 'success');
            
            // Clear cache to force fresh data fetch
            const dateFilter = document.getElementById('dateFilter');
            const selectedDate = dateFilter ? dateFilter.value : 'today';
            delete dataCache[selectedDate];
            console.log('Cache cleared for date:', selectedDate);
            
            // Wait a bit longer for database to update, then do full refresh
            // This ensures the status shows as "Completed" and rankings are correct
            setTimeout(() => {
              refreshTable();
            }, 800);
          } else {
            showNotification('Error: ' + data.message, 'error');
            // Reset button on error
            saveBtn.innerHTML = originalText;
            saveBtn.disabled = false;
          }
        } catch (e) {
          console.error('JSON parse error:', e);
          showNotification('Server error: ' + text, 'error');
          // Reset button on error
          saveBtn.innerHTML = originalText;
          saveBtn.disabled = false;
        }
      })
      .catch(error => {
        console.error('Fetch error:', error);
        showNotification('An error occurred while saving score', 'error');
        // Reset button on error
        saveBtn.innerHTML = originalText;
        saveBtn.disabled = false;
      })
      .finally(() => {
        ongoingSubmissions.delete(submissionKey);
      });
    }

    function updatePlayerStatus(row, score, strikes, spares, openFrames) {
      const statusCell = row.querySelector('td:nth-last-child(2)');
      if (statusCell) {
        statusCell.innerHTML = `
          <span class="badge bg-success">Completed</span>
          <br><small class="text-muted">${new Date().toLocaleTimeString()}</small>
        `;
      }
      
      const saveBtn = row.querySelector('button[onclick*="savePlayerScore"]');
      if (saveBtn) {
        saveBtn.innerHTML = '<i class="ti ti-check me-1"></i>Saved';
        saveBtn.disabled = true;
        saveBtn.classList.remove('btn-success');
        saveBtn.classList.add('btn-outline-success');
      }
    }

    function saveAllScores(gameNumber) {
      const tableId = `game${gameNumber}Table`;
      const table = document.getElementById(tableId);
      const rows = table.querySelectorAll('tbody tr');
      
      let scoresToSave = [];
      let hasErrors = false;
      
      rows.forEach((row, index) => {
        const inputs = row.querySelectorAll('.score-input');
        if (!inputs.length) return;
        const userId = inputs[0].getAttribute('data-user-id');
        if (!userId) return;
        
        let scoreData = {
          user_id: userId,
          game_number: gameNumber,
          player_score: '',
          strikes: '0',
          spares: '0',
          open_frames: '0'
        };
        
        inputs.forEach(input => {
          const field = input.getAttribute('data-field');
          const value = input.value.trim();
          
          if (field === 'score') {
            if (value !== '' && (isNaN(Number(value)) || Number(value) < 0 || Number(value) > 300)) {
              input.classList.add('is-invalid');
              hasErrors = true;
              return;
            }
            input.classList.remove('is-invalid');
            scoreData.player_score = value;
          } else if (field === 'strikes') {
            scoreData.strikes = value === '' ? '0' : value;
          } else if (field === 'spares') {
            scoreData.spares = value === '' ? '0' : value;
          } else if (field === 'open_frames') {
            scoreData.open_frames = value === '' ? '0' : value;
          }
        });
        
        if (scoreData.player_score !== '') {
          scoresToSave.push(scoreData);
        }
      });
      
      if (hasErrors) {
        showNotification('Please fix invalid scores (0-300)', 'error');
        return;
      }
      
      if (scoresToSave.length === 0) {
        showNotification('No scores to save', 'warning');
        return;
      }
      
      const saveBtn = document.querySelector(`[onclick="saveAllScores(${gameNumber})"]`);
      const originalText = saveBtn.innerHTML;
      saveBtn.innerHTML = '<i class="ti ti-loader me-1"></i>Saving...';
      saveBtn.disabled = true;
      
      const formData = new FormData();
      formData.append('action', 'save_multiple_scores');
      formData.append('session_id', window.currentSessionId || null);
      formData.append('scores', JSON.stringify(scoresToSave));
      formData.append('game_mode', 'Team');
      
      fetch('ajax/session-management.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showNotification(`Saved ${scoresToSave.length} scores for Game ${gameNumber}`, 'success');
          // Clear cache to force fresh data fetch
          const dateFilter = document.getElementById('dateFilter');
          const selectedDate = dateFilter ? dateFilter.value : 'today';
          delete dataCache[selectedDate];
          console.log('Cache cleared for date:', selectedDate);
          setTimeout(() => {
            refreshTable();
          }, 1000);
        } else {
          showNotification('Error: ' + data.message, 'error');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred while saving scores', 'error');
      })
      .finally(() => {
        saveBtn.innerHTML = originalText;
        saveBtn.disabled = false;
      });
    }
  </script>
</body>

</html>
