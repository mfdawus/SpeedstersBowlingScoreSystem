<?php
require_once 'includes/auth.php';
require_once 'includes/hall-of-fame.php';

requireLogin();
$currentUser = getCurrentUser();
$hofSessions = getAllHallOfFameSessions(24);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Venoms Champion's Legacy - VIPERS VENOMS Bowling System</title>
  <link rel="shortcut icon" type="image/x-icon" href="./assets/images/logos/favicon.ico" />
  <link rel="stylesheet" href="./assets/css/styles.min.css" />
  <link rel="stylesheet" href="./assets/css/vipersvenoms-theme.css" />
  <style>
    .hof-session-card {
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-radius: 14px;
      background: #FFFFFF;
    }
    .hof-photo-frame {
      aspect-ratio: 4 / 3;
      background: #F1F5F9;
      border-radius: 10px;
      overflow: hidden;
      border: 1px solid rgba(15, 23, 42, 0.08);
    }
    .hof-photo-frame img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }
    .hof-group-frame {
      aspect-ratio: 16 / 7;
      background: #F1F5F9;
      border-radius: 12px;
      overflow: hidden;
      border: 1px solid rgba(15, 23, 42, 0.08);
    }
    .hof-group-frame img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php include 'includes/app-topstrip.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    <div class="body-wrapper">
      <?php include 'includes/header.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid" style="margin-top: 30px;">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
              <h4 class="mb-1">Venoms Champion's Legacy</h4>
              <p class="text-muted mb-0 small">Champions, podium finishers, and group photos from completed sessions.</p>
            </div>
            <?php if (($_SESSION['user_role'] ?? '') === 'Admin'): ?>
            <a href="./admin-session-management.php" class="btn btn-outline-primary btn-sm">
              <i class="ti ti-upload me-1"></i>Manage Photos
            </a>
            <?php endif; ?>
          </div>

          <?php if (empty($hofSessions)): ?>
          <div class="card">
            <div class="card-body text-center py-5 text-muted">
              <i class="ti ti-trophy fs-1 d-block mb-2"></i>
              <h6 class="text-muted">No Venoms Champion's Legacy photos yet</h6>
              <p class="mb-0 small">Photos uploaded by admins after a session ends will appear here.</p>
            </div>
          </div>
          <?php else: ?>
          <div class="d-flex flex-column gap-4">
            <?php foreach ($hofSessions as $hof): ?>
              <?php
                $dateLabel = !empty($hof['session_date']) ? date('M j, Y', strtotime($hof['session_date'])) : '';
                $podium = [
                  ['label' => '1st — Champion', 'name' => $hof['champion_name'], 'photo' => $hof['champion_photo'], 'badge' => 'bg-primary'],
                  ['label' => '2nd — Runner Up', 'name' => $hof['runner_up_name'], 'photo' => $hof['runner_up_photo'], 'badge' => 'bg-secondary'],
                  ['label' => '3rd — 2nd Runner Up', 'name' => $hof['second_runner_up_name'], 'photo' => $hof['second_runner_up_photo'], 'badge' => 'bg-dark'],
                ];
              ?>
              <section class="hof-session-card p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-3 border-bottom">
                  <div>
                    <h5 class="mb-0"><?php echo htmlspecialchars($hof['session_name']); ?></h5>
                    <small class="text-muted">
                      <?php echo htmlspecialchars($dateLabel); ?> &middot; <?php echo htmlspecialchars(ucfirst($hof['game_mode'])); ?>
                    </small>
                  </div>
                </div>

                <?php if (!empty($hof['group_photo'])): ?>
                <div class="mb-4">
                  <div class="hof-group-frame mb-2">
                    <img src="uploads/hall_of_fame/<?php echo htmlspecialchars($hof['group_photo']); ?>" alt="Group Photo">
                  </div>
                  <?php if (!empty($hof['group_caption'])): ?>
                  <small class="text-muted"><?php echo htmlspecialchars($hof['group_caption']); ?></small>
                  <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="row g-3">
                  <?php foreach ($podium as $slot): ?>
                    <?php if (empty($slot['photo']) && empty($slot['name'])) continue; ?>
                    <div class="col-12 col-md-4">
                      <div class="border rounded p-3 h-100">
                        <span class="badge <?php echo $slot['badge']; ?> mb-2"><?php echo $slot['label']; ?></span>
                        <?php if (!empty($slot['photo'])): ?>
                        <div class="hof-photo-frame mb-2">
                          <img src="uploads/hall_of_fame/<?php echo htmlspecialchars($slot['photo']); ?>" alt="<?php echo htmlspecialchars($slot['label']); ?>">
                        </div>
                        <?php endif; ?>
                        <div class="fw-semibold">
                          <?php echo !empty($slot['name']) ? htmlspecialchars($slot['name']) : '—'; ?>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </section>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <script src="./assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="./assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="./assets/js/sidebarmenu.js"></script>
  <script src="./assets/js/app.min.js"></script>
  <script src="./assets/libs/simplebar/dist/simplebar.js"></script>
</body>

</html>
