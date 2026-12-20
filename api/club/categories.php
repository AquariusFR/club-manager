<?php
declare(strict_types=1);

require_once __DIR__ . '/assignPlayer.php';

function handle(string $method, array $params, string $route = ''): void
{
    $segments = explode('/', trim($route, '/'));

    if ($method !== 'POST') {
        header('Allow: POST, OPTIONS');
        api_error('METHOD_NOT_ALLOWED', 'Méthode HTTP non supportée.', 405);
    }

    if (
        count($segments) !== 5
        || $segments[0] !== 'club'
        || $segments[1] !== 'players'
        || $segments[2] === ''
        || $segments[3] !== 'categories'
        || $segments[4] === ''
    ) {
        api_error('INVALID_ROUTE', 'Route API invalide.', 400);
    }

    assign_player('category', $params);
}
