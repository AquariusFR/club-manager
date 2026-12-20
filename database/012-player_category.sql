CREATE TABLE
    player_category (
        player_id INT NOT NULL,
        category_id INT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (player_id, category_id),
        UNIQUE KEY uk_player_category_player (player_id),
        KEY idx_player_category_category (category_id),
        CONSTRAINT fk_player_category_player FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_player_category_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE ON UPDATE CASCADE
    );