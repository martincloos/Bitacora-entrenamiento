<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$role = bitacora_require_role();
$token = bitacora_token();

if ($role !== 'editor') {
    http_response_code(403);
    exit('No autorizado.');
}

$id = (int) ($_GET['id'] ?? 0);
$date = bitacora_valid_date($_GET['date'] ?? null);

if ($id > 0) {
    $pdo = bitacora_db();
    $stmt = $pdo->prepare('DELETE FROM entries WHERE id = :id');
    $stmt->execute(['id' => $id]);
}

header('Location: ' . bitacora_url('index.php', ['t' => $token, 'date' => $date]));
