<?php
declare(strict_types=1);

require_once __DIR__ . '/data.php';
require_once __DIR__ . '/simpleResource.php';
require_once __DIR__ . '/../../lib/database.php';

function handle(string $method, array $params, string $route = ''): void
{
    $segments = explode('/', trim($route, '/'));

    if ($method === 'POST' && $segments === ['club', 'players']) {
        if ($params !== []) {
            api_error('INVALID_ROUTE', 'Route API invalide.', 400);
        }

        create_player(request_json());
    }

    $players = players_data();

    if (!isset($params[0])) {
        api_error('MISSING_TEAM_ID', 'Identifiant équipe manquant.', 400);
    }

    $teamId = (int) $params[0];

    if (!isset($players[$teamId])) {
        api_error('TEAM_NOT_FOUND', 'Équipe introuvable.', 404);
    }

    $playerId = isset($params[1]) ? (int) $params[1] : null;

    switch ($method) {
        case 'GET':
            if ($playerId === null) {
                api_response(array_values($players[$teamId]));
            }

            if (!isset($players[$teamId][$playerId])) {
                api_error(
                    'PLAYER_NOT_FOUND',
                    'Joueur introuvable dans cette équipe.',
                    404
                );
            }

            api_response($players[$teamId][$playerId]);

        case 'POST':
            if ($playerId !== null) {
                header('Allow: GET, POST, OPTIONS');
                api_error(
                    'METHOD_NOT_ALLOWED',
                    'POST doit être utilisé sur /teams/{teamId}/players.',
                    405
                );
            }

            $body = request_json();

            api_response([
                'message' => 'Création du joueur simulée.',
                'teamId' => $teamId,
                'data' => $body
            ], 201);

        case 'PUT':
            if ($playerId === null) {
                api_error(
                    'MISSING_PLAYER_ID',
                    'Un identifiant joueur est nécessaire pour PUT.',
                    400
                );
            }

            if (!isset($players[$teamId][$playerId])) {
                api_error(
                    'PLAYER_NOT_FOUND',
                    'Joueur introuvable dans cette équipe.',
                    404
                );
            }

            $body = request_json();

            api_response([
                'message' => 'Modification du joueur simulée.',
                'data' => array_merge(
                    $players[$teamId][$playerId],
                    $body
                )
            ]);

        case 'DELETE':
            if ($playerId === null) {
                api_error(
                    'MISSING_PLAYER_ID',
                    'Un identifiant joueur est nécessaire pour DELETE.',
                    400
                );
            }

            if (!isset($players[$teamId][$playerId])) {
                api_error(
                    'PLAYER_NOT_FOUND',
                    'Joueur introuvable dans cette équipe.',
                    404
                );
            }

            api_response(null, 204);

        default:
            header('Allow: GET, POST, PUT, DELETE, OPTIONS');
            api_error(
                'METHOD_NOT_ALLOWED',
                'Méthode HTTP non supportée.',
                405
            );
    }
}

function create_player(array $body): never
{
    $firstName = player_name($body, 'first_name');
    $lastName = player_name($body, 'last_name');
    $position = $body['position'] ?? null;

    if (!is_string($position) || trim($position) === '' || strlen($position) > 50) {
        api_error('INVALID_POSITION', 'Le poste du joueur est invalide.', 400);
    }

    $position = trim($position);
    $licence = $body['licence'] ?? null;
    if (
        $licence !== null
        && (!is_string($licence) || strlen($licence) > 10)
    ) {
        api_error('INVALID_LICENCE', 'Le numéro de licence est invalide.', 400);
    }

    $birthDate = $body['birth_date'] ?? null;
    if ($birthDate !== null && !valid_birth_date($birthDate)) {
        api_error('INVALID_BIRTH_DATE', 'La date de naissance est invalide.', 400);
    }

    try {
        $db = database();
        $positionQuery = $db->prepare(
            'SELECT abbreviation FROM position WHERE abbreviation = :abbreviation LIMIT 1'
        );
        $positionQuery->execute(['abbreviation' => $position]);

        if ($positionQuery->fetchColumn() === false) {
            api_error('INVALID_POSITION', 'Le poste du joueur est inconnu.', 400);
        }

        $insert = $db->prepare(
            'INSERT INTO players
                (first_name, last_name, licence, injury_status, position, birth_date)
             VALUES
                (:first_name, :last_name, :licence, :injury_status, :position, :birth_date)'
        );
        $insert->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'licence' => $licence,
            'injury_status' => 'ok',
            'position' => $position,
            'birth_date' => $birthDate,
        ]);

        api_response([
            'id' => (int) $db->lastInsertId(),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'licence' => $licence,
            'injury_status' => 'ok',
            'position' => $position,
            'birth_date' => $birthDate,
        ], 201);
    } catch (PDOException $e) {
        error_log('Player creation failed: ' . $e->getMessage());
        api_error('PLAYER_CREATION_FAILED', 'l:' . $e->getLine() . ' La création du joueur a échoué.' . $e->getMessage(), 500);
    } catch (RuntimeException $e) {
        error_log('Player database unavailable: ' . $e->getMessage());
        api_error('DATABASE_UNAVAILABLE', 'La base de données est indisponible.', 500);
    }
}

function player_name(array $body, string $field): string
{
    $value = $body[$field] ?? null;
    if (!is_string($value)) {
        api_error('INVALID_PLAYER_NAME', 'Le nom et le prénom sont obligatoires.', 400);
    }

    $value = trim($value);
    $characterCount = preg_match_all('/./us', $value, $characters);
    if (
        $value === ''
        || $characterCount === false
        || $characterCount > 100
        || preg_match('/^[\p{L}\p{M}\p{N} -]+$/uD', $value) !== 1
    ) {
        api_error(
            'INVALID_PLAYER_NAME',
            'Le nom et le prénom ne peuvent contenir que des lettres, chiffres, espaces et tirets.',
            400
        );
    }

    return $value;
}

function valid_birth_date(mixed $value): bool
{
    if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
        return false;
    }

    return checkdate(
        (int) substr($value, 5, 2),
        (int) substr($value, 8, 2),
        (int) substr($value, 0, 4)
    );
}
