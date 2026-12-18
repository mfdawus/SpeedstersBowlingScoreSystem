<?php
// Lane Vote Reminder Popup for selected players who have not drawn/voted their lane yet.
if (empty($_SESSION['user_id'])) {
    return;
}

$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
if (strpos($currentScript, 'admin-') === 0 || $currentScript === 'lane-booking.php') {
    return;
}

$pendingLaneSession = null;
try {
    require_once __DIR__ . '/../database.php';
    require_once __DIR__ . '/session-management.php';
    $pdo = getDBConnection();
    ensureLaneModeColumns($pdo);
    $uid = (int)$_SESSION['user_id'];

    $stmt = $pdo->prepare("
        SELECT
            gs.session_id,
            gs.session_name,
            gs.session_date,
            gs.session_time,
            gs.game_mode,
            gs.status,
            gs.lane_selection_mode,
            gs.team_representatives,
            u.team_name
        FROM session_participants sp
        JOIN game_sessions gs ON gs.session_id = sp.session_id
        JOIN users u ON u.user_id = sp.user_id
        LEFT JOIN duo_teams dt
          ON gs.game_mode = 'Doubles'
         AND dt.session_id = gs.session_id
         AND (dt.player1_id = sp.user_id OR dt.player2_id = sp.user_id)
        WHERE sp.user_id = ?
          AND sp.lane_number IS NULL
          AND gs.status IN ('Scheduled', 'Active')
          AND COALESCE(gs.assignment_locked, 0) = 0
          AND COALESCE(gs.lane_selection_open, 1) = 1
          AND COALESCE(gs.lane_selection_mode, 'player_spin') <> 'admin_auto'
          AND (gs.game_mode <> 'Doubles' OR dt.lane_number IS NULL)
        ORDER BY (gs.status = 'Active') DESC, gs.session_date ASC, gs.session_time ASC
        LIMIT 1
    ");
    $stmt->execute([$uid]);
    $candidate = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($candidate) {
        if ($candidate['game_mode'] === 'Team' && ($candidate['lane_selection_mode'] ?? 'player_spin') === 'team_rep_spin') {
            $reps = json_decode($candidate['team_representatives'] ?? '{}', true);
            $userTeam = trim((string)($candidate['team_name'] ?? ''));
            $chosenRep = (is_array($reps) && $userTeam !== '' && isset($reps[$userTeam])) ? (int)$reps[$userTeam] : 0;
            if ($chosenRep === $uid) {
                $pendingLaneSession = $candidate;
            }
        } else {
            $pendingLaneSession = $candidate;
        }
    }
} catch (Exception $e) {
    $pendingLaneSession = null;
}

if (!$pendingLaneSession) {
    return;
}

$basePath = defined('BASE_PATH') ? BASE_PATH : '';
$targetPage = ($pendingLaneSession['game_mode'] === 'Doubles')
    ? $basePath . '/group-selection.php'
    : $basePath . '/lane-booking.php';
$sessionDateStr = !empty($pendingLaneSession['session_date'])
    ? date('D, M j, Y', strtotime($pendingLaneSession['session_date']))
    : '';
$sessionTimeStr = !empty($pendingLaneSession['session_time'])
    ? date('g:i A', strtotime($pendingLaneSession['session_time']))
    : '';
?>
<div class="modal fade" id="laneVoteReminderModal" tabindex="-1" aria-labelledby="laneVoteReminderLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-bottom">
        <div class="d-flex align-items-center gap-2">
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-primary" style="width: 36px; height: 36px;">
            <i class="ti ti-rotate-clockwise-2 fs-5"></i>
          </span>
          <div>
            <h5 class="modal-title mb-0" id="laneVoteReminderLabel">Draw Your Lane</h5>
            <small class="text-muted">You are selected for an upcoming session</small>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <p class="mb-3">
          You haven't voted for your lane yet for
          <strong><?php echo htmlspecialchars($pendingLaneSession['session_name']); ?></strong>.
          Spin the wheel to lock in your lane before the game starts.
        </p>
        <div class="bg-light border rounded p-3 d-flex flex-wrap gap-3 small text-muted">
          <?php if ($sessionDateStr): ?>
          <span><i class="ti ti-calendar me-1 text-primary"></i><?php echo htmlspecialchars($sessionDateStr); ?></span>
          <?php endif; ?>
          <?php if ($sessionTimeStr): ?>
          <span><i class="ti ti-clock me-1 text-primary"></i><?php echo htmlspecialchars($sessionTimeStr); ?></span>
          <?php endif; ?>
          <span><i class="ti ti-users me-1 text-primary"></i><?php echo htmlspecialchars(ucfirst($pendingLaneSession['game_mode'])); ?></span>
        </div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-outline-secondary" id="dismissLaneReminderBtn" data-bs-dismiss="modal">
          Remind me later
        </button>
        <a href="<?php echo htmlspecialchars($targetPage); ?>" class="btn btn-primary">
          <i class="ti ti-player-play me-1"></i>Spin for Lane
        </a>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('laneVoteReminderModal');
    if (!modalEl || typeof bootstrap === 'undefined') return;

    const storageKey = 'vv_lane_reminder_dismissed_<?php echo (int)$pendingLaneSession['session_id']; ?>';
    if (sessionStorage.getItem(storageKey) === '1') return;

    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();

    modalEl.addEventListener('hidden.bs.modal', function () {
      sessionStorage.setItem(storageKey, '1');
    });
  });
</script>
