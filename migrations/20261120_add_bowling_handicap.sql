ALTER TABLE game_sessions
  ADD COLUMN hdcp_evaluation_start DATE NULL,
  ADD COLUMN hdcp_evaluation_end DATE NULL,
  ADD COLUMN hdcp_threshold_total INT UNSIGNED NULL,
  ADD COLUMN hdcp_free_pins_per_game INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN hdcp_status ENUM('Disabled', 'Draft', 'Approved', 'Locked') NOT NULL DEFAULT 'Disabled';

CREATE TABLE session_handicaps (
  handicap_id INT NOT NULL AUTO_INCREMENT,
  session_id INT NOT NULL,
  subject_type ENUM('Player', 'Duo', 'Team') NOT NULL,
  subject_key VARCHAR(100) NOT NULL,
  evaluation_start DATE NOT NULL,
  evaluation_end DATE NOT NULL,
  evaluation_total INT UNSIGNED NOT NULL DEFAULT 0,
  threshold_total INT UNSIGNED NOT NULL,
  hdcp_pins_per_game INT UNSIGNED NOT NULL DEFAULT 0,
  decision ENUM('Pending', 'Approved', 'Locked') NOT NULL DEFAULT 'Pending',
  is_override TINYINT(1) NOT NULL DEFAULT 0,
  override_reason VARCHAR(255) DEFAULT NULL,
  approved_by INT(11) DEFAULT NULL,
  approved_at DATETIME DEFAULT NULL,
  locked_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (handicap_id),
  UNIQUE KEY uq_session_handicap_subject (session_id, subject_type, subject_key),
  KEY idx_session_handicap_approver (approved_by),
  CONSTRAINT fk_session_handicap_session
    FOREIGN KEY (session_id) REFERENCES game_sessions (session_id) ON DELETE CASCADE,
  CONSTRAINT fk_session_handicap_approver
    FOREIGN KEY (approved_by) REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE game_scores
  ADD COLUMN scratch_score INT NULL AFTER player_score,
  ADD COLUMN hdcp_applied INT UNSIGNED NOT NULL DEFAULT 0 AFTER scratch_score,
  ADD COLUMN hdcp_award_id INT NULL AFTER hdcp_applied,
  ADD KEY idx_game_scores_hdcp_award (hdcp_award_id),
  ADD CONSTRAINT fk_game_scores_hdcp_award
    FOREIGN KEY (hdcp_award_id) REFERENCES session_handicaps (handicap_id) ON DELETE SET NULL;

UPDATE game_scores
SET scratch_score = player_score
WHERE scratch_score IS NULL;

ALTER TABLE game_scores
  MODIFY COLUMN scratch_score INT NOT NULL;
