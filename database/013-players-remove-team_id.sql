ALTER TABLE players
    DROP FOREIGN KEY fk_players_team,
    DROP INDEX idx_players_team,
    DROP COLUMN team_id;
