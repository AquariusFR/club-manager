<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/database.php';

function assign_player(string $relation, array $params): never
{
    $relations = [
        'category' => [
            'parent_table' => 'categories',
            'join_table' => 'player_category',
            'parent_column' => 'category_id',
            'not_found_code' => 'CATEGORY_NOT_FOUND',
            'not_found_message' => 'Catégorie introuvable.',
            'id_error_code' => 'INVALID_CATEGORY_ID',
        ],
        'team' => [
            'parent_table' => 'teams',
            'join_table' => 'team_players',
            'parent_column' => 'team_id',
            'not_found_code' => 'TEAM_NOT_FOUND',
            'not_found_message' => 'Équipe introuvable.',
            'id_error_code' => 'INVALID_TEAM_ID',
        ],
    ];

    if (!isset($relations[$relation])) {
        api_error('INVALID_RELATION', 'Type d’affectation invalide.', 400);
    }

    if (count($params) !== 2) {
        api_error('INVALID_ROUTE', 'Route API invalide.', 400);
    }

    $playerId = assign_player_id($params[0], 'INVALID_PLAYER_ID');
    $parentId = assign_player_id($params[1], $relations[$relation]['id_error_code']);
    $config = $relations[$relation];

    try {
        $db = database();
        $db->beginTransaction();

        $playerQuery = $db->prepare(
            'SELECT id FROM players WHERE id = :id FOR UPDATE'
        );
        $playerQuery->execute(['id' => $playerId]);

        if ($playerQuery->fetchColumn() === false) {
            $db->rollBack();
            api_error('PLAYER_NOT_FOUND', 'Joueur introuvable.', 404);
        }

        $parentQuery = $db->prepare(
            "SELECT id FROM {$config['parent_table']} WHERE id = :id FOR UPDATE"
        );
        $parentQuery->execute(['id' => $parentId]);

        if ($parentQuery->fetchColumn() === false) {
            $db->rollBack();
            api_error(
                $config['not_found_code'],
                $config['not_found_message'],
                404
            );
        }

        $delete = $db->prepare(
            "DELETE FROM {$config['join_table']} WHERE player_id = :player_id"
        );
        $delete->execute(['player_id' => $playerId]);

        $insert = $db->prepare(
            "INSERT INTO {$config['join_table']} (player_id, {$config['parent_column']})
             VALUES (:player_id, :parent_id)"
        );
        $insert->execute([
            'player_id' => $playerId,
            'parent_id' => $parentId,
        ]);

        $db->commit();
        api_response([
            'player_id' => $playerId,
            $relation . '_id' => $parentId,
        ]);
    } catch (PDOException $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Player assignment failed: ' . $e->getMessage());
        api_error('PLAYER_ASSIGNMENT_FAILED', 'L’affectation du joueur a échoué.', 500);
    } catch (RuntimeException $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Player assignment database unavailable: ' . $e->getMessage());
        api_error('DATABASE_UNAVAILABLE', 'La base de données est indisponible.', 500);
    }
}

function assign_player_id(string $value, string $errorCode): int
{
    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($id === false) {
        api_error($errorCode, 'Un identifiant doit être un entier positif.', 400);
    }

    return $id;
}
