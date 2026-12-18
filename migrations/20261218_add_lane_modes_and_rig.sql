-- Add lane_selection_mode and team_representatives to game_sessions
-- Add rigged_lane_number to session_participants
ALTER TABLE game_sessions
  ADD COLUMN IF NOT EXISTS lane_selection_mode ENUM('player_spin', 'admin_auto', 'team_rep_spin') NOT NULL DEFAULT 'player_spin' AFTER lane_selection_open,
  ADD COLUMN IF NOT EXISTS team_representatives TEXT DEFAULT NULL AFTER lane_selection_mode;

ALTER TABLE session_participants
  ADD COLUMN IF NOT EXISTS rigged_lane_number INT(11) DEFAULT NULL AFTER lane_number;

-- Backfill lane_selection_mode from existing lane_selection_open values
UPDATE game_sessions
SET lane_selection_mode = CASE WHEN lane_selection_open = 0 THEN 'admin_auto' ELSE 'player_spin' END;
