<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Resuelve el rol del visitante ('editor' | 'viewer') a partir del token en la URL (?t=...).
 * Si el token no es válido, corta la ejecución con un mensaje de acceso denegado.
 */
function bitacora_require_role(): string
{
    $config = bitacora_config();
    $token = $_REQUEST['t'] ?? '';

    if ($token !== '' && hash_equals($config['tokens']['editor'], $token)) {
        return 'editor';
    }

    foreach ($config['tokens']['viewers'] as $viewerToken) {
        if ($token !== '' && hash_equals($viewerToken, $token)) {
            return 'viewer';
        }
    }

    http_response_code(403);
    include __DIR__ . '/../templates/denied.php';
    exit;
}

function bitacora_token(): string
{
    return $_REQUEST['t'] ?? '';
}
