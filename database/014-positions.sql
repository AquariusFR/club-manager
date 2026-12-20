ALTER TABLE players DROP FOREIGN KEY fk_players_position;

ALTER TABLE players
    ADD CONSTRAINT fk_players_position
        FOREIGN KEY (position) REFERENCES position (abbreviation)
        ON DELETE RESTRICT ON UPDATE CASCADE;