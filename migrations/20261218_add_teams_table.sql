-- Add teams table to store team names and uploaded team logos
CREATE TABLE IF NOT EXISTS teams (
    team_id INT AUTO_INCREMENT PRIMARY KEY,
    team_name VARCHAR(100) NOT NULL UNIQUE,
    logo_path VARCHAR(255) DEFAULT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed existing distinct team names from users
INSERT IGNORE INTO teams (team_name)
SELECT DISTINCT TRIM(team_name)
FROM users
WHERE team_name IS NOT NULL AND TRIM(team_name) <> '';
