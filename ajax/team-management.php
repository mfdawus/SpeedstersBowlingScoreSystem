<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    require_once __DIR__ . '/../database.php';
    require_once __DIR__ . '/../includes/auth.php';
    require_once __DIR__ . '/../includes/team-management.php';

    if (!isset($_SESSION['user_id'])) {
        throw new Exception('User not logged in');
    }

    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $adminOnly = ['create_team', 'update_team_logo'];
    if (in_array($action, $adminOnly, true) && ($_SESSION['user_role'] ?? '') !== 'Admin') {
        throw new Exception('Admin access required');
    }

    switch ($action) {
        case 'list_teams':
            $response = [
                'success' => true,
                'teams' => getAllTeamsWithLogos(),
            ];
            break;

        case 'create_team':
            $teamName = $_POST['team_name'] ?? '';
            $logoFile = $_FILES['team_logo'] ?? null;
            $created = createTeamWithLogo($teamName, $logoFile, (int)$_SESSION['user_id']);
            $response = [
                'success' => true,
                'message' => 'Team "' . $created['team_name'] . '" created.',
                'team' => $created,
                'teams' => getAllTeamsWithLogos(),
            ];
            break;

        case 'update_team_logo':
            $teamId = $_POST['team_id'] ?? 0;
            $logoFile = $_FILES['team_logo'] ?? [];
            $updated = updateTeamLogo($teamId, $logoFile);
            $response = [
                'success' => true,
                'message' => 'Logo updated for "' . $updated['team_name'] . '".',
                'team' => $updated,
                'teams' => getAllTeamsWithLogos(),
            ];
            break;

        default:
            $response['message'] = 'Invalid action';
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

ob_clean();
echo json_encode($response);
exit;
