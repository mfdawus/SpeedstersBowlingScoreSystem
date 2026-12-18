<?php
require_once 'includes/auth.php';
require_once 'database.php';

// Require login
requireLogin();

// Get current user
$currentUser = getCurrentUser();
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Team Score Table - VIPERS VENOMS Bowling System</title>
  <link rel="shortcut icon" type="image/x-icon" href="./assets/images/logos/favicon.ico" />
  <link rel="stylesheet" href="./assets/css/styles.min.css" />
  <link rel="stylesheet" href="./assets/css/vipersvenoms-theme.css" />
  <style>
    .bg-gradient-primary {
      background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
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
      width: 50px;
      height: 50px;
      border-radius: 50%;
      object-fit: cover;
    }
    .score-highlight {
      font-weight: bold;
      font-size: 1.1rem;
    }
    .score-excellent { color: #28a745; }
    .score-good { color: #17a2b8; }
    .score-average { color: #ffc107; }
    .score-below { color: #dc3545; }
    .loading-spinner {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 3px solid #f3f3f3;
      border-top: 3px solid #3498db;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    
    /* Table stability improvements */
    .table-responsive {
      min-height: 200px;
      transition: all 0.3s ease;
    }
    
    .table tbody tr {
      transition: all 0.3s ease;
    }
    
    .table tbody tr:hover {
      transform: none;
    }
    
    /* Prevent layout shifts during updates */
    .table tbody {
      position: relative;
    }
    
    .table tbody tr[data-player-id] {
      will-change: transform, opacity;
    }
    
    /* Smooth transitions for score updates */
    .score-update {
      animation: scoreUpdate 0.5s ease-in-out;
    }
    .team-identity {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .team-logo-tile {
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
    .team-logo-tile img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
    }
    .team-logo-fallback {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      background: #f1f5f9;
      border: 1px solid rgba(15, 23, 42, 0.08);
      color: #334155;
      font-weight: 600;
      font-size: 0.85rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .team-name-title {
      font-weight: 600;
      font-size: 0.95rem;
      color: #0f172a;
      line-height: 1.25;
      margin: 0;
    }
    .team-name-meta {
      font-size: 0.78rem;
      color: #64748b;
      line-height: 1.2;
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
    
    @keyframes scoreUpdate {
      0% { background-color: rgba(40, 167, 69, 0.1); }
      100% { background-color: transparent; }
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
        <div class="container-fluid" style="margin-top: 30px;">
          <!-- Page Header -->
          <div class="row">
            <div class="col-12">
              <div class="page-title-box d-flex align-items-center justify-content-between">
                <div class="page-title-right">
                  <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="./dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="javascript:void(0)">Score Table</a></li>
                    <li class="breadcrumb-item active">Team</li>
                  </ol>
                </div>
              </div>
            </div>
          </div>

          <!-- Page Content -->
          <div class="row">
            <div class="col-12">
              <div class="card">
                <div class="card-body">
                  <div class="d-flex align-items-center justify-content-between mb-4">
                    <div>
                      <h5 class="card-title fw-semibold mb-1" id="sessionTitle">Loading...</h5>
                      <span class="fw-normal text-muted">Team Score Table</span>
                    </div>
                    <div class="d-flex gap-2">
                      <select class="form-select form-select-sm" id="dateFilter" style="width: auto;">
                        <?php 
                        // List individual Team sessions (matching Admin View) so multiple sessions on the same date stay separate
                        try {
                          $pdo = getDBConnection();
                          $stmt = $pdo->prepare("
                            SELECT 
                              gs.session_id,
                              gs.session_name,
                              gs.status,
                              DATE(gs.session_date) as match_date,
                              COUNT(gc.score_id) as score_count
                            FROM game_sessions gs
                            LEFT JOIN game_scores gc ON gs.session_id = gc.session_id AND gc.status = 'Completed'
                            WHERE (gs.status = 'Active' OR gs.status = 'Completed') AND gs.game_mode = 'Team'
                            GROUP BY gs.session_id, gs.session_name, gs.status, gs.session_date
                            ORDER BY (gs.status = 'Active') DESC, gs.session_date DESC, gs.created_at DESC
                            LIMIT 25
                          ");
                          $stmt->execute();
                          $sessionList = $stmt->fetchAll(PDO::FETCH_ASSOC);

                          $selectedSessionId = null;
                          if (!empty($sessionList)) {
                            foreach ($sessionList as $s) {
                              if ($s['status'] === 'Active') {
                                $selectedSessionId = (int)$s['session_id'];
                                break;
                              }
                            }
                            if (!$selectedSessionId) {
                              foreach ($sessionList as $s) {
                                if ((int)$s['score_count'] > 0) {
                                  $selectedSessionId = (int)$s['session_id'];
                                  break;
                                }
                              }
                            }
                            if (!$selectedSessionId) {
                              $selectedSessionId = (int)$sessionList[0]['session_id'];
                            }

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
                        Overall
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="nav-link" id="overall-team-tab" data-bs-toggle="tab" data-bs-target="#overall-team" type="button" role="tab">
                        Overall Team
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
                        <table class="table table-hover">
                          <thead>
                            <tr>
                              <th scope="col">Rank</th>
                              <th scope="col">Player</th>
                              <th scope="col">Team</th>
                              <th scope="col">Total Score</th>
                              <th scope="col">HDCP</th>
                              <th scope="col">Pin Diff</th>
                              <th scope="col">Avg/Game</th>
                              <th scope="col">Games Played</th>
                              <th scope="col">Best Game</th>
                              <th scope="col">Strikes</th>
                              <th scope="col">Spares</th>
                              <th scope="col">Last Updated</th>
                            </tr>
                          </thead>
                          <tbody id="overallTableBody">
                            <tr>
                              <td colspan="12" class="text-center py-4">
                                <div class="loading-spinner"></div>
                                <span class="ms-2">Loading data...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <!-- Overall Team Tab -->
                    <div class="tab-pane fade" id="overall-team" role="tabpanel">
                      <div class="table-responsive">
                        <table class="table table-hover">
                          <thead>
                            <tr>
                              <th scope="col">Rank</th>
                              <th scope="col">Team</th>
                              <th scope="col">Total Score</th>
                              <th scope="col">HDCP</th>
                              <th scope="col">Avg/Player</th>
                              <th scope="col">Players</th>
                              <th scope="col">Games Played</th>
                              <th scope="col">Best Player</th>
                              <th scope="col">Best Score</th>
                              <th scope="col">Total Strikes</th>
                              <th scope="col">Total Spares</th>
                            </tr>
                          </thead>
                          <tbody id="overallTeamTableBody">
                            <tr>
                              <td colspan="11" class="text-center py-4">
                                <div class="loading-spinner"></div>
                                <span class="ms-2">Loading team data...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <!-- Game 1 Tab -->
                    <div class="tab-pane fade" id="game1" role="tabpanel">
                      <div class="table-responsive">
                        <table class="table table-hover">
                          <thead>
                            <tr>
                              <th scope="col">Rank</th>
                              <th scope="col">Player</th>
                              <th scope="col">Team</th>
                              <th scope="col">Score</th>
                              <th scope="col">HDCP</th>
                              <th scope="col">Pin Diff</th>
                              <th scope="col">Strikes</th>
                              <th scope="col">Spares</th>
                              <th scope="col">Open Frames</th>
                              <th scope="col">Time</th>
                            </tr>
                          </thead>
                          <tbody id="game1TableBody">
                            <tr>
                              <td colspan="10" class="text-center py-4">
                                <div class="loading-spinner"></div>
                                <span class="ms-2">Loading Game 1 data...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <!-- Game 2 Tab -->
                    <div class="tab-pane fade" id="game2" role="tabpanel">
                      <div class="table-responsive">
                        <table class="table table-hover">
                          <thead>
                            <tr>
                              <th scope="col">Rank</th>
                              <th scope="col">Player</th>
                              <th scope="col">Team</th>
                              <th scope="col">Score</th>
                              <th scope="col">HDCP</th>
                              <th scope="col">Pin Diff</th>
                              <th scope="col">Strikes</th>
                              <th scope="col">Spares</th>
                              <th scope="col">Open Frames</th>
                              <th scope="col">Time</th>
                            </tr>
                          </thead>
                          <tbody id="game2TableBody">
                            <tr>
                              <td colspan="10" class="text-center py-4">
                                <div class="loading-spinner"></div>
                                <span class="ms-2">Loading Game 2 data...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <!-- Game 3 Tab -->
                    <div class="tab-pane fade" id="game3" role="tabpanel">
                      <div class="table-responsive">
                        <table class="table table-hover">
                          <thead>
                            <tr>
                              <th scope="col">Rank</th>
                              <th scope="col">Player</th>
                              <th scope="col">Team</th>
                              <th scope="col">Score</th>
                              <th scope="col">HDCP</th>
                              <th scope="col">Pin Diff</th>
                              <th scope="col">Strikes</th>
                              <th scope="col">Spares</th>
                              <th scope="col">Open Frames</th>
                              <th scope="col">Time</th>
                            </tr>
                          </thead>
                          <tbody id="game3TableBody">
                            <tr>
                              <td colspan="10" class="text-center py-4">
                                <div class="loading-spinner"></div>
                                <span class="ms-2">Loading Game 3 data...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <!-- Game 4 Tab -->
                    <div class="tab-pane fade" id="game4" role="tabpanel">
                      <div class="table-responsive">
                        <table class="table table-hover">
                          <thead>
                            <tr>
                              <th scope="col">Rank</th>
                              <th scope="col">Player</th>
                              <th scope="col">Team</th>
                              <th scope="col">Score</th>
                              <th scope="col">HDCP</th>
                              <th scope="col">Pin Diff</th>
                              <th scope="col">Strikes</th>
                              <th scope="col">Spares</th>
                              <th scope="col">Open Frames</th>
                              <th scope="col">Time</th>
                            </tr>
                          </thead>
                          <tbody id="game4TableBody">
                            <tr>
                              <td colspan="10" class="text-center py-4">
                                <div class="loading-spinner"></div>
                                <span class="ms-2">Loading Game 4 data...</span>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>

                    <!-- Game 5 Tab -->
                    <div class="tab-pane fade" id="game5" role="tabpanel">
                      <div class="table-responsive">
                        <table class="table table-hover">
                          <thead>
                            <tr>
                              <th scope="col">Rank</th>
                              <th scope="col">Player</th>
                              <th scope="col">Team</th>
                              <th scope="col">Score</th>
                              <th scope="col">HDCP</th>
                              <th scope="col">Pin Diff</th>
                              <th scope="col">Strikes</th>
                              <th scope="col">Spares</th>
                              <th scope="col">Open Frames</th>
                              <th scope="col">Time</th>
                            </tr>
                          </thead>
                          <tbody id="game5TableBody">
                            <tr>
                              <td colspan="10" class="text-center py-4">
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
  
  <script src="./assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="./assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="./assets/js/sidebarmenu.js"></script>
  <script src="./assets/js/app.min.js"></script>
  <script src="./assets/libs/simplebar/dist/simplebar.js"></script>
  <!-- solar icons -->
  <script src="https://cdn.jsdelivr.net/npm/iconify-icon@1.0.8/dist/iconify-icon.min.js"></script>
  
  <!-- Score Table Functionality -->
  <script>
    let currentData = null;
    let currentDateFilter = 'today';
    let currentSessionId = null;
    let currentTeamHdcpTotals = {};
    let currentTeamLogos = {};
    const currentUserId = <?php echo $_SESSION['user_id'] ?? 'null'; ?>; // Current logged-in user

    // Helper to render clean team initials when no logo is uploaded
    function getTeamInitials(name) {
      const parts = String(name || 'T').trim().split(/\s+/).filter(Boolean);
      if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
      return String(name || 'T').slice(0, 2).toUpperCase();
    }

    function renderTeamChip(teamName) {
      const safeName = teamName || 'No Team';
      const logoUrl = currentTeamLogos[safeName] || null;
      if (logoUrl) {
        return `<span class="team-chip"><img src="${logoUrl}" alt="${safeName}"><span>${safeName}</span></span>`;
      }
      return `<span class="team-chip" style="padding-left: 10px;"><span>${safeName}</span></span>`;
    }

    // Helper function to get profile picture URL
    function getProfilePictureUrl(player) {
      const basePath = (typeof BASE_PATH !== 'undefined') ? BASE_PATH : '';
      if (player.profile_picture && player.profile_picture !== '' && player.profile_picture !== null) {
        return `${basePath}/uploads/profile_pictures/${player.profile_picture}`;
      }
      // Use template avatars (user-1.jpg through user-8.jpg) based on user ID
      const avatarNumber = ((player.user_id || 0) % 8) + 1;
      return `${basePath}/assets/images/profile/user-${avatarNumber}.jpg`;
    }

    // Load data from backend
    async function loadData(dateFilter = 'today', sessionId = null) {
      try {
        currentDateFilter = dateFilter;
        currentSessionId = sessionId;
        
        const formData = new FormData();
        formData.append('action', 'get_players_data');
        formData.append('selected_date', dateFilter);
        formData.append('session_type', 'Team');
        if (sessionId) {
          formData.append('session_id', sessionId);
        }
        
        const response = await fetch('ajax/session-management.php', {
          method: 'POST',
          body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
          currentData = data.players;
          currentTeamHdcpTotals = data.team_hdcp_totals || {};
          currentTeamLogos = data.team_logos || {};
          updateAllTables();
          
          // Update the session title
          const sessionTitle = document.getElementById('sessionTitle');
          if (sessionTitle) {
            sessionTitle.textContent = data.session_name || (dateFilter === 'all' ? 'All Time Rankings' : 'Team Score Table');
          }
          
          showNotification('Data loaded successfully!', 'success');
        } else {
          showNotification('Error loading data: ' + data.message, 'error');
        }
      } catch (error) {
        console.error('Error loading data:', error);
        showNotification('Error loading data: ' + error.message, 'error');
      }
    }

    // Update overall rankings table
    function updateOverallTable() {
      const tbody = document.getElementById('overallTableBody');
      if (!currentData || currentData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="12" class="text-center text-muted py-4">No data available</td></tr>';
        return;
      }
      
      // Store current table structure to prevent layout shifts
      const currentRows = tbody.querySelectorAll('tr');
      const isFirstLoad = currentRows.length === 0 || (currentRows.length === 1 && currentRows[0].querySelector('.loading-spinner'));
      
      // Sort by adjusted total (scratch + HDCP) just like Solo view
      const sortedPlayers = [...currentData].sort((a, b) =>
        ((Number(b.total_score) || 0) + (Number(b.hdcp_applied) || 0)) -
        ((Number(a.total_score) || 0) + (Number(a.hdcp_applied) || 0))
      );

      // Get first place adjusted score as benchmark
      const firstPlaceScore = sortedPlayers.length > 0
        ? ((Number(sortedPlayers[0].total_score) || 0) + (Number(sortedPlayers[0].hdcp_applied) || 0))
        : 0;

      let html = '';
      sortedPlayers.forEach((player, index) => {
        const rank = index + 1;
        const rankClass = rank === 1 ? 'rank-1' : rank === 2 ? 'rank-2' : rank === 3 ? 'rank-3' : 'rank-other';
        const teamName = player.team_name || 'No Team';
        const scratchTotal = Number(player.scratch_total ?? player.total_score) || 0;
        const hdcpApplied = Number(player.hdcp_applied) || 0;
        const totalScore = scratchTotal + hdcpApplied;
        const gamesPlayed = Number(player.games_played) || 0;
        const avgScore = gamesPlayed > 0 ? (totalScore / gamesPlayed).toFixed(1) : 0;
        const bestScore = Number(player.best_score) || 0;
        const totalStrikes = Number(player.total_strikes) || 0;
        const totalSpares = Number(player.total_spares) || 0;
        const lastUpdated = player.last_updated || 'Never';

        // Calculate pin difference from first place
        const pinDiff = totalScore - firstPlaceScore;
        const pinDiffDisplay = pinDiff === 0 
          ? '<span class="badge bg-success">Leader</span>' 
          : `<span class="text-danger">${pinDiff}</span>`;

        const isCurrentUser = player.user_id === currentUserId;
        const highlightClass = isCurrentUser ? 'table-active' : '';
        const highlightStyle = isCurrentUser ? 'background-color: rgba(13, 110, 253, 0.1); font-weight: 600;' : '';
        
        html += `
          <tr data-player-id="${player.user_id || index}" class="${highlightClass}" style="transition: all 0.3s ease; ${highlightStyle}">
            <td><span class="rank-badge ${rankClass}">${rank}</span></td>
            <td>
              <div class="d-flex align-items-center">
                <img src="${getProfilePictureUrl(player)}" alt="Player" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;" onerror="this.onerror=null; this.src=(typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/assets/images/profile/user-1.jpg';">
                <div>
                  <h6 class="mb-0 ${isCurrentUser ? 'text-primary' : ''}">${player.first_name} ${player.last_name} ${isCurrentUser ? '<i class="ti ti-user-check ms-1"></i>' : ''}</h6>
                  <small class="text-muted">${player.user_role}</small>
                </div>
              </div>
            </td>
            <td>${renderTeamChip(teamName)}</td>
            <td>
              <span class="fw-bold text-success">${totalScore}</span>
              <br><small class="text-muted">Scratch ${scratchTotal} + HDCP ${hdcpApplied}</small>
            </td>
            <td><span class="badge bg-info">${hdcpApplied}</span></td>
            <td>${pinDiffDisplay}</td>
            <td>${avgScore}</td>
            <td>${gamesPlayed}</td>
            <td><span class="text-warning">${bestScore}</span></td>
            <td>${totalStrikes}</td>
            <td>${totalSpares}</td>
            <td><small class="text-muted">${lastUpdated}</small></td>
          </tr>
        `;
      });

      // Use requestAnimationFrame to ensure smooth updates
      requestAnimationFrame(() => {
        tbody.innerHTML = html;
        
        // Add a subtle animation to indicate the update
        if (!isFirstLoad) {
          const newRows = tbody.querySelectorAll('tr');
          newRows.forEach((row, index) => {
            row.style.opacity = '0';
            row.style.transform = 'translateY(10px)';
            setTimeout(() => {
              row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
              row.style.opacity = '1';
              row.style.transform = 'translateY(0)';
            }, index * 50);
          });
        }
      });
    }

    // Update individual game tables
    function updateGameTable(gameNumber) {
      const tbody = document.getElementById(`game${gameNumber}TableBody`);
      if (!currentData || currentData.length === 0) {
        tbody.innerHTML = `<tr><td colspan="10" class="text-center text-muted py-4">No data available for Game ${gameNumber}</td></tr>`;
        return;
      }

      // Filter players who have scores for this game
      const gamePlayers = currentData.filter(player => {
        const gameScore = player[`game_${gameNumber}_score`];
        return gameScore && gameScore.player_score !== undefined && gameScore.player_score !== null;
      });

      if (gamePlayers.length === 0) {
        tbody.innerHTML = `<tr><td colspan="10" class="text-center text-muted py-4">No scores available for Game ${gameNumber}</td></tr>`;
        return;
      }

      // Sort by adjusted score (scratch + HDCP) for this game
      gamePlayers.sort((a, b) => {
        const scoreA = Number(a[`game_${gameNumber}_score`].adjusted_score ?? a[`game_${gameNumber}_score`].player_score) || 0;
        const scoreB = Number(b[`game_${gameNumber}_score`].adjusted_score ?? b[`game_${gameNumber}_score`].player_score) || 0;
        return scoreB - scoreA;
      });

      // Store current table structure to prevent layout shifts
      const currentRows = tbody.querySelectorAll('tr');
      const isFirstLoad = currentRows.length === 0 || (currentRows.length === 1 && currentRows[0].querySelector('.loading-spinner'));

      // Get first place adjusted score as benchmark for this game
      const firstPlaceScore = gamePlayers.length > 0
        ? (Number(gamePlayers[0][`game_${gameNumber}_score`].adjusted_score ?? gamePlayers[0][`game_${gameNumber}_score`].player_score) || 0)
        : 0;

      let html = '';
      gamePlayers.forEach((player, index) => {
        const rank = index + 1;
        const rankClass = rank === 1 ? 'rank-1' : rank === 2 ? 'rank-2' : rank === 3 ? 'rank-3' : 'rank-other';
        const teamName = player.team_name || 'No Team';
        const gameScore = player[`game_${gameNumber}_score`];
        const scratch = Number(gameScore.scratch_score ?? gameScore.player_score) || 0;
        const hdcp = Number(gameScore.hdcp_applied) || 0;
        const score = Number(gameScore.adjusted_score ?? (scratch + hdcp)) || 0;
        const strikes = gameScore.strikes || 0;
        const spares = gameScore.spares || 0;
        const openFrames = gameScore.open_frames || 0;
        const time = gameScore.created_at ? new Date(gameScore.created_at).toLocaleTimeString() : 'N/A';

        // Calculate pin difference from first place
        const pinDiff = score - firstPlaceScore;
        const pinDiffDisplay = pinDiff === 0 
          ? '<span class="badge bg-success">Leader</span>' 
          : `<span class="text-danger">${pinDiff}</span>`;

        const isCurrentUser = player.user_id === currentUserId;
        const highlightClass = isCurrentUser ? 'table-active' : '';
        const highlightStyle = isCurrentUser ? 'background-color: rgba(13, 110, 253, 0.1); font-weight: 600;' : '';
        
        html += `
          <tr data-player-id="${player.user_id || index}" data-game="${gameNumber}" class="${highlightClass}" style="transition: all 0.3s ease; ${highlightStyle}">
            <td><span class="rank-badge ${rankClass}">${rank}</span></td>
            <td>
              <div class="d-flex align-items-center">
                <img src="${getProfilePictureUrl(player)}" alt="Player" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;" onerror="this.onerror=null; this.src=(typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/assets/images/profile/user-1.jpg';">
                <div>
                  <h6 class="mb-0 ${isCurrentUser ? 'text-primary' : ''}">${player.first_name} ${player.last_name} ${isCurrentUser ? '<i class="ti ti-user-check ms-1"></i>' : ''}</h6>
                  <small class="text-muted">${player.user_role}</small>
                </div>
              </div>
            </td>
            <td>${renderTeamChip(teamName)}</td>
            <td>
              <span class="fw-bold text-success">${score}</span>
              <br><small class="text-muted">Scratch ${scratch} + HDCP ${hdcp}</small>
            </td>
            <td><span class="badge bg-info">${hdcp}</span></td>
            <td>${pinDiffDisplay}</td>
            <td>${strikes}</td>
            <td>${spares}</td>
            <td>${openFrames}</td>
            <td><small class="text-muted">${time}</small></td>
          </tr>
        `;
      });

      // Use requestAnimationFrame to ensure smooth updates
      requestAnimationFrame(() => {
        tbody.innerHTML = html;
        
        // Add a subtle animation to indicate the update
        if (!isFirstLoad) {
          const newRows = tbody.querySelectorAll('tr');
          newRows.forEach((row, index) => {
            row.style.opacity = '0';
            row.style.transform = 'translateY(10px)';
            setTimeout(() => {
              row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
              row.style.opacity = '1';
              row.style.transform = 'translateY(0)';
            }, index * 50);
          });
        }
      });
    }

    // Update overall team rankings table
    function updateOverallTeamTable() {
      const tbody = document.getElementById('overallTeamTableBody');
      if (!currentData || currentData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">No team data available</td></tr>';
        return;
      }

      // Store current table structure to prevent layout shifts
      const currentRows = tbody.querySelectorAll('tr');
      const isFirstLoad = currentRows.length === 0 || (currentRows.length === 1 && currentRows[0].querySelector('.loading-spinner'));

      // Group players by team
      const teamStats = {};
      currentData.forEach(player => {
        const teamName = player.team_name || 'No Team';
        
        if (!teamStats[teamName]) {
          teamStats[teamName] = {
            teamName: teamName,
            totalScore: 0,
            hdcpApplied: currentTeamHdcpTotals[teamName] || 0,
            totalGames: 0,
            players: [],
            totalStrikes: 0,
            totalSpares: 0,
            bestPlayer: null,
            bestScore: 0
          };
        }
        
        teamStats[teamName].totalScore += Number(player.total_score) || 0;
        teamStats[teamName].totalGames += Number(player.games_played) || 0;
        teamStats[teamName].totalStrikes += Number(player.total_strikes) || 0;
        teamStats[teamName].totalSpares += Number(player.total_spares) || 0;
        teamStats[teamName].players.push(player);
        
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
        const avgPerPlayer = team.players.length > 0 ? (adjustedTotal / team.players.length).toFixed(1) : 0;

        const logoUrl = currentTeamLogos[team.teamName] || null;
        const logoTileHtml = logoUrl
          ? `<div class="team-logo-tile"><img src="${logoUrl}" alt="${team.teamName}"></div>`
          : `<div class="team-logo-fallback">${getTeamInitials(team.teamName)}</div>`;
        const teamCellHtml = `
          <div class="team-identity">
            ${logoTileHtml}
            <div>
              <div class="team-name-title">${team.teamName}</div>
              <div class="team-name-meta">${team.players.length} ${team.players.length === 1 ? 'player' : 'players'}</div>
            </div>
          </div>
        `;

        html += `
          <tr data-team-name="${team.teamName}" style="transition: all 0.3s ease;">
            <td><span class="rank-badge ${rankClass}">${rank}</span></td>
            <td>${teamCellHtml}</td>
            <td>
              <span class="fw-bold text-success fs-5">${adjustedTotal}</span>
              <br><small class="text-muted">Scratch ${team.totalScore} + HDCP ${team.hdcpApplied}</small>
            </td>
            <td><span class="badge bg-info">${team.hdcpApplied}</span></td>
            <td><span class="fw-bold text-info">${avgPerPlayer}</span></td>
            <td><span class="badge bg-secondary">${team.players.length}</span></td>
            <td>${team.totalGames}</td>
            <td><span class="text-primary">${team.bestPlayer || 'N/A'}</span></td>
            <td><span class="text-warning fw-bold">${team.bestScore}</span></td>
            <td><span class="text-danger">${team.totalStrikes}</span></td>
            <td><span class="text-info">${team.totalSpares}</span></td>
          </tr>
        `;
      });

      // Use requestAnimationFrame to ensure smooth updates
      requestAnimationFrame(() => {
        tbody.innerHTML = html;
        
        // Add a subtle animation to indicate the update
        if (!isFirstLoad) {
          const newRows = tbody.querySelectorAll('tr');
          newRows.forEach((row, index) => {
            row.style.opacity = '0';
            row.style.transform = 'translateY(10px)';
            setTimeout(() => {
              row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
              row.style.opacity = '1';
              row.style.transform = 'translateY(0)';
            }, index * 50);
          });
        }
      });
    }

    // Update all tables
    function updateAllTables() {
      updateOverallTable();
      updateOverallTeamTable();
      updateGameTable(1);
      updateGameTable(2);
      updateGameTable(3);
      updateGameTable(4);
      updateGameTable(5);
    }

    // Date filter functionality
    document.getElementById('dateFilter').addEventListener('change', function() {
      const selectedDate = this.value;
      const selectedOpt = this.options[this.selectedIndex];
      const sid = selectedOpt ? selectedOpt.getAttribute('data-session-id') : null;
      loadData(selectedDate, sid ? Number(sid) : null);
    });

    // Refresh table functionality
    function refreshTable() {
      const refreshBtn = document.querySelector('button[onclick="refreshTable()"]');
      const icon = refreshBtn.querySelector('i');
      
      // Add spinning animation
      icon.classList.add('ti-spin');
      
      // Reload data
      loadData(currentDateFilter, currentSessionId).finally(() => {
        icon.classList.remove('ti-spin');
      });
    }

    // Tab switching with data loading
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
      tab.addEventListener('shown.bs.tab', function(e) {
        const targetId = e.target.getAttribute('data-bs-target');
        console.log('Switched to tab:', targetId);
        
        // Update the specific table if needed
        if (targetId.startsWith('#game')) {
          const gameNumber = targetId.replace('#game', '');
          updateGameTable(gameNumber);
        } else if (targetId === '#overall-team') {
          updateOverallTeamTable();
        }
      });
    });

    // Notification function
    function showNotification(message, type = 'info') {
      const alertType = type === 'error' ? 'danger' : type;
      // Create notification element
      const notification = document.createElement('div');
      notification.className = `alert alert-${alertType} alert-dismissible fade show position-fixed`;
      notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
      notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      `;
      
      document.body.appendChild(notification);
      
      // Auto remove after 3 seconds
      setTimeout(() => {
        if (notification.parentNode) {
          notification.remove();
        }
      }, 3000);
    }

    // Load data on page load
    document.addEventListener('DOMContentLoaded', function() {
      const dateFilter = document.getElementById('dateFilter');
      const selectedDate = dateFilter ? dateFilter.value : 'today';
      const selectedOpt = dateFilter ? dateFilter.options[dateFilter.selectedIndex] : null;
      const sid = selectedOpt ? selectedOpt.getAttribute('data-session-id') : null;
      loadData(selectedDate, sid ? Number(sid) : null);
    });

    // Auto-refresh every 30 seconds
    setInterval(() => {
      if (!document.hidden) {
        loadData(currentDateFilter, currentSessionId);
      }
    }, 30000);
  </script>
</body>

</html>
