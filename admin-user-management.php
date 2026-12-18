<?php
require_once 'includes/auth.php';
require_once 'includes/dashboard.php';
require_once 'includes/user-management.php';
require_once 'includes/team-management.php';
require_once 'includes/profile-picture-helper.php';
requireAdmin(); // Ensure user is admin

// Load teams and logos for dropdowns and table display
$allTeamsWithLogos = getAllTeamsWithLogos();
$teamLogoMap = getTeamLogoMap();

// User Management is fully functional - no maintenance mode needed

// Get current user info
$currentUser = getCurrentUser();

// Get all users data
function getAllUsersData() {
    try {
        $pdo = getDBConnection();
        
        $stmt = $pdo->prepare("
            SELECT 
                u.user_id,
                u.username,
                u.first_name,
                u.last_name,
                u.email,
                u.phone,
                u.skill_level,
                u.user_role,
                u.status,
                u.team_name,
                u.profile_picture,
                u.created_at,
                u.default_hdcp_pins_per_game,
                COUNT(gs.score_id) as total_games,
                AVG(gs.player_score) as avg_score,
                MAX(gs.player_score) as best_score
            FROM users u
            LEFT JOIN game_scores gs ON u.user_id = gs.user_id AND gs.status = 'Completed'
            WHERE u.status != 'Deleted'
            GROUP BY u.user_id, u.username, u.first_name, u.last_name, u.email, u.phone, u.skill_level, u.user_role, u.status, u.team_name, u.profile_picture, u.created_at, u.default_hdcp_pins_per_game
            ORDER BY u.user_role DESC, u.first_name, u.last_name
        ");
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        return ['error' => $e->getMessage()];
    }
}

$allUsers = getAllUsersData();
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>User Management - VIPERS VENOMS Bowling System</title>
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
                    <li class="breadcrumb-item active">User Management</li>
                  </ol>
                </div>
              </div>
            </div>
          </div>

          <!-- User Management Section -->
          <div class="row">
            <div class="col-12">
              <div class="card admin-card">
                <div class="card-body">
                  <div class="d-flex align-items-center justify-content-between mb-4">
                    <div>
                      <h5 class="card-title fw-semibold mb-1">User Management</h5>
                      <span class="fw-normal text-muted">Manage player information and set default HDCP for future Solo games. Locked session HDCP takes precedence.</span>
                    </div>
                    <div class="d-flex gap-2">
                      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                        <i class="ti ti-user-plus me-2"></i>
                        Add New Player
                      </button>
                      <button class="btn btn-outline-primary" onclick="openManageTeamsModal()">
                        <i class="ti ti-shield-plus me-2"></i>
                        Teams &amp; Logos
                      </button>
                      <button class="btn btn-success" onclick="exportUsers()">
                        <i class="ti ti-download me-2"></i>
                        Export Users
                      </button>
                      <button class="btn btn-info" onclick="refreshUsers()">
                        <i class="ti ti-refresh me-2"></i>
                        Refresh
                      </button>
                    </div>
                  </div>

                  <!-- Search and Filter Bar -->
                  <div class="row mb-4">
                    <div class="col-md-4">
                      <div class="input-group">
                        <span class="input-group-text"><i class="ti ti-search"></i></span>
                        <input type="text" class="form-control" id="userSearch" placeholder="Search players...">
                      </div>
                    </div>
                    <div class="col-md-3">
                      <select class="form-select" id="skillFilter">
                        <option value="">All Skill Levels</option>
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                        <option value="pro">Professional</option>
                      </select>
                    </div>
                    <div class="col-md-3">
                      <select class="form-select" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                      </select>
                    </div>
                    <div class="col-md-2">
                      <button class="btn btn-outline-secondary w-100" onclick="clearFilters()">
                        <i class="ti ti-x me-1"></i>
                        Clear
                      </button>
                    </div>
                  </div>

                  <!-- Users Table -->
                  <div class="table-responsive">
                    <table class="table table-hover" id="usersTable">
                      <thead>
                        <tr>
                          <th>
                            <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                          </th>
                          <th>Player</th>
                          <th>Email</th>
                          <th>Phone</th>
                          <th>Skill Level</th>
                          <th>Status</th>
                          <th>Games Played</th>
                          <th>Best Score</th>
                          <th>Average</th>
                          <th>Joined</th>
                          <th>HDCP / Solo game</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody id="usersTableBody">
                        <?php if (!empty($allUsers) && !isset($allUsers['error'])): ?>
                          <?php foreach ($allUsers as $user): ?>
                            <tr>
                              <td>
                                <input type="checkbox" class="user-checkbox" value="<?php echo $user['user_id']; ?>">
                              </td>
                              <td>
                                <div class="d-flex align-items-center">
                                  <img src="<?php echo htmlspecialchars(getProfilePictureUrl($user['profile_picture'] ?? null, true, $user['user_id'] ?? null)); ?>" alt="Player" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;">
                                  <div>
                                    <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($user['username']); ?></h6>
                                    <?php
                                      $uTeam = $user['team_name'] ?? '';
                                      $uTeamLogo = ($uTeam !== '' && isset($teamLogoMap[$uTeam])) ? $teamLogoMap[$uTeam] : null;
                                    ?>
                                    <small class="text-muted d-inline-flex align-items-center gap-1">
                                      <?php if ($uTeamLogo): ?>
                                        <img src="<?php echo htmlspecialchars($uTeamLogo); ?>" alt="<?php echo htmlspecialchars($uTeam); ?>" class="rounded" width="16" height="16" style="object-fit: cover;">
                                      <?php endif; ?>
                                      <span><?php echo htmlspecialchars($uTeam !== '' ? $uTeam : 'No Team'); ?></span>
                                    </small>
                                  </div>
                                </div>
                              </td>
                              <td><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></td>
                              <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                              <td>
                                <?php 
                                $skillBadgeClass = 'bg-secondary';
                                if ($user['skill_level'] == 'beginner') $skillBadgeClass = 'bg-info';
                                if ($user['skill_level'] == 'intermediate') $skillBadgeClass = 'bg-warning';
                                if ($user['skill_level'] == 'advanced') $skillBadgeClass = 'bg-primary';
                                if ($user['skill_level'] == 'pro') $skillBadgeClass = 'bg-success';
                                ?>
                                <span class="badge <?php echo $skillBadgeClass; ?>"><?php echo ucfirst($user['skill_level'] ?? 'Unknown'); ?></span>
                              </td>
                              <td>
                                <?php 
                                $statusBadgeClass = 'bg-secondary';
                                if ($user['status'] == 'Active') $statusBadgeClass = 'bg-success';
                                if ($user['status'] == 'Inactive') $statusBadgeClass = 'bg-warning';
                                if ($user['status'] == 'Suspended') $statusBadgeClass = 'bg-danger';
                                ?>
                                <span class="badge <?php echo $statusBadgeClass; ?>"><?php echo ucfirst($user['status'] ?? 'Unknown'); ?></span>
                              </td>
                              <td><?php echo $user['total_games'] ?? '0'; ?></td>
                              <td><span class="fw-bold text-warning"><?php echo $user['best_score'] ?? '0'; ?></span></td>
                              <td><?php echo $user['avg_score'] ? number_format($user['avg_score'], 1) : '0.0'; ?></td>
                              <td><?php echo $user['created_at'] ? date('M j, Y', strtotime($user['created_at'])) : 'N/A'; ?></td>
                              <td>
                                <div class="input-group input-group-sm" style="min-width: 145px;">
                                  <input type="number" class="form-control user-hdcp-pins" min="0" max="4294967295" step="1"
                                    value="<?php echo (int)$user['default_hdcp_pins_per_game']; ?>"
                                    aria-label="Default HDCP pins per Solo game for <?php echo htmlspecialchars($user['username']); ?>">
                                  <button class="btn btn-outline-primary" type="button"
                                    onclick="saveUserHdcp(<?php echo (int)$user['user_id']; ?>, this)">Save</button>
                                </div>
                              </td>
                              <td>
                                <div class="btn-group" role="group">
                                  <button class="btn btn-sm btn-outline-primary" onclick="viewUser(<?php echo $user['user_id']; ?>)" title="View Details">
                                    <i class="ti ti-eye"></i>
                                  </button>
                                  <button class="btn btn-sm btn-outline-warning" onclick="editUser(<?php echo $user['user_id']; ?>)" title="Edit User">
                                    <i class="ti ti-edit"></i>
                                  </button>
                                  <button class="btn btn-sm btn-outline-info" onclick="changeUserPassword(<?php echo $user['user_id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" title="Change Password">
                                    <i class="ti ti-key"></i>
                                  </button>
                                  <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(<?php echo $user['user_id']; ?>)" title="Delete User">
                                    <i class="ti ti-trash"></i>
                                  </button>
                                </div>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <tr>
                            <td colspan="12" class="text-center text-muted py-4">
                              <i class="ti ti-users fs-1 mb-2"></i>
                              <p class="mb-0">No users found</p>
                              <small>Users will appear here once they are added to the system</small>
                            </td>
                          </tr>
                        <?php endif; ?>
                      </tbody>
                    </table>
                  </div>

                  <!-- Pagination -->
                  <nav aria-label="Users pagination">
                    <ul class="pagination justify-content-center" id="usersPagination">
                      <!-- Pagination will be generated here -->
                    </ul>
                  </nav>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Create Player Modal -->
  <div class="modal fade" id="createPlayerModal" tabindex="-1" aria-labelledby="createPlayerModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="createPlayerModalLabel">Create New Player Account</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form id="createPlayerForm">
            <div class="mb-3">
              <label for="playerName" class="form-label">Full Name</label>
              <input type="text" class="form-control" id="playerName" required>
            </div>
            <div class="mb-3">
              <label for="playerEmail" class="form-label">Email Address</label>
              <input type="email" class="form-control" id="playerEmail" required>
            </div>
            <div class="mb-3">
              <label for="playerPhone" class="form-label">Phone Number</label>
              <input type="tel" class="form-control" id="playerPhone">
            </div>
            <div class="mb-3">
              <label for="playerSkill" class="form-label">Skill Level</label>
              <select class="form-select" id="playerSkill" required>
                <option value="">Select Skill Level</option>
                <option value="beginner">Beginner</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
                <option value="pro">Professional</option>
              </select>
            </div>
            <div class="mb-3">
              <label for="playerPassword" class="form-label">Password</label>
              <input type="password" class="form-control" id="playerPassword" required>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-primary" onclick="createPlayer()">Create Player</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Edit User Modal - Using centralized modal -->

  <!-- User Details Modal -->
  <div class="modal fade" id="userDetailsModal" tabindex="-1" aria-labelledby="userDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="userDetailsModalLabel">Player Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-4">
              <div class="text-center mb-4">
                <img id="detailPlayerAvatar" src="<?php echo (defined('BASE_PATH') ? BASE_PATH : '') . '/assets/images/profile/user-1.jpg'; ?>" alt="Player" class="rounded-circle mb-3" width="120" height="120" style="object-fit: cover;">
                <h4 id="detailPlayerName">Player Name</h4>
                <span class="badge bg-primary" id="detailPlayerSkill">Skill Level</span>
                <span class="badge bg-success ms-2" id="detailPlayerStatus">Status</span>
              </div>
            </div>
            <div class="col-md-8">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label fw-bold">Email</label>
                  <p id="detailPlayerEmail">email@example.com</p>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label fw-bold">Phone</label>
                  <p id="detailPlayerPhone">+1 234 567 8900</p>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label fw-bold">Games Played</label>
                  <p id="detailPlayerGames">0</p>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label fw-bold">Best Score</label>
                  <p id="detailPlayerBestScore">0</p>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label fw-bold">Average Score</label>
                  <p id="detailPlayerAverage">0.0</p>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label fw-bold">Joined</label>
                  <p id="detailPlayerJoinDate">2024-01-01</p>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Recent Games -->
          <div class="mt-4">
            <h6 class="fw-bold mb-3">Recent Games</h6>
            <div class="table-responsive">
              <table class="table table-sm">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Game Type</th>
                    <th>Game 1</th>
                    <th>Game 2</th>
                    <th>Game 3</th>
                    <th>Game 4</th>
                    <th>Game 5</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody id="detailPlayerGamesTable">
                  <tr>
                    <td colspan="8" class="text-center text-muted">No games recorded</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Change Password Modal -->
  <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="changePasswordModalLabel">Change User Password</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <form id="changePasswordForm">
            <input type="hidden" id="changePasswordUserId" name="user_id">
            
            <div class="mb-3">
              <label for="changePasswordUsername" class="form-label">Username</label>
              <input type="text" class="form-control" id="changePasswordUsername" readonly>
            </div>
            
            <div class="mb-3">
              <label for="newPassword" class="form-label">New Password</label>
              <input type="password" class="form-control" id="newPassword" name="new_password" required minlength="6">
              <small class="form-text text-muted">Password must be at least 6 characters long</small>
            </div>
            
            <div class="mb-3">
              <label for="confirmPassword" class="form-label">Confirm New Password</label>
              <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required minlength="6">
              <small class="form-text text-muted">Re-enter the new password to confirm</small>
            </div>
            
            <div class="alert alert-warning" role="alert">
              <i class="ti ti-alert-triangle me-2"></i>
              <strong>Warning:</strong> This action will immediately change the user's password. The user will need to use the new password for their next login.
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-danger" onclick="confirmPasswordChange()">
            <i class="ti ti-key me-2"></i>Change Password
          </button>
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
    // User Management Functions
    let currentUsers = [];
    let filteredUsers = [];
    let currentPage = 1;
    const usersPerPage = 10;

    // No dummy data - using PHP data from database
    // Table is rendered by PHP - no JavaScript rendering needed

    // Simplified functions for user management
    function toggleSelectAll() {
      const selectAll = document.getElementById('selectAll');
      const checkboxes = document.querySelectorAll('.user-checkbox');
      
      checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
      });
    }

    // CRUD Functions
    function viewUser(userId) {
      console.log('Viewing user with ID:', userId);
      
      if (!userId || userId === 0) {
        alert('Error: Invalid user ID provided');
        return;
      }
      
      fetch('ajax/user-crud.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=view&user_id=' + userId
      })
      .then(response => {
        if (!response.ok) {
          throw new Error('HTTP error! status: ' + response.status);
        }
        return response.text();
      })
      .then(text => {
        try {
          const data = JSON.parse(text);
          console.log('AJAX Response:', data);
          
          if (data.success) {
            console.log('=== AJAX RESPONSE SUCCESS ===');
            console.log('Full response data:', data);
            console.log('User data:', data.data);
            console.log('Recent games from response:', data.data.recent_games);
            console.log('Type of recent_games:', typeof data.data.recent_games);
            console.log('Is recent_games an array?', Array.isArray(data.data.recent_games));
            
            // Store globally for debugging
            window.lastUserData = data.data;
            window.lastAjaxResponse = data;
            console.log('✅ Stored in window.lastUserData for debugging');
            
            populateViewModal(data.data);
            $('#userDetailsModal').modal('show');
            
            // Fix accessibility issue by ensuring proper focus management
            $('#userDetailsModal').on('shown.bs.modal', function () {
              $(this).removeAttr('aria-hidden');
              $(this).find('.btn').first().focus();
            });
            
            $('#userDetailsModal').on('hidden.bs.modal', function () {
              $(this).attr('aria-hidden', 'true');
            });
          } else {
            alert('Error: ' + data.message);
          }
        } catch (e) {
          alert('Invalid response from server: ' + text.substring(0, 100));
        }
      })
      .catch(error => {
        alert('An error occurred while fetching user details: ' + error.message);
      });
    }

    function editUser(userId) {
      fetch('ajax/user-crud.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=view&user_id=' + userId
      })
      .then(response => {
        // Check if response is ok
        if (!response.ok) {
          throw new Error('Network response was not ok');
        }
        return response.text(); // Get text first to debug
      })
      .then(text => {
        console.log('Raw response:', text); // Debug log
        try {
          const data = JSON.parse(text);
          if (data.success) {
            populateEditModal(data.data);
            $('#editUserModal').modal('show');
          } else {
            console.error('Error data:', data);
            alert('Error: ' + data.message);
          }
        } catch (e) {
          console.error('JSON parse error:', e);
          console.error('Response text:', text);
          alert('Invalid response from server. Check console for details.');
        }
      })
      .catch(error => {
        console.error('Fetch error:', error);
        alert('An error occurred while fetching user details: ' + error.message);
      });
    }

    function deleteUser(userId) {
      if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        fetch('ajax/user-crud.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: 'action=delete&user_id=' + userId
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert('User deleted successfully');
            location.reload(); // Refresh the page
          } else {
            alert('Error: ' + data.message);
          }
        })
        .catch(error => {
          alert('An error occurred while deleting user');
        });
      }
    }

    function populateViewModal(user) {
      console.log('Populating modal with user data:', user);
      
      // Handle undefined values safely
      const username = user.username || 'Unknown User';
      const fullName = (user.first_name || '') + ' ' + (user.last_name || '');
      const displayName = fullName.trim() || username;
      
      document.getElementById('viewUserName').textContent = username;
      document.getElementById('viewUserTeam').textContent = 'Team: ' + (user.team_name || 'No Team');
      document.getElementById('viewUserUsername').textContent = user.username || 'N/A';
      document.getElementById('viewUserEmail').textContent = user.email || 'N/A';
      document.getElementById('viewUserPhone').textContent = user.phone || 'N/A';
      document.getElementById('viewUserSkill').textContent = user.skill_level || 'N/A';
      document.getElementById('viewUserStatus').textContent = user.status || 'N/A';
      document.getElementById('viewUserGames').textContent = user.total_games || '0';
      document.getElementById('viewUserBestScore').textContent = user.best_score || '0';
      document.getElementById('viewUserAvgScore').textContent = user.avg_score ? parseFloat(user.avg_score).toFixed(1) : '0.0';
      document.getElementById('viewUserJoined').textContent = user.created_at ? new Date(user.created_at).toLocaleDateString() : 'N/A';
      
      // Populate recent games table
      const gamesTableBody = document.getElementById('detailPlayerGamesTable');
      console.log('=== RECENT GAMES DEBUG ===');
      console.log('Recent games data:', user.recent_games);
      console.log('Recent games length:', user.recent_games ? user.recent_games.length : 'undefined');
      console.log('Recent games is array?', Array.isArray(user.recent_games));
      console.log('Table element found?', gamesTableBody !== null);
      
      if (gamesTableBody) {
        if (user.recent_games && Array.isArray(user.recent_games) && user.recent_games.length > 0) {
          console.log('✅ Populating games table with ' + user.recent_games.length + ' games');
          gamesTableBody.innerHTML = '';
          
          // Try SIMPLE approach first - just list all games
          console.log('Attempting simple game display...');
          let successCount = 0;
          
          try {
            // Simple row-by-row display (no grouping)
            user.recent_games.forEach((game, index) => {
              console.log('Processing game ' + (index + 1) + ':', game);
              const row = document.createElement('tr');
              row.innerHTML = `
                <td>${game.game_date || 'N/A'}</td>
                <td>${game.game_mode || 'N/A'}</td>
                <td>${game.game_number == 1 ? game.player_score : '-'}</td>
                <td>${game.game_number == 2 ? game.player_score : '-'}</td>
                <td>${game.game_number == 3 ? game.player_score : '-'}</td>
                <td>${game.game_number == 4 ? game.player_score : '-'}</td>
                <td>${game.game_number == 5 ? game.player_score : '-'}</td>
                <td><strong>${game.player_score || 0}</strong></td>
              `;
              gamesTableBody.appendChild(row);
              successCount++;
            });
            
            console.log('✅ Successfully added ' + successCount + ' game rows to table');
            
          } catch (error) {
            console.error('❌ Error displaying games:', error);
            gamesTableBody.innerHTML = '<tr><td colspan="8" class="text-center text-danger">Error displaying games: ' + error.message + '</td></tr>';
          }
        } else {
          console.log('No games found or games not an array, showing empty message');
          gamesTableBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">No games recorded</td></tr>';
        }
      } else {
        console.error('Table element detailPlayerGamesTable not found in DOM!');
      }
      
      // Update avatar - use profile picture if available, otherwise template avatar based on user ID
      const basePath = (typeof BASE_PATH !== 'undefined') ? BASE_PATH : '';
      let profilePicUrl;
      if (user.profile_picture && user.profile_picture !== '' && user.profile_picture !== null) {
        profilePicUrl = basePath + '/uploads/profile_pictures/' + user.profile_picture;
      } else {
        // Use template avatars (user-1.jpg through user-8.jpg) based on user ID
        const avatarNumber = ((user.user_id - 1) % 8) + 1;
        profilePicUrl = basePath + '/assets/images/profile/user-' + avatarNumber + '.jpg';
      }
      
      // Update both avatar elements (if they exist)
      const viewUserAvatar = document.getElementById('viewUserAvatar');
      const detailPlayerAvatar = document.getElementById('detailPlayerAvatar');
      
      if (viewUserAvatar) {
        viewUserAvatar.src = profilePicUrl;
      }
      if (detailPlayerAvatar) {
        detailPlayerAvatar.src = profilePicUrl;
      }
      
      // Also populate detailPlayer modal fields if they exist
      const detailPlayerName = document.getElementById('detailPlayerName');
      const detailPlayerEmail = document.getElementById('detailPlayerEmail');
      const detailPlayerPhone = document.getElementById('detailPlayerPhone');
      const detailPlayerGames = document.getElementById('detailPlayerGames');
      const detailPlayerBestScore = document.getElementById('detailPlayerBestScore');
      const detailPlayerAverage = document.getElementById('detailPlayerAverage');
      const detailPlayerJoinDate = document.getElementById('detailPlayerJoinDate');
      const detailPlayerSkill = document.getElementById('detailPlayerSkill');
      const detailPlayerStatus = document.getElementById('detailPlayerStatus');
      
      if (detailPlayerName) detailPlayerName.textContent = username;
      if (detailPlayerEmail) detailPlayerEmail.textContent = user.email || 'N/A';
      if (detailPlayerPhone) detailPlayerPhone.textContent = user.phone || 'N/A';
      if (detailPlayerGames) detailPlayerGames.textContent = user.total_games || '0';
      if (detailPlayerBestScore) detailPlayerBestScore.textContent = user.best_score || '0';
      if (detailPlayerAverage) detailPlayerAverage.textContent = user.avg_score ? parseFloat(user.avg_score).toFixed(1) : '0.0';
      if (detailPlayerJoinDate) {
        const joinDate = user.created_at ? new Date(user.created_at).toLocaleDateString('en-US', { 
          year: 'numeric', 
          month: 'numeric', 
          day: 'numeric' 
        }) : 'N/A';
        detailPlayerJoinDate.textContent = joinDate;
      }
      
      // Set skill level with proper badge styling
      if (detailPlayerSkill) {
        const skillLevel = user.skill_level || 'N/A';
        detailPlayerSkill.textContent = skillLevel.charAt(0).toUpperCase() + skillLevel.slice(1);
        
        // Apply appropriate badge color based on skill level
        detailPlayerSkill.className = 'badge';
        if (skillLevel.toLowerCase() === 'beginner') {
          detailPlayerSkill.classList.add('bg-info');
        } else if (skillLevel.toLowerCase() === 'intermediate') {
          detailPlayerSkill.classList.add('bg-warning');
        } else if (skillLevel.toLowerCase() === 'advanced') {
          detailPlayerSkill.classList.add('bg-primary');
        } else if (skillLevel.toLowerCase() === 'elite' || skillLevel.toLowerCase() === 'pro') {
          detailPlayerSkill.classList.add('bg-success');
        } else {
          detailPlayerSkill.classList.add('bg-secondary');
        }
      }
      
      // Set status with proper badge styling
      if (detailPlayerStatus) {
        const status = user.status || 'Unknown';
        detailPlayerStatus.textContent = status;
        
        // Apply appropriate badge color based on status
        detailPlayerStatus.className = 'badge ms-2';
        if (status.toLowerCase() === 'active') {
          detailPlayerStatus.classList.add('bg-success');
        } else if (status.toLowerCase() === 'inactive') {
          detailPlayerStatus.classList.add('bg-warning');
        } else if (status.toLowerCase() === 'suspended') {
          detailPlayerStatus.classList.add('bg-danger');
        } else {
          detailPlayerStatus.classList.add('bg-secondary');
        }
      }
      
      // Populate recent games
      const gamesTable = document.getElementById('viewUserGamesTable');
      if (user.recent_games && user.recent_games.length > 0) {
        gamesTable.innerHTML = user.recent_games.map(game => `
          <tr>
            <td>${new Date(game.game_date).toLocaleDateString()}</td>
            <td><span class="badge bg-primary">${game.game_mode}</span></td>
            <td>${game.player_score}</td>
            <td>${game.team_name || 'Solo'}</td>
            <td>${game.lane_number}</td>
        </tr>
      `).join('');
      } else {
        gamesTable.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No recent games</td></tr>';
      }
    }

    function populateEditModal(user) {
      console.log('Populating edit modal with user:', user);
      
      // Basic Information
      document.getElementById('editUserId').value = user.user_id;
      document.getElementById('editUsername').value = user.username || '';
      document.getElementById('editEmail').value = user.email || '';
      document.getElementById('editFirstName').value = user.first_name || '';
      document.getElementById('editLastName').value = user.last_name || '';
      document.getElementById('editPhone').value = user.phone || '';
      
      // Profile Picture - construct URL directly
      const basePath = (typeof BASE_PATH !== 'undefined') ? BASE_PATH : '';
      let profilePicUrl = basePath + '/assets/images/profile/user-1.jpg'; // Default
      if (user.profile_picture) {
        profilePicUrl = basePath + '/uploads/profile_pictures/' + user.profile_picture;
      } else if (user.user_id) {
        // Use template avatar based on user ID
        const avatarNum = ((user.user_id - 1) % 8) + 1;
        profilePicUrl = basePath + '/assets/images/profile/user-' + avatarNum + '.jpg';
      }
      document.getElementById('editUserAvatar').src = profilePicUrl;
      
      // Skill and Status
      document.getElementById('editSkillLevel').value = user.skill_level || 'Beginner';
      document.getElementById('editStatus').value = user.status || 'Active';
      
      // Join Date (readonly)
      if (user.created_at) {
        const joinDate = new Date(user.created_at);
        document.getElementById('editJoinDate').value = joinDate.toISOString().split('T')[0];
      }
      
      // Statistics (readonly)
      document.getElementById('editGamesPlayed').value = user.total_games || 0;
      document.getElementById('editBestScore').value = user.best_score || 0;
      document.getElementById('editAverageScore').value = user.avg_score ? parseFloat(user.avg_score).toFixed(1) : 0.0;
      
      // Team
      document.getElementById('editTeamName').value = user.team_name || '';
    }

    function editUserFromView() {
      $('#userDetailsModal').modal('hide');
      setTimeout(() => {
        editUser(document.getElementById('editUserId').value);
      }, 300);
    }

    // Password Change Functions
    function changeUserPassword(userId, username) {
      document.getElementById('changePasswordUserId').value = userId;
      document.getElementById('changePasswordUsername').value = username;
      document.getElementById('newPassword').value = '';
      document.getElementById('confirmPassword').value = '';
      
      const modal = new bootstrap.Modal(document.getElementById('changePasswordModal'));
      modal.show();
    }

    function confirmPasswordChange() {
      const newPassword = document.getElementById('newPassword').value;
      const confirmPassword = document.getElementById('confirmPassword').value;
      const userId = document.getElementById('changePasswordUserId').value;
      
      // Client-side validation
      if (!newPassword) {
        showNotification('Please enter a new password', 'error');
        return;
      }
      
      if (newPassword.length < 6) {
        showNotification('Password must be at least 6 characters long', 'error');
        return;
      }
      
      if (newPassword !== confirmPassword) {
        showNotification('Passwords do not match', 'error');
        return;
      }
      
      // Proceed with password change
      const formData = new FormData();
      formData.append('action', 'change_password');
      formData.append('user_id', userId);
      formData.append('new_password', newPassword);
      formData.append('confirm_password', confirmPassword);
      
      fetch('ajax/user-crud.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showNotification(data.message, 'success');
          const modal = bootstrap.Modal.getInstance(document.getElementById('changePasswordModal'));
          modal.hide();
        } else {
          showNotification(data.message, 'error');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        showNotification('An error occurred while changing the password', 'error');
      });
    }

    function exportUsers() {
      try {
        showNotification('Preparing user export...', 'info');
        
        // Create a temporary form to submit the export request
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'ajax/export-users-csv.php';
        form.target = '_blank';
        
        // Submit the form
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
        
        // Show success notification
        setTimeout(() => {
          showNotification('User export downloaded successfully!', 'success');
        }, 1000);
        
      } catch (error) {
        console.error('Export error:', error);
        showNotification('Error exporting users: ' + error.message, 'error');
      }
    }

    function refreshUsers() {
      location.reload();
    }

    async function saveUserHdcp(userId, button) {
      const input = button.closest('.input-group').querySelector('.user-hdcp-pins');
      const value = input.value.trim();
      if (!/^\d+$/.test(value) || Number(value) > 4294967295) {
        showNotification('Enter a whole number between 0 and 4,294,967,295.', 'danger');
        return;
      }

      button.disabled = true;
      try {
        const response = await fetch('ajax/user-crud.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/x-www-form-urlencoded'},
          body: new URLSearchParams({
            action: 'update_default_hdcp',
            user_id: String(userId),
            hdcp_pins_per_game: value
          })
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || 'Unable to save player HDCP.');
        }
        showNotification(result.message, 'success');
      } catch (error) {
        showNotification(error.message, 'danger');
      } finally {
        button.disabled = false;
      }
    }

    function clearFilters() {
      document.getElementById('userSearch').value = '';
      document.getElementById('skillFilter').value = '';
      document.getElementById('statusFilter').value = '';
    }

    // Form submission handlers - moved to DOMContentLoaded

    // Create user form handler - moved to DOMContentLoaded

    // Initialize page
    document.addEventListener('DOMContentLoaded', function() {
      // Page is ready - PHP data is already loaded
      
      // Set up edit form listener
      const editForm = document.getElementById('editUserForm');
      if (editForm) {
        editForm.addEventListener('submit', function(e) {
          e.preventDefault();
          
          const formData = new FormData(this);
          formData.append('action', 'update');
          
          // Add profile picture file if selected
          const profilePicInput = document.getElementById('editProfilePicture');
          if (profilePicInput && profilePicInput.files.length > 0) {
            formData.append('profile_picture', profilePicInput.files[0]);
          }
          
          // Show loading state
          const submitBtn = this.querySelector('button[type="submit"]');
          const originalText = submitBtn.textContent;
          submitBtn.textContent = 'Updating...';
          submitBtn.disabled = true;
          
          fetch('ajax/user-crud.php', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              showNotification('User updated successfully!', 'success');
              // Close modal using Bootstrap's native method
              const modal = bootstrap.Modal.getInstance(document.getElementById('editUserModal'));
              if (modal) {
                modal.hide();
              }
              
              // Refresh the page after a short delay
              setTimeout(() => {
                location.reload();
              }, 500);
            } else {
              showNotification('Error: ' + data.message, 'error');
            }
          })
          .catch(error => {
            showNotification('An error occurred while updating user', 'error');
          })
          .finally(() => {
            // Restore button state
            submitBtn.textContent = originalText;
            submitBtn.disabled = false;
          });
        });
      }
      
      // Set up create user form listener
      const createForm = document.getElementById('createUserForm');
      if (createForm) {
        createForm.addEventListener('submit', function(e) {
          e.preventDefault();
          
          const formData = new FormData(this);
          formData.append('action', 'create');
          
          // Show loading state
          const submitBtn = this.querySelector('button[type="submit"]');
          const originalText = submitBtn.textContent;
          submitBtn.textContent = 'Creating...';
          submitBtn.disabled = true;
          
          fetch('ajax/user-crud.php', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              showNotification('User created successfully!', 'success');
              // Close modal using Bootstrap's native method
              const modal = bootstrap.Modal.getInstance(document.getElementById('createUserModal'));
              if (modal) {
                modal.hide();
              }
              this.reset(); // Reset form
              
              // Delay refresh to allow modal to close
              setTimeout(() => {
                location.reload();
              }, 500);
            } else {
              showNotification('Error: ' + data.message, 'error');
            }
          })
          .catch(error => {
            showNotification('An error occurred while creating user', 'error');
          })
          .finally(() => {
            // Restore button state
            submitBtn.textContent = originalText;
            submitBtn.disabled = false;
          });
        });
      }
    });




    // All old functions removed - using PHP data only

    // Search and filter functionality
    function filterUsers() {
      const searchTerm = document.getElementById('userSearch').value.toLowerCase();
      const skillFilter = document.getElementById('skillFilter').value;
      const statusFilter = document.getElementById('statusFilter').value;
      
      const rows = document.querySelectorAll('#usersTableBody tr');
      
      rows.forEach(row => {
        const name = row.cells[1]?.textContent.toLowerCase() || '';
        const email = row.cells[2]?.textContent.toLowerCase() || '';
        const skill = row.cells[4]?.textContent.toLowerCase() || '';
        const status = row.cells[5]?.textContent.toLowerCase() || '';
        
        const matchesSearch = searchTerm === '' || 
          name.includes(searchTerm) || 
          email.includes(searchTerm);
        
        const matchesSkill = skillFilter === '' || skill.includes(skillFilter.toLowerCase());
        const matchesStatus = statusFilter === '' || status.includes(statusFilter.toLowerCase());
        
        if (matchesSearch && matchesSkill && matchesStatus) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });
    }
    
    // Add event listeners for search and filters
    document.getElementById('userSearch').addEventListener('input', filterUsers);
    document.getElementById('skillFilter').addEventListener('change', filterUsers);
    document.getElementById('statusFilter').addEventListener('change', filterUsers);
    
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

    // =====================================================
    // TEAMS & LOGOS MANAGEMENT
    // =====================================================
    let pendingTeamSelectId = null;

    function openManageTeamsModal(selectElementId = null) {
      pendingTeamSelectId = selectElementId;
      const modalEl = document.getElementById('manageTeamsModal');
      if (!modalEl) return;
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();
      loadTeamsList();
    }

    function escapeTeamHtml(str) {
      return String(str || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function refreshTeamDropdowns(teams, selectTeamName = null) {
      ['createTeamName', 'editTeamName'].forEach(selectId => {
        const selectEl = document.getElementById(selectId);
        if (!selectEl) return;
        const prevVal = selectEl.value;
        selectEl.innerHTML = '<option value="">No Team</option>';
        teams.forEach(t => {
          const opt = document.createElement('option');
          opt.value = t.team_name;
          opt.textContent = t.team_name;
          selectEl.appendChild(opt);
        });
        if (selectTeamName && pendingTeamSelectId === selectId) {
          selectEl.value = selectTeamName;
        } else {
          selectEl.value = prevVal;
        }
      });
    }

    function renderTeamsList(teams) {
      const tbody = document.getElementById('manageTeamsTableBody');
      if (!tbody) return;
      if (!Array.isArray(teams) || teams.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No teams created yet</td></tr>';
        return;
      }
      tbody.innerHTML = teams.map(team => {
        const logoHtml = team.logo_url
          ? `<img src="${escapeTeamHtml(team.logo_url)}?v=${Date.now()}" alt="${escapeTeamHtml(team.team_name)}" class="rounded border" width="36" height="36" style="object-fit: cover;">`
          : `<span class="d-inline-flex align-items-center justify-content-center rounded border bg-light text-muted" style="width: 36px; height: 36px;"><i class="ti ti-shield"></i></span>`;
        return `
          <tr>
            <td>${logoHtml}</td>
            <td class="fw-semibold">${escapeTeamHtml(team.team_name)}</td>
            <td><span class="text-muted">${Number(team.member_count) || 0} active</span></td>
            <td class="text-end">
              <label class="btn btn-outline-secondary btn-sm mb-0" style="cursor: pointer;">
                <i class="ti ti-upload me-1"></i>${team.logo_url ? 'Change Logo' : 'Add Logo'}
                <input type="file" class="d-none" accept="image/jpeg,image/png,image/gif,image/webp" onchange="uploadExistingTeamLogo(${Number(team.team_id)}, this)">
              </label>
            </td>
          </tr>
        `;
      }).join('');
    }

    async function loadTeamsList() {
      try {
        const form = new FormData();
        form.append('action', 'list_teams');
        const res = await fetch('ajax/team-management.php', { method: 'POST', body: form });
        const data = await res.json();
        if (data.success) {
          renderTeamsList(data.teams);
          refreshTeamDropdowns(data.teams);
        }
      } catch (e) {
        console.error('Failed to load teams:', e);
      }
    }

    async function uploadExistingTeamLogo(teamId, fileInput) {
      if (!fileInput || !fileInput.files || !fileInput.files[0]) return;
      const form = new FormData();
      form.append('action', 'update_team_logo');
      form.append('team_id', teamId);
      form.append('team_logo', fileInput.files[0]);
      try {
        const res = await fetch('ajax/team-management.php', { method: 'POST', body: form });
        const data = await res.json();
        if (data.success) {
          showNotification(data.message, 'success');
          renderTeamsList(data.teams);
          refreshTeamDropdowns(data.teams);
        } else {
          showNotification(data.message || 'Failed to upload logo', 'error');
        }
      } catch (e) {
        showNotification('Failed to upload team logo', 'error');
      } finally {
        fileInput.value = '';
      }
    }

    document.addEventListener('DOMContentLoaded', function() {
      const logoInput = document.getElementById('newTeamLogo');
      const previewImg = document.getElementById('newTeamLogoPreview');
      const placeholderIcon = document.getElementById('newTeamLogoPlaceholder');
      if (logoInput && previewImg && placeholderIcon) {
        logoInput.addEventListener('change', function() {
          const file = this.files && this.files[0];
          if (file) {
            const reader = new FileReader();
            reader.onload = e => {
              previewImg.src = e.target.result;
              previewImg.style.display = 'block';
              placeholderIcon.style.display = 'none';
            };
            reader.readAsDataURL(file);
          } else {
            previewImg.src = '';
            previewImg.style.display = 'none';
            placeholderIcon.style.display = '';
          }
        });
      }

      const createTeamForm = document.getElementById('createTeamForm');
      if (createTeamForm) {
        createTeamForm.addEventListener('submit', async function(e) {
          e.preventDefault();
          const btn = document.getElementById('createTeamSubmitBtn');
          const origHtml = btn.innerHTML;
          btn.disabled = true;
          btn.innerHTML = '<i class="ti ti-loader me-1"></i>Creating...';
          try {
            const form = new FormData(createTeamForm);
            form.append('action', 'create_team');
            const res = await fetch('ajax/team-management.php', { method: 'POST', body: form });
            const data = await res.json();
            if (data.success) {
              showNotification(data.message, 'success');
              createTeamForm.reset();
              if (previewImg) { previewImg.src = ''; previewImg.style.display = 'none'; }
              if (placeholderIcon) placeholderIcon.style.display = '';
              renderTeamsList(data.teams);
              refreshTeamDropdowns(data.teams, data.team ? data.team.team_name : null);
              if (pendingTeamSelectId) {
                const modalEl = document.getElementById('manageTeamsModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
                pendingTeamSelectId = null;
              }
            } else {
              showNotification(data.message || 'Failed to create team', 'error');
            }
          } catch (err) {
            showNotification('Failed to create team', 'error');
          } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
          }
        });
      }
    });
  </script>

  <?php include 'modals/user-management-modals.php'; ?>

</body>

</html>
