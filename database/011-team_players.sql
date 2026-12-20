CREATE TABLE
    team_players (
        team_id INT NOT NULL,
        player_id INT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (team_id, player_id),
        UNIQUE KEY uk_team_players_player (player_id),
        CONSTRAINT fk_team_players_team FOREIGN KEY (team_id) REFERENCES teams (id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_team_players_player FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE ON UPDATE CASCADE
    );
