<?php
require_once 'includes/auth.php';
require_once 'includes/session-management.php';

// Require admin access
requireAdmin();

// Get current user info
$currentUser = getCurrentUser();

// Get active session and all sessions
$activeSession = getActiveSession();
$allSessions = getAllGameSessions();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'create_session':
            $sessionData = [
                'session_name' => $_POST['session_name'] ?? 'New Session',
                'session_date' => $_POST['session_date'] ?? date('Y-m-d'),
                'session_time' => $_POST['session_time'] ?? '21:00',
                'game_mode' => $_POST['game_mode'] ?? 'Solo',
                'max_players' => $_POST['max_players'] ?? 10,
                'created_by' => $currentUser['user_id'],
                'notes' => $_POST['notes'] ?? '',
                'lanes_count' => $_POST['lanes_count'] ?? 8,
                'players_per_lane' => $_POST['players_per_lane'] ?? 4,
                'lane_selection_open' => $_POST['lane_selection_open'] ?? 1,
                'lane_selection_mode' => $_POST['lane_selection_mode'] ?? null,
                'assignment_locked' => $_POST['assignment_locked'] ?? 0,
                'available_lanes' => $_POST['available_lanes'] ?? null
            ];
            
            $sessionId = createGameSession($sessionData);
            if ($sessionId) {
                echo json_encode(['success' => true, 'session_id' => $sessionId, 'message' => 'Session created successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create session']);
            }
            exit;
            
        case 'start_session':
            $sessionId = $_POST['session_id'] ?? null;
            if ($sessionId && startSession($sessionId)) {
                echo json_encode(['success' => true, 'message' => 'Session started successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to start session']);
            }
            exit;
            
        case 'end_session':
            $sessionId = $_POST['session_id'] ?? null;
            if ($sessionId && endSession($sessionId)) {
                echo json_encode(['success' => true, 'message' => 'Session ended successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to end session']);
            }
            exit;
            
        case 'get_session':
            $sessionId = $_POST['session_id'] ?? null;
            if (!$sessionId) {
                echo json_encode(['success' => false, 'message' => 'Session ID is required']);
                exit;
            }
            
            $session = getSessionById($sessionId);
            if ($session) {
                echo json_encode(['success' => true, 'session' => $session]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Session not found']);
            }
            exit;
            
        case 'update_session':
            $sessionId = $_POST['session_id'] ?? null;
            if (!$sessionId) {
                echo json_encode(['success' => false, 'message' => 'Session ID is required']);
                exit;
            }
            
            $updateData = [
                'session_name' => $_POST['session_name'] ?? '',
                'session_date' => $_POST['session_date'] ?? '',
                'session_time' => $_POST['session_time'] ?? '',
                'game_mode' => $_POST['game_mode'] ?? 'Solo',
                'max_players' => $_POST['max_players'] ?? 10,
                'status' => $_POST['status'] ?? 'Scheduled',
                'notes' => $_POST['notes'] ?? '',
                'lanes_count' => $_POST['lanes_count'] ?? 8,
                'players_per_lane' => $_POST['players_per_lane'] ?? 4,
                'lane_selection_open' => $_POST['lane_selection_open'] ?? 1,
                'lane_selection_mode' => $_POST['lane_selection_mode'] ?? null,
                'assignment_locked' => $_POST['assignment_locked'] ?? 0,
                'available_lanes' => $_POST['available_lanes'] ?? null
            ];
            
            if (updateGameSession($sessionId, $updateData)) {
                echo json_encode(['success' => true, 'message' => 'Session updated successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update session']);
            }
            exit;
            
        case 'delete_session':
            $sessionId = $_POST['session_id'] ?? null;
            $deleteType = $_POST['delete_type'] ?? 'soft'; // 'soft' or 'hard'
            
            if (!$sessionId) {
                echo json_encode(['success' => false, 'message' => 'Session ID is required']);
                exit;
            }
            
            if ($deleteType === 'hard') {
                // Hard delete - removes all data permanently
                if (deleteGameSession($sessionId)) {
                    echo json_encode(['success' => true, 'message' => 'Session and all data deleted permanently!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to delete session']);
                }
            } else {
                // Soft delete - marks as deleted but keeps data
                if (softDeleteGameSession($sessionId)) {
                    echo json_encode(['success' => true, 'message' => 'Session marked as deleted!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to delete session']);
                }
            }
            exit;
    }
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Weekly Game Session Management - VIPERS VENOMS Bowling System</title>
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
    .stats-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
    .team-card {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: white;
    }
    .player-card {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      color: white;
    }
    .admin-badge {
      background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
      color: #333;
    }
    
    /* Mobile Responsiveness */
    @media (max-width: 768px) {
      .container-fluid {
        padding-left: 8px;
        padding-right: 8px;
      }
      
      .body-wrapper-inner {
        padding-top: 10px;
      }
      
      /* Page header adjustments */
      .page-title-box {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 5px;
        margin-bottom: 0.5rem;
      }
      
      .breadcrumb {
        margin-bottom: 0 !important;
        font-size: 0.8rem;
        padding: 0.25rem 0;
      }
      
      /* Reduce row margins */
      .row {
        margin-bottom: 0.75rem !important;
      }
      
      /* Session banner mobile */
    .session-banner {
        margin-bottom: 0.75rem !important;
      }
      
      .session-banner .card-body {
        padding: 0.75rem !important;
      }
      
      .session-banner .d-flex {
        flex-direction: column;
        gap: 10px;
        text-align: center;
      }
      
      .session-banner .btn-group {
        width: 100%;
        justify-content: center;
      }
      
      .session-banner h4 {
        font-size: 1.1rem;
        margin-bottom: 0.25rem;
      }
      
      /* Stats cards mobile */
      .col-lg-3.col-md-6 {
        margin-bottom: 0.5rem !important;
      }
      
      .stats-card .card-body,
      .team-card .card-body,
      .player-card .card-body {
        padding: 0.75rem;
        text-align: center;
      }
      
      .stats-card h3,
      .team-card h3,
      .player-card h3 {
        font-size: 1.25rem;
        margin-bottom: 0.25rem;
      }
      
      .stats-card h6,
      .team-card h6,
      .player-card h6 {
        font-size: 0.8rem;
        margin-bottom: 0.25rem;
      }
      
      .stats-card small,
      .team-card small,
      .player-card small {
        font-size: 0.7rem;
      }
      
      /* Main card header mobile */
      .card-title {
        font-size: 1rem;
        margin-bottom: 0.25rem;
      }
      
      .card .d-flex.justify-content-between {
        flex-direction: column;
        gap: 10px;
        text-align: center;
      }
      
      .card-body {
        padding: 0.75rem;
      }
      
      /* Button groups mobile */
      .btn-group {
        width: 100%;
        flex-wrap: wrap;
        gap: 5px;
      }
      
      .btn-group .btn {
        flex: 1;
        min-width: auto;
        font-size: 0.875rem;
        padding: 0.5rem 0.75rem;
        margin: 0;
      }
      
      /* Table mobile improvements */
      .table-responsive {
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        margin: 0 -10px;
        padding: 0 10px;
      }
      
      .table {
        margin-bottom: 0;
        font-size: 0.875rem;
    }
    
    .table th {
        border-top: none;
        font-size: 0.8rem;
        padding: 0.75rem 0.5rem;
        white-space: nowrap;
        text-align: center;
      }
      
      .table td {
        padding: 0.75rem 0.5rem;
        vertical-align: middle;
      text-align: center;
      }
      
      /* Action buttons in table */
      .table .btn {
        padding: 0.375rem 0.5rem;
        font-size: 0.8rem;
        margin: 0.1rem;
      }
      
      .table .d-flex.gap-1 {
        gap: 0.25rem !important;
        flex-wrap: wrap;
        justify-content: center;
        align-items: center;
      }
      
      /* Badge adjustments */
      .badge {
        font-size: 0.75rem;
        padding: 0.25em 0.5em;
      }
      
      /* Modal mobile */
      .modal-dialog {
        margin: 0.5rem;
        max-width: calc(100% - 1rem);
      }
      
      .modal-body .row {
        margin: 0;
      }
      
      .modal-body .col-md-6 {
        padding: 0 0.5rem;
      margin-bottom: 1rem;
      }
      
      /* Form controls mobile */
      .form-control,
      .form-select {
        font-size: 1rem;
        padding: 0.75rem;
      }
      
      .form-label {
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        font-weight: 600;
      }
      
      /* Alert mobile */
      .alert {
        padding: 0.75rem;
        font-size: 0.875rem;
        margin: 0 -8px 0.75rem -8px;
      }
      
      /* Reduce overall spacing */
      .mb-4 {
        margin-bottom: 0.75rem !important;
      }
      
      .p-4 {
        padding: 0.75rem !important;
      }
      
      /* Compact table */
      .table-responsive {
        margin-top: 0.5rem;
      }
    }
    
    /* Small mobile screens */
    @media (max-width: 576px) {
      .container-fluid {
        padding-left: 5px;
        padding-right: 5px;
      }
      
      .body-wrapper-inner {
        padding-top: 5px;
      }
      
      .row {
        margin-bottom: 0.5rem !important;
      }
      
      .col-lg-3.col-md-6 {
        margin-bottom: 0.25rem !important;
      }
      
      /* Hide some table columns on very small screens */
      .table th:nth-child(3), /* Mode column */
      .table td:nth-child(3) {
        display: none;
      }
      
      .table th:nth-child(4), /* Players column */
      .table td:nth-child(4) {
        font-size: 0.75rem;
        padding: 0.5rem 0.25rem;
      }
      
      /* Smaller action buttons */
      .table .btn {
        padding: 0.25rem 0.4rem;
        font-size: 0.75rem;
        min-width: 32px;
        height: 32px;
      }
      
      .btn .ti {
        font-size: 1rem;
      }
      
      /* Stats cards smaller text */
      .stats-card h6,
      .team-card h6,
      .player-card h6 {
        font-size: 0.8rem;
      }
      
      .stats-card small,
      .team-card small,
      .player-card small {
        font-size: 0.7rem;
      }
      
      .stats-card h3,
      .team-card h3,
      .player-card h3 {
        font-size: 1.25rem;
      }
      
      /* Modal adjustments for small screens */
      .modal-body .col-md-6 {
        padding: 0 0.25rem;
        margin-bottom: 0.75rem;
      }
      
      .modal-header .modal-title {
        font-size: 1rem;
      }
      
      .modal-footer .btn {
        font-size: 0.875rem;
        padding: 0.5rem 1rem;
      }
    }
    
    /* Tablet adjustments */
    @media (min-width: 769px) and (max-width: 992px) {
      .table th,
      .table td {
        padding: 0.75rem 0.5rem;
        font-size: 0.9rem;
      }
      
      .btn {
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
      }
      
      .stats-card .card-body,
      .team-card .card-body,
      .player-card .card-body {
        padding: 1.25rem;
      }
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
                  <li class="breadcrumb-item active">Session Management</li>
                </ol>
              </div>
            </div>
          </div>
        </div>

        <!-- Active Session Banner -->
        <?php if ($activeSession): ?>
        <div class="row mb-4">
          <div class="col-12">
            <div class="card session-banner text-white">
              <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                  <div class="d-flex align-items-center">
                    <div class="me-3">
                      <i class="ti ti-calendar-event fs-1"></i>
                    </div>
                    <div>
                      <h4 class="mb-1 fw-bold">Active Session: <?php echo htmlspecialchars($activeSession['session_name']); ?></h4>
                      <div class="d-flex align-items-center gap-4">
                        <div class="d-flex align-items-center">
                          <i class="ti ti-calendar me-2"></i>
                          <span><?php echo date('l, M j, Y', strtotime($activeSession['session_date'])); ?></span>
                        </div>
                        <div class="d-flex align-items-center">
                          <i class="ti ti-clock me-2"></i>
                          <span><?php echo date('g:i A', strtotime($activeSession['session_time'])); ?></span>
                        </div>
                        <div class="d-flex align-items-center">
                          <i class="ti ti-user me-2"></i>
                          <span><?php echo ucfirst($activeSession['game_mode']); ?></span>
                        </div>
                        <div class="d-flex align-items-center">
                          <i class="ti ti-users me-2"></i>
                          <span><?php echo $activeSession['participant_count']; ?>/<?php echo $activeSession['max_players']; ?> registered</span>
                        </div>
                        <div class="d-flex align-items-center">
                          <i class="ti ti-trophy me-2"></i>
                          <span><?php echo $activeSession['players_played']; ?> played today</span>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="d-flex gap-2">
                    <?php
                    $activeMonitoringUrl = match($activeSession['game_mode'] ?? 'Solo') {
                      'Team' => 'admin-score-monitoring-team.php',
                      'Doubles' => 'admin-score-monitoring-doubles.php',
                      default => 'admin-score-monitoring-solo.php'
                    };
                    ?>
                    <a href="<?php echo $activeMonitoringUrl; ?>?session=<?php echo (int)$activeSession['session_id']; ?>" class="btn btn-warning action-btn">
                      <i class="ti ti-edit me-2"></i>Enter Scores
                    </a>
                    <button class="btn btn-info action-btn" onclick="resetSessionTimer(<?php echo $activeSession['session_id']; ?>)">
                      <i class="ti ti-clock me-2"></i>Reset Timer
                    </button>
                    <button class="btn btn-danger action-btn" onclick="endSession(<?php echo $activeSession['session_id']; ?>)">
                      <i class="ti ti-square me-2"></i>End Session
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <!-- Lane Configuration for Active Session -->
        <div class="row mb-4">
          <div class="col-12">
            <div class="card admin-card">
              <div class="card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                  <div>
                    <h5 class="card-title fw-semibold mb-1">Lane Configuration</h5>
                    <small class="text-muted">Configure lanes and capacity for this session</small>
                  </div>
                  <div class="btn-group">
                    <button class="btn btn-outline-primary btn-sm" onclick="saveLaneConfig(<?php echo $activeSession['session_id']; ?>)">
                      <i class="ti ti-device-floppy me-1"></i>Save
                    </button>
                    <button class="btn btn-outline-secondary btn-sm" onclick="autoAssignRemaining(<?php echo $activeSession['session_id']; ?>)">
                      <i class="ti ti-arrows-random me-1"></i>Auto-assign remaining
                    </button>
                    <button class="btn btn-outline-danger btn-sm" onclick="lockAssignment(<?php echo $activeSession['session_id']; ?>, 1)">
                      <i class="ti ti-lock me-1"></i>Lock
                    </button>
                    <button class="btn btn-outline-success btn-sm" onclick="lockAssignment(<?php echo $activeSession['session_id']; ?>, 0)">
                      <i class="ti ti-lock-open me-1"></i>Unlock
                    </button>
                  </div>
                </div>
                <div class="row g-3">
                  <div class="col-md-3">
                    <label class="form-label">Total Lanes</label>
                    <input type="number" min="1" max="24" step="1" class="form-control" id="lanesCountInput"
                      value="<?php echo isset($activeSession['lanes_count']) ? (int)$activeSession['lanes_count'] : 8; ?>">
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Players per Lane</label>
                    <input type="number" min="1" max="6" step="1" class="form-control" id="playersPerLaneInput"
                      value="<?php echo isset($activeSession['players_per_lane']) ? (int)$activeSession['players_per_lane'] : 4; ?>">
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Lane Selection</label>
                    <select id="laneSelectionOpenInput" class="form-select">
                      <?php $selOpen = isset($activeSession['lane_selection_open']) ? (int)$activeSession['lane_selection_open'] : 1; ?>
                      <option value="1" <?php echo $selOpen ? 'selected' : ''; ?>>Open (players can choose)</option>
                      <option value="0" <?php echo !$selOpen ? 'selected' : ''; ?>>Closed</option>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Assignment Status</label>
                    <div class="form-control bg-light">
                      <?php $locked = isset($activeSession['assignment_locked']) ? (int)$activeSession['assignment_locked'] : 0; ?>
                      <span class="badge <?php echo $locked ? 'bg-danger' : 'bg-success'; ?>">
                        <?php echo $locked ? 'Locked' : 'Unlocked'; ?>
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php else: ?>
        <div class="row mb-4">
          <div class="col-12">
            <div class="alert alert-info">
              <i class="ti ti-info-circle me-2"></i>
              <strong>No Active Session</strong> - Create a new session to start managing games and scores.
            </div>
          </div>
        </div>
        <?php endif; ?>

          <!-- Session Statistics Overview -->
          <div class="row">
            <div class="col-lg-3 col-md-6 mb-4">
              <div class="card admin-card stats-card">
              <div class="card-body">
                <div class="d-flex align-items-center">
                  <div class="flex-grow-1">
                      <h6 class="card-title text-white-50 mb-1">Total Sessions</h6>
                      <h3 class="mb-0 text-white"><?php echo count($allSessions); ?></h3>
                      <small class="text-white-50">All time</small>
                  </div>
                  <div class="ms-3">
                      <i class="ti ti-calendar-event fs-1 text-white-50"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
            <div class="col-lg-3 col-md-6 mb-4">
              <div class="card admin-card team-card">
              <div class="card-body">
                <div class="d-flex align-items-center">
                  <div class="flex-grow-1">
                      <h6 class="card-title text-white-50 mb-1">Active Sessions</h6>
                      <h3 class="mb-0 text-white"><?php echo count(array_filter($allSessions, fn($s) => $s['status'] === 'Active')); ?></h3>
                      <small class="text-white-50">Currently running</small>
                  </div>
                  <div class="ms-3">
                      <i class="ti ti-play-circle fs-1 text-white-50"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
            <div class="col-lg-3 col-md-6 mb-4">
              <div class="card admin-card player-card">
              <div class="card-body">
                <div class="d-flex align-items-center">
                  <div class="flex-grow-1">
                      <h6 class="card-title text-white-50 mb-1">Completed Sessions</h6>
                      <h3 class="mb-0 text-white"><?php echo count(array_filter($allSessions, fn($s) => $s['status'] === 'Completed')); ?></h3>
                      <small class="text-white-50">Finished sessions</small>
                  </div>
                  <div class="ms-3">
                      <i class="ti ti-check-circle fs-1 text-white-50"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
            <div class="col-lg-3 col-md-6 mb-4">
              <div class="card admin-card player-card">
              <div class="card-body">
                <div class="d-flex align-items-center">
                  <div class="flex-grow-1">
                      <h6 class="card-title text-white-50 mb-1">Total Participants</h6>
                      <h3 class="mb-0 text-white"><?php echo array_sum(array_column($allSessions, 'participant_count')); ?></h3>
                      <small class="text-white-50">All participants</small>
                  </div>
                  <div class="ms-3">
                      <i class="ti ti-users fs-1 text-white-50"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

          <!-- Main Content Row -->
          <div class="row">
            <!-- Session Management -->
            <div class="col-lg-12">
              <div class="card admin-card">
                <div class="card-body">
                  <div class="d-flex align-items-center justify-content-between mb-4">
                    <div>
                      <h5 class="card-title fw-semibold mb-1">Session Management</h5>
                      <span class="fw-normal text-muted">Create and manage bowling sessions with participant selection</span>
                </div>
                  <div class="d-flex gap-2">
                      <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#createSessionModal">
                        <i class="ti ti-plus me-1"></i>Create New Session
                    </button>
                      <button class="btn btn-primary btn-sm" onclick="refreshData()">
                        <i class="ti ti-refresh"></i>
                    </button>
                  </div>
                </div>
                  
                  <?php if ($activeSession): ?>
                    <!-- Active Session -->
                    <div class="alert alert-success d-flex align-items-center mb-4">
                      <i class="ti ti-play-circle me-2 fs-4"></i>
                      <div class="flex-grow-1">
                        <strong>Active Session:</strong> <?php echo htmlspecialchars($activeSession['session_name']); ?>
                        <br>
                        <small>
                          📅 <?php echo date('l, M j, Y', strtotime($activeSession['session_date'])); ?> 
                          ⏰ <?php echo date('g:i A', strtotime($activeSession['session_time'])); ?> 
                          🎳 <?php echo $activeSession['game_mode']; ?> 
                          👥 <?php echo $activeSession['participant_count']; ?>/<?php echo $activeSession['max_players']; ?> registered
                          🏆 <?php echo $activeSession['players_played']; ?> played today
                        </small>
              </div>
                      <div class="ms-3">
                        <a href="<?php echo $activeMonitoringUrl; ?>?session=<?php echo (int)$activeSession['session_id']; ?>" class="btn btn-warning btn-sm me-2">
                          <i class="ti ti-edit me-1"></i>Enter Scores
                        </a>
                        <button class="btn btn-danger btn-sm" onclick="endSession(<?php echo $activeSession['session_id']; ?>)">
                          <i class="ti ti-stop me-1"></i>End Session
                        </button>
            </div>
          </div>
                  <?php else: ?>
                    <!-- No Active Session -->
                    <div class="alert alert-info d-flex align-items-center mb-4">
                      <i class="ti ti-info-circle me-2 fs-4"></i>
                      <div class="flex-grow-1">
                        <strong>No Active Session</strong>
                        <br>
                        <small>Create a new session to start managing solo games</small>
        </div>
              </div>
                  <?php endif; ?>

                  <!-- Recent Sessions -->
                <div class="table-responsive">
                    <table class="table table-hover" id="sessionsTable">
                    <thead>
                      <tr>
                          <th style="min-width: 120px;">Session Name</th>
                          <th style="min-width: 100px;">Date & Time</th>
                          <th style="min-width: 70px;">Mode</th>
                          <th style="min-width: 80px;">Players</th>
                          <th style="min-width: 80px;">Status</th>
                          <th style="min-width: 120px;">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($allSessions, 0, 10) as $session): ?>
                          <tr>
                            <td>
                              <strong><?php echo htmlspecialchars($session['session_name']); ?></strong>
                              <?php if ($session['notes']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($session['notes']); ?></small>
                              <?php endif; ?>
                        </td>
                        <td>
                              <?php echo date('M j, Y', strtotime($session['session_date'])); ?><br>
                            <small class="text-muted"><?php echo date('g:i A', strtotime($session['session_time'])); ?></small>
                        </td>
                            <td><span class="badge bg-primary"><?php echo $session['game_mode']; ?></span></td>
                            <td>
                              <?php echo $session['participant_count']; ?>/<?php echo $session['max_players']; ?> registered
                              <br><small class="text-success"><?php echo $session['players_played'] ?? 0; ?> played</small>
                        </td>
                        <td>
                          <?php
                          $statusClass = match($session['status']) {
                                'Scheduled' => 'bg-secondary',
                              'Active' => 'bg-success',
                                'Paused' => 'bg-warning',
                              'Completed' => 'bg-info',
                                'Cancelled' => 'bg-danger',
                              default => 'bg-secondary'
                          };
                          ?>
                              <span class="badge <?php echo $statusClass; ?>"><?php echo $session['status']; ?></span>
                        </td>
                        <td>
                          <div class="d-flex gap-1">
                            <button class="btn btn-outline-success btn-sm" onclick="manageHandicap(<?php echo $session['session_id']; ?>)" title="Configure and approve HDCP">
                              <i class="ti ti-bowling"></i> HDCP
                            </button>
                            <button class="btn btn-outline-primary btn-sm" onclick="openLaneSetupModal(<?php echo (int)$session['session_id']; ?>)" title="Configure Lane Mode, Team Representatives &amp; Pre-Vote Lane Targets">
                              <i class="ti ti-target"></i> Lanes
                            </button>
                            <?php if ($session['status'] === 'Scheduled'): ?>
                                  <a href="select-participants.php?session_id=<?php echo $session['session_id']; ?>" class="btn btn-primary btn-sm" title="Select Participants">
                                    <i class="ti ti-users"></i>
                                  </a>
                                  <button class="btn btn-success btn-sm" onclick="startSession(<?php echo $session['session_id']; ?>)" title="Start Session">
                                    <i class="ti ti-player-play"></i>
                            </button>
                                  <button class="btn btn-info btn-sm" onclick="editSession(<?php echo $session['session_id']; ?>)" title="Edit Session">
                                    <i class="ti ti-edit"></i>
                                  </button>
                                <?php elseif ($session['status'] === 'Active'): ?>
                                  <?php
                                  $rowScoreUrl = match($session['game_mode'] ?? 'Solo') {
                                    'Team' => 'admin-score-monitoring-team.php',
                                    'Doubles' => 'admin-score-monitoring-doubles.php',
                                    default => 'admin-score-monitoring-solo.php'
                                  };
                                  ?>
                                  <a href="<?php echo $rowScoreUrl; ?>?session=<?php echo (int)$session['session_id']; ?>" class="btn btn-warning btn-sm" title="Enter Scores">
                              <i class="ti ti-edit"></i>
                            </a>
                                  <a href="select-participants.php?session_id=<?php echo $session['session_id']; ?>" class="btn btn-primary btn-sm" title="Manage Participants">
                                    <i class="ti ti-users"></i>
                                  </a>
                                  <button class="btn btn-danger btn-sm" onclick="endSession(<?php echo $session['session_id']; ?>)" title="End Session">
                                    <i class="ti ti-player-stop"></i>
                            </button>
                                <?php elseif ($session['status'] === 'Completed'): ?>
                                  <?php
                                  $rowViewUrl = match($session['game_mode'] ?? 'Solo') {
                                    'Team' => 'admin-score-monitoring-team.php',
                                    'Doubles' => 'admin-score-monitoring-doubles.php',
                                    default => 'admin-score-monitoring-solo.php'
                                  };
                                  ?>
                                  <a href="<?php echo $rowViewUrl; ?>?session=<?php echo (int)$session['session_id']; ?>" class="btn btn-info btn-sm" title="View Scores">
                              <i class="ti ti-chart-bar"></i>
                            </a>
                                  <button type="button" class="btn btn-warning btn-sm" onclick="openHallOfFameModal(<?php echo $session['session_id']; ?>, '<?php echo htmlspecialchars($session['session_name'], ENT_QUOTES); ?>')" title="Venoms Champion's Legacy">
                                    <i class="ti ti-trophy"></i>
                                  </button>
                                  <button class="btn btn-secondary btn-sm" onclick="editSession(<?php echo $session['session_id']; ?>)" title="Edit Session">
                                    <i class="ti ti-edit"></i>
                                  </button>
                            <?php endif; ?>
                            
                                <button class="btn btn-outline-danger btn-sm" onclick="deleteSession(<?php echo $session['session_id']; ?>, '<?php echo htmlspecialchars($session['session_name']); ?>')" title="Delete Session">
                              <i class="ti ti-trash"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                      <?php endforeach; ?>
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

  <!-- Create Session Modal -->
  <div class="modal fade" id="createSessionModal" tabindex="-1" aria-labelledby="createSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="createSessionModalLabel">Create New Session</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="createSessionForm">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="sessionName" class="form-label">Session Name</label>
                  <input type="text" class="form-control" id="sessionName" name="session_name" 
                         placeholder="Enter session name" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="gameMode" class="form-label">Game Mode</label>
                  <select class="form-select" id="gameMode" name="game_mode" required>
                    <option value="Solo">Solo</option>
                    <option value="Doubles">Doubles</option>
                    <option value="Team">Team</option>
                  </select>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="sessionDate" class="form-label">Session Date</label>
                  <input type="date" class="form-control" id="sessionDate" name="session_date" 
                         value="<?php echo date('Y-m-d'); ?>" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="sessionTime" class="form-label">Session Time</label>
                  <input type="time" class="form-control" id="sessionTime" name="session_time" 
                         value="21:00" required>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="maxPlayers" class="form-label">Max Players</label>
                  <input type="number" class="form-control" id="maxPlayers" name="max_players" 
                         value="10" min="1" max="50" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="sessionNotes" class="form-label">Notes (Optional)</label>
                  <input type="text" class="form-control" id="sessionNotes" name="notes" 
                         placeholder="Additional notes...">
                </div>
              </div>
            </div>
            
            <!-- Lane Configuration Section -->
            <div class="row">
              <div class="col-12">
                <div class="mb-3">
                  <h6 class="fw-bold text-primary mb-3">
                    <i class="ti ti-target me-2"></i>Lane Configuration
                  </h6>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="lanesCount" class="form-label">Total Lanes</label>
                  <input type="number" class="form-control" id="lanesCount" name="lanes_count" 
                         min="1" max="24" value="8" required>
                  <small class="form-text text-muted">Number of bowling lanes available</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="playersPerLane" class="form-label">Players per Lane</label>
                  <input type="number" class="form-control" id="playersPerLane" name="players_per_lane" 
                         min="1" max="6" value="4" required>
                  <small class="form-text text-muted">Maximum players that can be assigned to each lane</small>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-12">
                <div class="mb-3">
                  <label for="availableLanes" class="form-label">Specific Lane Numbers (Optional)</label>
                  <input type="text" class="form-control" id="availableLanes" name="available_lanes" 
                         placeholder="e.g., 7,8,9 or leave empty for sequential lanes">
                  <small class="form-text text-muted">
                    Enter specific lane numbers separated by commas (e.g., 7,8,9 for lanes 7, 8, and 9). 
                    Leave empty to use sequential lanes starting from 1.
                  </small>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="laneSelectionMode" class="form-label">Lane Selection</label>
                  <select class="form-select" id="laneSelectionMode" name="lane_selection_mode">
                    <option value="player_spin">Player Spin Wheel (players spin themselves)</option>
                    <option value="admin_auto">Admin Auto-Assign (admin assigns lanes)</option>
                    <option value="team_rep_spin">Team Representative Spin (chosen rep spins for team)</option>
                  </select>
                  <small class="form-text text-muted">Choose how lanes are assigned for this session</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="assignmentLocked" class="form-label">Assignment Status</label>
                  <select class="form-select" id="assignmentLocked" name="assignment_locked">
                    <option value="0">Unlocked (can modify)</option>
                    <option value="1">Locked (final assignments)</option>
                  </select>
                  <small class="form-text text-muted">Lock prevents further lane changes</small>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Next: Select Participants →</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Session Modal -->
  <div class="modal fade" id="editSessionModal" tabindex="-1" aria-labelledby="editSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="editSessionModalLabel">Edit Session</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="editSessionForm">
          <input type="hidden" id="editSessionId" name="session_id">
          <div class="modal-body">
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editSessionName" class="form-label">Session Name</label>
                  <input type="text" class="form-control" id="editSessionName" name="session_name" 
                         placeholder="Enter session name" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editGameMode" class="form-label">Game Mode</label>
                  <select class="form-select" id="editGameMode" name="game_mode" required>
                    <option value="Solo">Solo</option>
                    <option value="Doubles">Doubles</option>
                    <option value="Team">Team</option>
                  </select>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editSessionDate" class="form-label">Session Date</label>
                  <input type="date" class="form-control" id="editSessionDate" name="session_date" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editSessionTime" class="form-label">Session Time</label>
                  <input type="time" class="form-control" id="editSessionTime" name="session_time" required>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editMaxPlayers" class="form-label">Max Players</label>
                  <input type="number" class="form-control" id="editMaxPlayers" name="max_players" 
                         min="1" max="50" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editSessionStatus" class="form-label">Session Status</label>
                  <select class="form-select" id="editSessionStatus" name="status" required>
                    <option value="Scheduled">Scheduled</option>
                    <option value="Active">Active</option>
                    <option value="Paused">Paused</option>
                    <option value="Completed">Completed</option>
                    <option value="Cancelled">Cancelled</option>
                  </select>
                  <small class="form-text text-muted">
                    <strong>Tip:</strong> Changing status affects available actions and score entry permissions.
                  </small>
                </div>
              </div>
            </div>
            
            <!-- Lane Configuration Section -->
            <div class="row">
              <div class="col-12">
                <div class="mb-3">
                  <h6 class="fw-bold text-primary mb-3">
                    <i class="ti ti-target me-2"></i>Lane Configuration
                  </h6>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editLanesCount" class="form-label">Total Lanes</label>
                  <input type="number" class="form-control" id="editLanesCount" name="lanes_count" 
                         min="1" max="24" value="8" required>
                  <small class="form-text text-muted">Number of bowling lanes available</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editPlayersPerLane" class="form-label">Players per Lane</label>
                  <input type="number" class="form-control" id="editPlayersPerLane" name="players_per_lane" 
                         min="1" max="6" value="4" required>
                  <small class="form-text text-muted">Maximum players that can be assigned to each lane</small>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-12">
                <div class="mb-3">
                  <label for="editAvailableLanes" class="form-label">Specific Lane Numbers (Optional)</label>
                  <input type="text" class="form-control" id="editAvailableLanes" name="available_lanes" 
                         placeholder="e.g., 7,8,9 or leave empty for sequential lanes">
                  <small class="form-text text-muted">
                    Enter specific lane numbers separated by commas (e.g., 7,8,9 for lanes 7, 8, and 9). 
                    Leave empty to use sequential lanes starting from 1.
                  </small>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editLaneSelectionMode" class="form-label">Lane Selection</label>
                  <select class="form-select" id="editLaneSelectionMode" name="lane_selection_mode">
                    <option value="player_spin">Player Spin Wheel (players spin themselves)</option>
                    <option value="admin_auto">Admin Auto-Assign (admin assigns lanes)</option>
                    <option value="team_rep_spin">Team Representative Spin (chosen rep spins for team)</option>
                  </select>
                  <small class="form-text text-muted">Choose how lanes are assigned for this session</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="mb-3">
                  <label for="editAssignmentLocked" class="form-label">Assignment Status</label>
                  <select class="form-select" id="editAssignmentLocked" name="assignment_locked">
                    <option value="0">Unlocked (can modify)</option>
                    <option value="1">Locked (final assignments)</option>
                  </select>
                  <small class="form-text text-muted">Lock prevents further lane changes</small>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-12">
                <div class="mb-3">
                  <label for="editSessionNotes" class="form-label">Notes (Optional)</label>
                  <input type="text" class="form-control" id="editSessionNotes" name="notes" 
                         placeholder="Additional notes...">
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-success">Update Session</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Delete Session Modal -->
  <div class="modal fade" id="deleteSessionModal" tabindex="-1" aria-labelledby="deleteSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteSessionModalLabel">
            <i class="ti ti-trash me-2 text-danger"></i>
            Delete Session
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-warning">
            <i class="ti ti-alert-triangle me-2"></i>
            <strong>Warning!</strong> This action cannot be undone.
          </div>
          
          <p>You are about to delete the session: <strong id="deleteSessionName"></strong></p>
          
          <div class="mb-3">
            <label for="deleteSessionConfirm" class="form-label">
              Type the session name to confirm deletion:
            </label>
            <input type="text" class="form-control" id="deleteSessionConfirm" 
                   placeholder="Enter session name exactly" 
                   autocomplete="off" 
                   spellcheck="false"
                   style="background-color: white !important; pointer-events: auto !important;">
                  <small class="form-text text-muted">This helps prevent accidental deletions</small>
          </div>
          
          <div class="mb-3">
            <label for="deleteType" class="form-label">Deletion Type:</label>
            <select class="form-select" id="deleteType">
              <option value="soft">Soft Delete (Mark as deleted, keep data)</option>
              <option value="hard">Hard Delete (Permanently remove all data)</option>
            </select>
            <small class="form-text text-muted">
              <strong>Soft Delete:</strong> Hides the session but keeps all data for recovery<br>
              <strong>Hard Delete:</strong> Permanently removes session and all associated scores
            </small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="ti ti-x me-1"></i>Cancel
          </button>
          <button type="button" class="btn btn-danger" id="confirmDeleteBtn" onclick="confirmDeleteSession()" disabled>
            <i class="ti ti-trash me-1"></i>Delete Session
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="hdcpModal" tabindex="-1" aria-labelledby="hdcpModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="hdcpModalLabel">Session HDCP Review</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="hdcpSessionId">
          <div class="alert alert-info" id="hdcpStatusMessage">Configure a past-game evaluation window and review the calculated results.</div>
          <div class="row g-3 align-items-end mb-4">
            <div class="col-md-4">
              <label class="form-label">Evaluation method</label>
              <input type="text" class="form-control" value="Latest 5 completed individual games" readonly>
            </div>
            <div class="col-md-3">
              <label for="hdcpThreshold" class="form-label">Total threshold</label>
              <input type="number" min="0" step="1" class="form-control" id="hdcpThreshold">
            </div>
            <div class="col-md-3">
              <label for="hdcpFreePins" class="form-label">Free pins / game</label>
              <input type="number" min="0" step="1" class="form-control" id="hdcpFreePins">
            </div>
            <div class="col-md-2 d-grid">
              <button type="button" class="btn btn-primary" onclick="saveHdcpConfig()">Save settings</button>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0">Participant/team HDCP review</h6>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-outline-danger btn-sm" id="reopenHdcpButton" onclick="reopenHdcp()" hidden>
                Reopen locked HDCP
              </button>
              <button type="button" class="btn btn-outline-primary btn-sm" onclick="evaluateHdcp()">Evaluate past scores</button>
            </div>
          </div>
          <small class="form-text text-muted d-block mb-2">Each player is evaluated using their latest 5 completed individual games of this game mode across all sessions. Fewer than 5 games uses all available completed games of this mode. A saved non-zero player default is prefilled; otherwise, pins are calculated from the threshold. Review and approve every value before locking.</small>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
              <thead>
                <tr>
                  <th>Unit</th>
                  <th>Past total</th>
                  <th>Threshold</th>
                  <th>Player default</th>
                  <th>HDCP pins / game (editable)</th>
                  <th>Override reason (if changed)</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="hdcpAwardsBody">
                <tr><td colspan="8" class="text-center text-muted">No evaluation results loaded.</td></tr>
              </tbody>
            </table>
          </div>
          <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-outline-success" id="approveAllHdcpButton" onclick="approveAllHdcpAwards()" disabled>
              Approve all
            </button>
            <button type="button" class="btn btn-success" id="lockHdcpButton" onclick="lockHdcp()" disabled>
              Approve all above and lock HDCP
            </button>
          </div>
          <small class="form-text text-muted d-block mt-2">Every award must be approved before locking. Scores cannot be finalized for this session until HDCP is locked. Locked awards cannot be edited in this workflow; make changes before locking.</small>
        </div>
      </div>
    </div>
  </div>

  <!-- Session Hall of Fame Modal -->
  <div class="modal fade" id="hallOfFameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">
            <i class="ti ti-trophy me-2 text-warning"></i>
            Venoms Champion's Legacy: <span id="hofSessionTitle">Session</span>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="hallOfFameForm" enctype="multipart/form-data" onsubmit="saveHallOfFame(event)">
          <div class="modal-body">
            <input type="hidden" id="hofSessionId" name="session_id">
            <div class="row g-3">
              <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold mb-2">1st Place — Champion</div>
                  <input type="text" class="form-control form-control-sm mb-2" id="hofChampionName" name="champion_name" placeholder="Champion name">
                  <input type="file" class="form-control form-control-sm mb-2" name="champion_photo" accept="image/*" onchange="previewHofImage(this, 'hofChampionPreview')">
                  <img id="hofChampionPreview" src="" alt="Champion preview" class="img-fluid rounded border d-none" style="max-height: 140px; object-fit: cover; width: 100%;">
                </div>
              </div>
              <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold mb-2">2nd Place — Runner Up</div>
                  <input type="text" class="form-control form-control-sm mb-2" id="hofRunnerUpName" name="runner_up_name" placeholder="Runner up name">
                  <input type="file" class="form-control form-control-sm mb-2" name="runner_up_photo" accept="image/*" onchange="previewHofImage(this, 'hofRunnerUpPreview')">
                  <img id="hofRunnerUpPreview" src="" alt="Runner up preview" class="img-fluid rounded border d-none" style="max-height: 140px; object-fit: cover; width: 100%;">
                </div>
              </div>
              <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold mb-2">3rd Place — 2nd Runner Up</div>
                  <input type="text" class="form-control form-control-sm mb-2" id="hofSecondRunnerUpName" name="second_runner_up_name" placeholder="2nd runner up name">
                  <input type="file" class="form-control form-control-sm mb-2" name="second_runner_up_photo" accept="image/*" onchange="previewHofImage(this, 'hofSecondRunnerUpPreview')">
                  <img id="hofSecondRunnerUpPreview" src="" alt="2nd runner up preview" class="img-fluid rounded border d-none" style="max-height: 140px; object-fit: cover; width: 100%;">
                </div>
              </div>
              <div class="col-md-6">
                <div class="border rounded p-3 h-100">
                  <div class="fw-semibold mb-2">Group Photo</div>
                  <input type="text" class="form-control form-control-sm mb-2" id="hofGroupCaption" name="group_caption" placeholder="Optional caption">
                  <input type="file" class="form-control form-control-sm mb-2" name="group_photo" accept="image/*" onchange="previewHofImage(this, 'hofGroupPreview')">
                  <img id="hofGroupPreview" src="" alt="Group preview" class="img-fluid rounded border d-none" style="max-height: 140px; object-fit: cover; width: 100%;">
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" id="saveHofBtn">
              <i class="ti ti-device-floppy me-1"></i>Save Venoms Champion's Legacy
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="./assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="./assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="./assets/js/sidebarmenu.js"></script>
  <script src="./assets/js/app.min.js"></script>

  <script>
    function escapeHdcpHtml(value) {
      return String(value ?? '').replace(/[&<>"']/g, function(character) {
        return ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[character]);
      });
    }

    async function hdcpRequest(action, values = {}) {
      const body = new FormData();
      body.append('action', action);
      Object.entries(values).forEach(([key, value]) => body.append(key, value));
      const response = await fetch('ajax/session-management.php', {method: 'POST', body});
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'HDCP request failed.');
      }
      return result;
    }

    async function manageHandicap(sessionId) {
      document.getElementById('hdcpSessionId').value = sessionId;
      document.getElementById('hdcpAwardsBody').innerHTML =
        '<tr><td colspan="8" class="text-center text-muted">Loading…</td></tr>';
      const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('hdcpModal'));
      modal.show();
      try {
        const result = await hdcpRequest('get_hdcp_awards', {session_id: sessionId});
        const session = result.session;
        document.getElementById('hdcpThreshold').value = session.hdcp_threshold_total ?? '';
        document.getElementById('hdcpFreePins').value = session.hdcp_free_pins_per_game ?? '';
        renderHdcpAwards(result.awards, session.hdcp_status);
      } catch (error) {
        document.getElementById('hdcpAwardsBody').innerHTML =
          `<tr><td colspan="8" class="text-danger">${escapeHdcpHtml(error.message)}</td></tr>`;
      }
    }

    function renderHdcpAwards(awards, status) {
      const statusMessage = document.getElementById('hdcpStatusMessage');
      const approveAllButton = document.getElementById('approveAllHdcpButton');
      const lockButton = document.getElementById('lockHdcpButton');
      const reopenButton = document.getElementById('reopenHdcpButton');
      statusMessage.textContent = `HDCP status: ${status}. Each player is evaluated using their latest 5 completed individual games across all sessions. Saved player defaults are prefilled before approval.`;
      lockButton.disabled = status !== 'Approved';
      if (approveAllButton) {
        const hasApprovable = awards.some(a => a.decision !== 'Locked' && status !== 'Locked');
        approveAllButton.disabled = !hasApprovable;
      }
      reopenButton.hidden = status !== 'Locked';
      if (!awards.length) {
        document.getElementById('hdcpAwardsBody').innerHTML =
          '<tr><td colspan="8" class="text-center text-muted">No units found. Select participants or save scores, then evaluate again.</td></tr>';
        return;
      }
      document.getElementById('hdcpAwardsBody').innerHTML = awards.map(award => {
        const unit = `${award.subject_type}: ${award.label || award.subject_key}`;
        const disabled = award.decision === 'Locked' || status === 'Locked' ? 'disabled' : '';
        const actionLabel = award.decision === 'Approved' ? 'Update approval' : 'Approve';
        return `<tr data-handicap-id="${Number(award.handicap_id)}" data-decision="${escapeHdcpHtml(award.decision)}">
          <td>${escapeHdcpHtml(unit)}</td>
          <td>${Number(award.evaluation_total)}</td>
          <td>${Number(award.threshold_total)}</td>
          <td>${award.player_default_hdcp_per_game === null || award.player_default_hdcp_per_game === undefined
            ? '—' : Number(award.player_default_hdcp_per_game)}</td>
          <td><input type="number" min="0" step="1" class="form-control form-control-sm hdcp-pins" value="${Number(award.hdcp_pins_per_game)}" ${disabled}></td>
          <td><input type="text" maxlength="255" class="form-control form-control-sm hdcp-reason" value="${escapeHdcpHtml(award.override_reason || '')}" placeholder="Required if changing pins" ${disabled}></td>
          <td>${escapeHdcpHtml(award.decision)}${Number(award.is_override) ? ' (override)' : ''}</td>
          <td><button type="button" class="btn btn-sm btn-outline-success" ${disabled}
            onclick="approveHdcpAward(${Number(award.handicap_id)}, this)">${actionLabel}</button></td>
        </tr>`;
      }).join('');
    }

    async function refreshHdcpAwards() {
      const sessionId = document.getElementById('hdcpSessionId').value;
      const result = await hdcpRequest('get_hdcp_awards', {session_id: sessionId});
      renderHdcpAwards(result.awards, result.session.hdcp_status);
      return result;
    }

    async function saveHdcpConfig() {
      if (document.querySelector('#hdcpAwardsBody .hdcp-pins')
          && !confirm('Saving these settings will reset the current HDCP awards and approvals. Continue?')) {
        return;
      }
      const values = {
        session_id: document.getElementById('hdcpSessionId').value,
        threshold_total: document.getElementById('hdcpThreshold').value,
        free_pins_per_game: document.getElementById('hdcpFreePins').value
      };
      try {
        const result = await hdcpRequest('save_hdcp_config', values);
        showNotification(result.message, 'success');
        await refreshHdcpAwards();
      } catch (error) {
        showNotification(error.message, 'error');
      }
    }

    async function evaluateHdcp() {
      if (document.querySelector('#hdcpAwardsBody .hdcp-pins')
          && !confirm('Re-evaluating will reset all current approvals. Continue?')) {
        return;
      }
      try {
        const result = await hdcpRequest('evaluate_hdcp', {
          session_id: document.getElementById('hdcpSessionId').value
        });
        showNotification(result.message, 'success');
        await refreshHdcpAwards();
      } catch (error) {
        showNotification(error.message, 'error');
      }
    }

    async function approveHdcpAward(awardId, button) {
      const row = button.closest('tr');
      try {
        const result = await hdcpRequest('approve_hdcp_award', {
          handicap_id: awardId,
          hdcp_pins_per_game: row.querySelector('.hdcp-pins').value,
          override_reason: row.querySelector('.hdcp-reason').value
        });
        showNotification(result.message, 'success');
        await refreshHdcpAwards();
      } catch (error) {
        showNotification(error.message, 'error');
      }
    }

    async function approveAllHdcpAwards() {
      const approveAllButton = document.getElementById('approveAllHdcpButton');
      const rows = Array.from(document.querySelectorAll('#hdcpAwardsBody tr[data-handicap-id]'))
        .filter(row => row.dataset.decision !== 'Locked');
      if (!rows.length) return;

      const originalText = approveAllButton ? approveAllButton.textContent : 'Approve all';
      if (approveAllButton) {
        approveAllButton.disabled = true;
        approveAllButton.textContent = 'Approving...';
      }

      try {
        for (const row of rows) {
          await hdcpRequest('approve_hdcp_award', {
            handicap_id: row.dataset.handicapId,
            hdcp_pins_per_game: row.querySelector('.hdcp-pins').value,
            override_reason: row.querySelector('.hdcp-reason').value
          });
        }
        showNotification(`Approved ${rows.length} HDCP award(s).`, 'success');
        await refreshHdcpAwards();
      } catch (error) {
        showNotification(error.message, 'error');
        await refreshHdcpAwards();
      } finally {
        if (approveAllButton) {
          approveAllButton.textContent = originalText;
        }
      }
    }

    async function lockHdcp() {
      try {
        const result = await hdcpRequest('lock_hdcp', {
          session_id: document.getElementById('hdcpSessionId').value
        });
        showNotification(result.message, 'success');
        await refreshHdcpAwards();
      } catch (error) {
        showNotification(error.message, 'error');
      }
    }

    async function reopenHdcp() {
      if (!confirm('Reopen this locked HDCP? Score finalization will be blocked until all awards are reviewed, approved, and locked again. Existing scores will keep their current HDCP until the new awards are locked.')) {
        return;
      }
      try {
        const result = await hdcpRequest('reopen_hdcp', {
          session_id: document.getElementById('hdcpSessionId').value
        });
        showNotification(result.message, 'success');
        await refreshHdcpAwards();
      } catch (error) {
        showNotification(error.message, 'error');
      }
    }

    function setHofPreview(imgId, filename) {
      const img = document.getElementById(imgId);
      if (!img) return;
      if (filename) {
        img.src = 'uploads/hall_of_fame/' + filename;
        img.classList.remove('d-none');
      } else {
        img.src = '';
        img.classList.add('d-none');
      }
    }

    function previewHofImage(input, previewId) {
      const img = document.getElementById(previewId);
      if (!img) return;
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
          img.src = e.target.result;
          img.classList.remove('d-none');
        };
        reader.readAsDataURL(input.files[0]);
      }
    }

    async function openHallOfFameModal(sessionId, sessionName) {
      document.getElementById('hofSessionId').value = sessionId;
      document.getElementById('hofSessionTitle').textContent = sessionName || ('Session #' + sessionId);
      document.getElementById('hallOfFameForm').reset();
      document.getElementById('hofSessionId').value = sessionId;
      setHofPreview('hofChampionPreview', null);
      setHofPreview('hofRunnerUpPreview', null);
      setHofPreview('hofSecondRunnerUpPreview', null);
      setHofPreview('hofGroupPreview', null);

      const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('hallOfFameModal'));
      modal.show();

      try {
        const res = await fetch('ajax/hall-of-fame.php?action=get&session_id=' + encodeURIComponent(sessionId));
        const json = await res.json();
        if (json.success && json.data) {
          const d = json.data;
          document.getElementById('hofChampionName').value = d.champion_name || '';
          document.getElementById('hofRunnerUpName').value = d.runner_up_name || '';
          document.getElementById('hofSecondRunnerUpName').value = d.second_runner_up_name || '';
          document.getElementById('hofGroupCaption').value = d.group_caption || '';
          setHofPreview('hofChampionPreview', d.champion_photo);
          setHofPreview('hofRunnerUpPreview', d.runner_up_photo);
          setHofPreview('hofSecondRunnerUpPreview', d.second_runner_up_photo);
          setHofPreview('hofGroupPreview', d.group_photo);
        }
      } catch (e) {
        showNotification('Failed to load Venoms Champion\'s Legacy data', 'error');
      }
    }

    async function saveHallOfFame(event) {
      event.preventDefault();
      const btn = document.getElementById('saveHofBtn');
      const originalHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="ti ti-loader me-1"></i>Saving...';

      try {
        const formData = new FormData(document.getElementById('hallOfFameForm'));
        formData.append('action', 'save');
        const res = await fetch('ajax/hall-of-fame.php', { method: 'POST', body: formData });
        const json = await res.json();
        if (json.success) {
          showNotification(json.message || 'Venoms Champion\'s Legacy saved', 'success');
          bootstrap.Modal.getInstance(document.getElementById('hallOfFameModal')).hide();
        } else {
          showNotification(json.message || 'Failed to save Venoms Champion\'s Legacy', 'error');
        }
      } catch (e) {
        showNotification('Error saving Venoms Champion\'s Legacy', 'error');
      } finally {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
      }
    }

    // Create Session Form Handler
    document.getElementById('createSessionForm').addEventListener('submit', async function(e) {
      e.preventDefault();
      
      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="ti ti-loader"></i> Creating Session...';
      
      const formData = new FormData(this);
      formData.append('action', 'create_session_draft');
      
      try {
        const response = await fetch('ajax/session-creation.php', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
          showNotification(result.message, 'success');
          // Close modal and redirect to participant selection
          const modal = bootstrap.Modal.getInstance(document.getElementById('createSessionModal'));
          modal.hide();
          
          setTimeout(() => {
            window.location.href = result.redirect_url;
          }, 1000);
        } else {
          showNotification(result.message, 'error');
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalText;
        }
      } catch (error) {
        showNotification('An error occurred while creating the session', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      }
    });

    // Start Session
    async function startSession(sessionId) {
      if (!confirm('Are you sure you want to start this session?')) return;
      
      const formData = new FormData();
      formData.append('action', 'start_session');
      formData.append('session_id', sessionId);
      
      try {
        const response = await fetch('', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
          showNotification(result.message, 'success');
          setTimeout(() => {
            location.reload();
          }, 1500);
        } else {
          showNotification(result.message, 'error');
        }
      } catch (error) {
        showNotification('An error occurred while starting the session', 'error');
      }
    }

    // ===== Lane config & assignment actions =====
    async function saveLaneConfig(sessionId) {
      const lanes = document.getElementById('lanesCountInput')?.value || 8;
      const ppl = document.getElementById('playersPerLaneInput')?.value || 4;
      const open = document.getElementById('laneSelectionOpenInput')?.value || 1;
      const formData = new FormData();
      formData.append('action', 'update_lane_config');
      formData.append('session_id', sessionId);
      formData.append('lanes_count', lanes);
      formData.append('players_per_lane', ppl);
      formData.append('lane_selection_open', open);
      try {
        const res = await fetch('ajax/session-management.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) showNotification(data.message, 'success');
        else showNotification(data.message || 'Failed to save', 'error');
      } catch (e) { showNotification('Failed to save lane config', 'error'); }
    }

    async function autoAssignRemaining(sessionId) {
      if (!confirm('Auto-assign all unassigned participants to available lanes?')) return;
      const formData = new FormData();
      formData.append('action', 'auto_assign_remaining');
      formData.append('session_id', sessionId);
      try {
        const res = await fetch('ajax/session-management.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
          showNotification(`Assigned ${data.assigned || 0} participants`, 'success');
        } else {
          showNotification(data.message || 'Auto-assign failed', 'error');
        }
      } catch (e) { showNotification('Auto-assign failed', 'error'); }
    }

    async function lockAssignment(sessionId, lock) {
      const formData = new FormData();
      formData.append('action', 'lock_assignment');
      formData.append('session_id', sessionId);
      formData.append('lock', lock ? 1 : 0);
      try {
        const res = await fetch('ajax/session-management.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
          showNotification(data.message, 'success');
          setTimeout(() => location.reload(), 1200);
        } else {
          showNotification(data.message || 'Failed to update', 'error');
        }
      } catch (e) { showNotification('Failed to update', 'error'); }
    }

    // End Session
    async function endSession(sessionId) {
      if (!confirm('Are you sure you want to end this session? This action cannot be undone.')) return;
      
      const formData = new FormData();
      formData.append('action', 'end_session');
      formData.append('session_id', sessionId);
      
      try {
        const response = await fetch('', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
          showNotification(result.message, 'success');
          setTimeout(() => {
            location.reload();
          }, 1500);
        } else {
          showNotification(result.message, 'error');
        }
      } catch (error) {
        showNotification('An error occurred while ending the session', 'error');
      }
    }

    // Reset Session Timer
    async function resetSessionTimer(sessionId) {
      if (!confirm('Are you sure you want to reset the session timer? This will restart the timer from 00:00:00.')) return;
      
      const formData = new FormData();
      formData.append('action', 'reset_session_timer');
      formData.append('session_id', sessionId);
      
      try {
        const response = await fetch('ajax/session-management.php', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
          showNotification(result.message, 'success');
          setTimeout(() => {
            location.reload();
          }, 1500);
        } else {
          showNotification(result.message, 'error');
        }
      } catch (error) {
        showNotification('An error occurred while resetting the timer', 'error');
      }
    }

    // View Session Details
    function viewSessionDetails(sessionId) {
      // This would open a modal or redirect to a details page
      showNotification('Session details feature coming soon!', 'info');
    }

    // Edit Session
    async function editSession(sessionId) {
      try {
        // First, get the session data
        const response = await fetch('', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: `action=get_session&session_id=${sessionId}`
        });
        
        const result = await response.json();
        
        if (result.success) {
          const session = result.session;
          
          // Populate the edit form
          document.getElementById('editSessionId').value = session.session_id;
          document.getElementById('editSessionName').value = session.session_name;
          document.getElementById('editGameMode').value = session.game_mode;
          document.getElementById('editSessionDate').value = session.session_date;
          document.getElementById('editSessionTime').value = session.session_time;
          document.getElementById('editMaxPlayers').value = session.max_players;
          document.getElementById('editSessionStatus').value = session.status;
          document.getElementById('editSessionNotes').value = session.notes || '';
          
          // Populate lane configuration fields
          document.getElementById('editLanesCount').value = session.lanes_count || 8;
          document.getElementById('editPlayersPerLane').value = session.players_per_lane || 4;
          const resolvedMode = session.lane_selection_mode || (String(session.lane_selection_open) === '0' ? 'admin_auto' : 'player_spin');
          document.getElementById('editLaneSelectionMode').value = resolvedMode;
          document.getElementById('editAssignmentLocked').value = session.assignment_locked !== undefined ? session.assignment_locked : 0;
          
          // Populate available lanes field
          if (session.available_lanes) {
            try {
              const lanes = JSON.parse(session.available_lanes);
              document.getElementById('editAvailableLanes').value = lanes.join(',');
            } catch (e) {
              document.getElementById('editAvailableLanes').value = '';
            }
          } else {
            document.getElementById('editAvailableLanes').value = '';
          }
          
          // Show the modal
          const modal = new bootstrap.Modal(document.getElementById('editSessionModal'));
          modal.show();
        } else {
          showNotification('Error loading session data: ' + result.message, 'error');
        }
      } catch (error) {
        showNotification('An error occurred while loading session data', 'error');
      }
    }

    // Delete Session - Open Modal
    let currentDeleteSessionId = null;
    let currentDeleteSessionName = null;
    
    function deleteSession(sessionId, sessionName) {
      currentDeleteSessionId = sessionId;
      currentDeleteSessionName = sessionName;
      
      // Populate modal
      document.getElementById('deleteSessionName').textContent = sessionName;
      document.getElementById('deleteSessionConfirm').value = '';
      document.getElementById('deleteType').value = 'soft';
      document.getElementById('confirmDeleteBtn').disabled = true;
      
      // Show modal
      const modal = new bootstrap.Modal(document.getElementById('deleteSessionModal'));
      modal.show();
      
      // Focus on the input field after modal is shown
      setTimeout(() => {
        const inputField = document.getElementById('deleteSessionConfirm');
        
        inputField.focus();
        inputField.click();
        
      }, 300);
    }
    
    // Confirm Delete Session
    function confirmDeleteSession() {
      const confirmInput = document.getElementById('deleteSessionConfirm').value;
      const deleteType = document.getElementById('deleteType').value;
      
      if (confirmInput !== currentDeleteSessionName) {
        showNotification('Session name does not match. Please type the exact session name.', 'warning');
        return;
      }
      
      const confirmBtn = document.getElementById('confirmDeleteBtn');
      confirmBtn.disabled = true;
      confirmBtn.innerHTML = '<i class="ti ti-loader"></i> Deleting...';
      
      // Send delete request
      const formData = new FormData();
      formData.append('action', 'delete_session');
      formData.append('session_id', currentDeleteSessionId);
      formData.append('delete_type', deleteType);
      
      fetch(window.location.href, {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showNotification(data.message, 'success');
          // Close modal
          const modal = bootstrap.Modal.getInstance(document.getElementById('deleteSessionModal'));
          modal.hide();
          // Reload page
          setTimeout(() => {
            location.reload();
          }, 1500);
        } else {
          showNotification('Error: ' + data.message, 'error');
          confirmBtn.disabled = false;
          confirmBtn.innerHTML = '<i class="ti ti-trash me-1"></i>Delete Session';
        }
      })
      .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred while deleting session', 'error');
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = '<i class="ti ti-trash me-1"></i>Delete Session';
      });
    }
    
    // Enable/disable delete button based on input
    document.addEventListener('DOMContentLoaded', function() {
      const deleteConfirmInput = document.getElementById('deleteSessionConfirm');
      const confirmBtn = document.getElementById('confirmDeleteBtn');
      
      if (deleteConfirmInput) {
        deleteConfirmInput.addEventListener('input', function() {
          const inputValue = this.value.trim();
          
          if (inputValue === currentDeleteSessionName) {
            confirmBtn.disabled = false;
            confirmBtn.classList.remove('btn-secondary');
            confirmBtn.classList.add('btn-danger');
          } else {
            confirmBtn.disabled = true;
            confirmBtn.classList.remove('btn-danger');
            confirmBtn.classList.add('btn-secondary');
          }
        });
        
        // Also handle keyup and paste events
        deleteConfirmInput.addEventListener('keyup', function() {
          this.dispatchEvent(new Event('input'));
        });
        
        deleteConfirmInput.addEventListener('paste', function() {
          setTimeout(() => {
            this.dispatchEvent(new Event('input'));
          }, 10);
        });
      }
    });

    // Edit Session Form Handler
    document.getElementById('editSessionForm').addEventListener('submit', async function(e) {
      e.preventDefault();
      
      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="ti ti-loader"></i> Updating...';
      
      const formData = new FormData(this);
      formData.append('action', 'update_session');
      
      // Convert available lanes from comma-separated to JSON
      const availableLanesInput = document.getElementById('editAvailableLanes');
      if (availableLanesInput.value.trim()) {
        const lanes = availableLanesInput.value.split(',').map(lane => parseInt(lane.trim())).filter(lane => !isNaN(lane));
        formData.set('available_lanes', JSON.stringify(lanes));
      } else {
        formData.set('available_lanes', '');
      }
      
      try {
        const response = await fetch('', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
          showNotification(result.message, 'success');
          const modal = bootstrap.Modal.getInstance(document.getElementById('editSessionModal'));
          modal.hide();
          setTimeout(() => {
            location.reload();
          }, 1500);
        } else {
          showNotification(result.message, 'error');
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalText;
        }
      } catch (error) {
        showNotification('An error occurred while updating the session', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      }
    });

    // Apply Filters
    function applyFilters() {
      const statusFilter = document.getElementById('statusFilter').value;
      const modeFilter = document.getElementById('modeFilter').value;
      const sortFilter = document.getElementById('sortFilter').value;
      
      const rows = document.querySelectorAll('#sessionsTable tbody tr');
      
      rows.forEach(row => {
        const status = row.dataset.status;
        const mode = row.dataset.mode;
        
        let showRow = true;
        
        if (statusFilter !== 'all' && status !== statusFilter) {
          showRow = false;
        }
        
        if (modeFilter !== 'all' && mode !== modeFilter) {
          showRow = false;
        }
        
        row.style.display = showRow ? '' : 'none';
      });
      
      showNotification('Filters applied successfully!', 'success');
    }

    // Clear Filters
    function clearFilters() {
      document.getElementById('statusFilter').value = 'all';
      document.getElementById('modeFilter').value = 'all';
      document.getElementById('sortFilter').value = 'date_desc';
      
      const rows = document.querySelectorAll('#sessionsTable tbody tr');
      rows.forEach(row => {
        row.style.display = '';
      });
      
      showNotification('Filters cleared!', 'info');
    }

    // Refresh Data
    function refreshData() {
      location.reload();
    }

    // Notification System
    function showNotification(message, type = 'info') {
      const alertClass = {
        'success': 'alert-success',
        'error': 'alert-danger',
        'warning': 'alert-warning',
        'info': 'alert-info'
      }[type] || 'alert-info';
      
      const notification = document.createElement('div');
      notification.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
      notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
      notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      `;
      
      document.body.appendChild(notification);
      
      setTimeout(() => {
        if (notification.parentNode) {
          notification.parentNode.removeChild(notification);
        }
      }, 5000);
    }

    // =====================================================
    // LANE MODE, TEAM REPRESENTATIVE & PRE-VOTE RIG MODAL
    // =====================================================
    let laneSetupSessionId = null;
    let laneSetupData = null;

    async function openLaneSetupModal(sessionId) {
      laneSetupSessionId = sessionId;
      const modalEl = document.getElementById('laneSetupModal');
      if (!modalEl) return;
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();

      document.getElementById('laneSetupSessionTitle').textContent = 'Loading...';
      document.getElementById('laneSetupParticipantsBody').innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">Loading participants...</td></tr>';
      document.getElementById('laneSetupTeamRepsWrap').style.display = 'none';

      try {
        const form = new FormData();
        form.append('action', 'get_session_lane_setup');
        form.append('session_id', sessionId);
        const res = await fetch('ajax/session-management.php', { method: 'POST', body: form });
        const data = await res.json();
        if (!data.success || !data.setup) {
          showNotification(data.message || 'Failed to load lane setup', 'error');
          return;
        }
        laneSetupData = data.setup;
        renderLaneSetupModal(data.setup);
      } catch (err) {
        showNotification('Error loading lane setup', 'error');
      }
    }

    function escapeLaneHtml(str) {
      return String(str || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function renderLaneSetupModal(setup) {
      const sess = setup.session;
      const lanes = setup.available_lanes || [];
      const reps = setup.team_representatives || {};
      const teams = setup.teams || {};
      const participants = setup.participants || [];

      document.getElementById('laneSetupSessionTitle').textContent = `${sess.session_name} (${sess.game_mode})`;
      const modeSelect = document.getElementById('laneSetupModeSelect');
      modeSelect.value = sess.lane_selection_mode || 'player_spin';

      // Team Representatives section (shown for Team sessions)
      const repsWrap = document.getElementById('laneSetupTeamRepsWrap');
      const repsList = document.getElementById('laneSetupTeamRepsList');
      const teamNames = Object.keys(teams).filter(t => t && t !== 'No Team');
      if (sess.game_mode === 'Team' && teamNames.length > 0) {
        repsWrap.style.display = '';
        repsList.innerHTML = teamNames.map(teamName => {
          const members = teams[teamName] || [];
          const selectedRep = reps[teamName] ? Number(reps[teamName]) : 0;
          const options = ['<option value="">-- Choose Representative --</option>']
            .concat(members.map(m => `<option value="${m.user_id}" ${Number(m.user_id) === selectedRep ? 'selected' : ''}>${escapeLaneHtml(m.full_name)}</option>`))
            .join('');
          return `
            <div class="col-md-6">
              <label class="form-label small fw-semibold mb-1">${escapeLaneHtml(teamName)} Representative</label>
              <select class="form-select form-select-sm lane-rep-select" data-team="${escapeLaneHtml(teamName)}">
                ${options}
              </select>
            </div>
          `;
        }).join('');
      } else {
        repsWrap.style.display = 'none';
        repsList.innerHTML = '';
      }

      // Pre-Vote Lane Assignment (Rig) table
      const tbody = document.getElementById('laneSetupParticipantsBody');
      if (!participants.length) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No participants enrolled yet. Add participants first.</td></tr>';
        return;
      }

      tbody.innerHTML = participants.map(p => {
        const fullName = ((p.first_name || '') + ' ' + (p.last_name || '')).trim() || p.username;
        const assignedBadge = p.lane_number
          ? `<span class="badge bg-success">Lane ${Number(p.lane_number)}</span>`
          : '<span class="badge bg-light text-muted border">Not spun yet</span>';
        const riggedVal = p.rigged_lane_number ? Number(p.rigged_lane_number) : '';
        const laneOptions = ['<option value="">Random (Normal Spin)</option>']
          .concat(lanes.map(ln => `<option value="${ln}" ${Number(ln) === riggedVal ? 'selected' : ''}>Lane ${ln}</option>`))
          .join('');
        return `
          <tr>
            <td class="fw-medium">${escapeLaneHtml(fullName)}</td>
            <td><span class="small text-muted">${escapeLaneHtml(p.team_name || 'No Team')}</span></td>
            <td>${assignedBadge}</td>
            <td>
              <select class="form-select form-select-sm lane-rig-select" data-user-id="${Number(p.user_id)}" ${p.lane_number ? 'disabled title="Player already has an assigned lane"' : ''}>
                ${laneOptions}
              </select>
            </td>
          </tr>
        `;
      }).join('');
    }

    async function saveLaneSetup() {
      if (!laneSetupSessionId) return;
      const btn = document.getElementById('saveLaneSetupBtn');
      const origHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="ti ti-loader me-1"></i>Saving...';

      const laneMode = document.getElementById('laneSetupModeSelect').value;
      const teamReps = {};
      document.querySelectorAll('.lane-rep-select').forEach(sel => {
        const team = sel.getAttribute('data-team');
        if (team && sel.value) {
          teamReps[team] = Number(sel.value);
        }
      });

      const riggedLanes = {};
      document.querySelectorAll('.lane-rig-select').forEach(sel => {
        if (sel.disabled) return;
        const uid = sel.getAttribute('data-user-id');
        if (uid) {
          riggedLanes[uid] = sel.value === '' ? null : Number(sel.value);
        }
      });

      try {
        const form = new FormData();
        form.append('action', 'save_session_lane_setup');
        form.append('session_id', laneSetupSessionId);
        form.append('lane_selection_mode', laneMode);
        form.append('team_representatives', JSON.stringify(teamReps));
        form.append('rigged_lanes', JSON.stringify(riggedLanes));

        const res = await fetch('ajax/session-management.php', { method: 'POST', body: form });
        const data = await res.json();
        if (data.success) {
          showNotification(data.message || 'Lane setup saved', 'success');
          if (data.setup) {
            laneSetupData = data.setup;
            renderLaneSetupModal(data.setup);
          }
        } else {
          showNotification(data.message || 'Failed to save lane setup', 'error');
        }
      } catch (err) {
        showNotification('Error saving lane setup', 'error');
      } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }

    async function autoAssignFromLaneSetup() {
      if (!laneSetupSessionId) return;
      if (!confirm('Auto-assign all unassigned participants now? Pre-vote target lanes will be honored first.')) return;
      try {
        const form = new FormData();
        form.append('action', 'auto_assign_remaining');
        form.append('session_id', laneSetupSessionId);
        const res = await fetch('ajax/session-management.php', { method: 'POST', body: form });
        const data = await res.json();
        if (data.success) {
          showNotification(`Assigned ${data.assigned || 0} participant(s) to lanes.`, 'success');
          openLaneSetupModal(laneSetupSessionId);
        } else {
          showNotification(data.message || 'Auto-assign failed', 'error');
        }
      } catch (err) {
        showNotification('Error auto-assigning lanes', 'error');
      }
    }
  </script>

  <!-- Lane Mode, Team Representative & Pre-Vote Target Lane Modal -->
  <div class="modal fade" id="laneSetupModal" tabindex="-1" aria-labelledby="laneSetupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <h5 class="modal-title mb-0" id="laneSetupModalLabel">Lane Voting, Team Representatives &amp; Pre-Vote Targets</h5>
            <small class="text-muted" id="laneSetupSessionTitle"></small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-4">
            <label for="laneSetupModeSelect" class="form-label fw-semibold">Lane Selection Mode</label>
            <select class="form-select" id="laneSetupModeSelect">
              <option value="player_spin">1. Player Spin Wheel — each player spins the wheel themselves</option>
              <option value="admin_auto">2. Admin Auto-Assign — admin assigns lanes automatically</option>
              <option value="team_rep_spin">3. Team Representative Spin — chosen representative spins for their team</option>
            </select>
          </div>

          <div id="laneSetupTeamRepsWrap" class="border rounded p-3 mb-4 bg-light" style="display: none;">
            <h6 class="fw-semibold mb-1">Team Representatives</h6>
            <p class="small text-muted mb-3">When using Team Representative Spin, only the chosen representative for each team can spin the wheel.</p>
            <div class="row g-3" id="laneSetupTeamRepsList"></div>
          </div>

          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div>
              <h6 class="fw-semibold mb-0">Pre-Vote Target Lane per Player</h6>
              <small class="text-muted">Set a specific lane before voting so that player lands on it when spinning; leave as Random for normal spin.</small>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="autoAssignFromLaneSetup()">
              <i class="ti ti-wand me-1"></i>Auto-Assign Remaining Now
            </button>
          </div>

          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr>
                  <th>Player</th>
                  <th>Team</th>
                  <th>Current Lane</th>
                  <th style="width: 210px;">Target Lane (Pre-Vote)</th>
                </tr>
              </thead>
              <tbody id="laneSetupParticipantsBody">
                <tr>
                  <td colspan="4" class="text-center text-muted py-3">Loading...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="button" class="btn btn-primary" id="saveLaneSetupBtn" onclick="saveLaneSetup()">
            <i class="ti ti-device-floppy me-1"></i>Save Lane Setup
          </button>
        </div>
      </div>
    </div>
  </div>
</body>

</html>
