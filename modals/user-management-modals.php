<!-- View User Modal -->
<div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="viewUserModalLabel">User Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-4 text-center">
            <img id="viewUserAvatar" src="<?php echo (defined('BASE_PATH') ? BASE_PATH : '') . '/assets/images/profile/user-1.jpg'; ?>" alt="User Avatar" class="rounded-circle mb-3" width="100" height="100" style="object-fit: cover;">
            <h5 id="viewUserName" class="mb-1"></h5>
            <p id="viewUserTeam" class="text-muted mb-0"></p>
          </div>
          <div class="col-md-8">
            <div class="row mb-3">
              <div class="col-sm-4"><strong>Username:</strong></div>
              <div class="col-sm-8" id="viewUserUsername"></div>
            </div>
            <div class="row mb-3">
              <div class="col-sm-4"><strong>Email:</strong></div>
              <div class="col-sm-8" id="viewUserEmail"></div>
            </div>
            <div class="row mb-3">
              <div class="col-sm-4"><strong>Phone:</strong></div>
              <div class="col-sm-8" id="viewUserPhone"></div>
            </div>
            <div class="row mb-3">
              <div class="col-sm-4"><strong>Skill Level:</strong></div>
              <div class="col-sm-8" id="viewUserSkill"></div>
            </div>
            <div class="row mb-3">
              <div class="col-sm-4"><strong>Status:</strong></div>
              <div class="col-sm-8" id="viewUserStatus"></div>
            </div>
            <div class="row mb-3">
              <div class="col-sm-4"><strong>Games Played:</strong></div>
              <div class="col-sm-8" id="viewUserGames"></div>
            </div>
            <div class="row mb-3">
              <div class="col-sm-4"><strong>Best Score:</strong></div>
              <div class="col-sm-8" id="viewUserBestScore"></div>
            </div>
            <div class="row mb-3">
              <div class="col-sm-4"><strong>Average Score:</strong></div>
              <div class="col-sm-8" id="viewUserAvgScore"></div>
            </div>
            <div class="row mb-3">
              <div class="col-sm-4"><strong>Joined:</strong></div>
              <div class="col-sm-8" id="viewUserJoined"></div>
            </div>
          </div>
        </div>
        
        <!-- Recent Games -->
        <hr>
        <h6>Recent Games</h6>
        <div class="table-responsive">
          <table class="table table-sm">
            <thead>
              <tr>
                <th>Date</th>
                <th>Mode</th>
                <th>Score</th>
                <th>Team</th>
                <th>Lane</th>
              </tr>
            </thead>
            <tbody id="viewUserGamesTable">
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-warning" onclick="editUserFromView()">
          <i class="ti ti-edit me-2"></i>Edit User
        </button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editUserModalLabel">Edit Player Information</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="editUserForm">
        <div class="modal-body">
          <input type="hidden" id="editUserId" name="user_id">
          
          <!-- Profile Picture Section -->
          <div class="row mb-4">
            <div class="col-12">
              <div class="d-flex align-items-center gap-3 p-3 bg-light rounded">
                <div>
                  <img src="<?php echo (defined('BASE_PATH') ? BASE_PATH : '') . '/assets/images/profile/user-1.jpg'; ?>" alt="Profile Picture" id="editUserAvatar" class="rounded-circle" width="80" height="80" style="object-fit: cover;">
                </div>
                <div class="flex-grow-1">
                  <h6 class="mb-2">Profile Picture</h6>
                  <input type="file" class="form-control form-control-sm" id="editProfilePicture" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                  <small class="text-muted">Max 5MB (JPG, PNG, GIF, WEBP)</small>
                </div>
              </div>
            </div>
          </div>
          
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="editUsername" class="form-label">Username</label>
              <input type="text" class="form-control" id="editUsername" name="username" required>
            </div>
            <div class="col-md-6 mb-3">
              <label for="editEmail" class="form-label">Email Address</label>
              <input type="email" class="form-control" id="editEmail" name="email" required>
            </div>
          </div>
          
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="editFirstName" class="form-label">First Name</label>
              <input type="text" class="form-control" id="editFirstName" name="first_name" required>
            </div>
            <div class="col-md-6 mb-3">
              <label for="editLastName" class="form-label">Last Name</label>
              <input type="text" class="form-control" id="editLastName" name="last_name">
            </div>
          </div>
          
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="editPhone" class="form-label">Phone Number</label>
              <input type="text" class="form-control" id="editPhone" name="phone">
            </div>
            <div class="col-md-6 mb-3">
              <label for="editSkillLevel" class="form-label">Skill Level</label>
              <select class="form-select" id="editSkillLevel" name="skill_level" required>
                <option value="Beginner">Beginner</option>
                <option value="Intermediate">Intermediate</option>
                <option value="Advanced">Advanced</option>
                <option value="Elite">Elite</option>
                <option value="Pro">Professional</option>
              </select>
            </div>
          </div>
          
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="editStatus" class="form-label">Status</label>
              <select class="form-select" id="editStatus" name="status" required>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
                <option value="Suspended">Suspended</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label for="editJoinDate" class="form-label">Join Date</label>
              <input type="date" class="form-control" id="editJoinDate" name="created_at" readonly>
            </div>
          </div>
          
          <div class="row">
            <div class="col-md-4 mb-3">
              <label for="editGamesPlayed" class="form-label">Games Played</label>
              <input type="number" class="form-control" id="editGamesPlayed" name="total_games" readonly>
            </div>
            <div class="col-md-4 mb-3">
              <label for="editBestScore" class="form-label">Best Score</label>
              <input type="number" class="form-control" id="editBestScore" name="best_score" readonly>
            </div>
            <div class="col-md-4 mb-3">
              <label for="editAverageScore" class="form-label">Average Score</label>
              <input type="number" class="form-control" id="editAverageScore" name="avg_score" readonly step="0.1">
            </div>
          </div>
          
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="editTeamName" class="form-label mb-0">Team Name</label>
              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="openManageTeamsModal('editTeamName')">
                <i class="ti ti-plus me-1"></i>New Team
              </button>
            </div>
            <select class="form-select" id="editTeamName" name="team_name">
              <option value="">No Team</option>
              <?php foreach (($allTeamsWithLogos ?? []) as $teamOpt): ?>
                <option value="<?php echo htmlspecialchars($teamOpt['team_name']); ?>">
                  <?php echo htmlspecialchars($teamOpt['team_name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          
          <div class="alert alert-info">
            <i class="ti ti-info-circle me-2"></i>
            <strong>Note:</strong> Statistics (Games Played, Best Score, Average) are calculated automatically from game records.
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-warning">Update Player</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="createUserModalLabel">Add New User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="createUserForm">
        <div class="modal-body">
          <div class="mb-3">
            <label for="createUsername" class="form-label">Username</label>
            <input type="text" class="form-control" id="createUsername" name="username" required>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="createFirstName" class="form-label">First Name</label>
              <input type="text" class="form-control" id="createFirstName" name="first_name" required>
            </div>
            <div class="col-md-6 mb-3">
              <label for="createLastName" class="form-label">Last Name</label>
              <input type="text" class="form-control" id="createLastName" name="last_name">
            </div>
          </div>
          <div class="mb-3">
            <label for="createEmail" class="form-label">Email</label>
            <input type="email" class="form-control" id="createEmail" name="email" required>
          </div>
          <div class="mb-3">
            <label for="createPhone" class="form-label">Phone</label>
            <input type="text" class="form-control" id="createPhone" name="phone">
          </div>
          <div class="mb-3">
            <label for="createPassword" class="form-label">Password</label>
            <input type="password" class="form-control" id="createPassword" name="password" value="password123" required>
            <small class="form-text text-muted">Default password is "password123"</small>
          </div>
          <div class="mb-3">
            <label for="createStatus" class="form-label">Status</label>
            <select class="form-select" id="createStatus" name="status" required>
              <option value="Active">Active</option>
              <option value="Inactive">Inactive</option>
              <option value="Suspended">Suspended</option>
            </select>
          </div>
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="createTeamName" class="form-label mb-0">Team Name</label>
              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="openManageTeamsModal('createTeamName')">
                <i class="ti ti-plus me-1"></i>New Team
              </button>
            </div>
            <select class="form-select" id="createTeamName" name="team_name">
              <option value="">No Team</option>
              <?php foreach (($allTeamsWithLogos ?? []) as $teamOpt): ?>
                <option value="<?php echo htmlspecialchars($teamOpt['team_name']); ?>">
                  <?php echo htmlspecialchars($teamOpt['team_name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Create User</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Create / Manage Teams Modal -->
<div class="modal fade" id="manageTeamsModal" tabindex="-1" aria-labelledby="manageTeamsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="manageTeamsModalLabel">Teams &amp; Logos</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="createTeamForm" enctype="multipart/form-data" class="border rounded p-3 mb-4 bg-light">
          <h6 class="fw-semibold mb-3">Create New Team</h6>
          <div class="row g-3 align-items-center">
            <div class="col-auto">
              <div id="newTeamLogoPreviewWrap" class="rounded border bg-white d-flex align-items-center justify-content-center overflow-hidden" style="width: 56px; height: 56px;">
                <img id="newTeamLogoPreview" src="" alt="Team logo preview" style="width: 56px; height: 56px; object-fit: cover; display: none;">
                <i id="newTeamLogoPlaceholder" class="ti ti-shield text-muted fs-4"></i>
              </div>
            </div>
            <div class="col-md-5">
              <label for="newTeamName" class="form-label mb-1">Team Name</label>
              <input type="text" class="form-control" id="newTeamName" name="team_name" placeholder="e.g. Thunder Rollers" maxlength="100" required>
            </div>
            <div class="col-md-4">
              <label for="newTeamLogo" class="form-label mb-1">Team Logo (Optional)</label>
              <input type="file" class="form-control form-control-sm" id="newTeamLogo" name="team_logo" accept="image/jpeg,image/png,image/gif,image/webp">
            </div>
            <div class="col-12 d-flex justify-content-between align-items-center mt-2">
              <small class="text-muted">JPG, PNG, GIF, or WEBP up to 5MB</small>
              <button type="submit" class="btn btn-primary btn-sm" id="createTeamSubmitBtn">
                <i class="ti ti-plus me-1"></i>Create Team
              </button>
            </div>
          </div>
        </form>

        <h6 class="fw-semibold mb-2">Existing Teams</h6>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead>
              <tr>
                <th style="width: 56px;">Logo</th>
                <th>Team Name</th>
                <th>Members</th>
                <th class="text-end">Update Logo</th>
              </tr>
            </thead>
            <tbody id="manageTeamsTableBody">
              <tr>
                <td colspan="4" class="text-center text-muted py-3">Loading teams...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
