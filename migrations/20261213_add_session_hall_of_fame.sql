CREATE TABLE IF NOT EXISTS session_hall_of_fame (
    hof_id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL UNIQUE,
    champion_name VARCHAR(120) DEFAULT NULL,
    champion_photo VARCHAR(255) DEFAULT NULL,
    runner_up_name VARCHAR(120) DEFAULT NULL,
    runner_up_photo VARCHAR(255) DEFAULT NULL,
    second_runner_up_name VARCHAR(120) DEFAULT NULL,
    second_runner_up_photo VARCHAR(255) DEFAULT NULL,
    group_caption VARCHAR(255) DEFAULT NULL,
    group_photo VARCHAR(255) DEFAULT NULL,
    updated_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_hof_session FOREIGN KEY (session_id) REFERENCES game_sessions(session_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
