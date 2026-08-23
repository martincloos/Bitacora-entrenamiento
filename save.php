<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$role = bitacora_require_role();
$token = bitacora_token();

if ($role !== 'editor' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit('No autorizado.');
}

$types = bitacora_entry_types();
$type = $_POST['type'] ?? '';
if (!isset($types[$type])) {
    http_response_code(400);
    exit('Tipo inválido.');
}

$date = bitacora_valid_date($_POST['date'] ?? null);

/** Acepta "72.5" o "72,5" (teclado numérico de celular en español usa coma). */
function num($value): ?float
{
    if ($value === null) {
        return null;
    }
    $value = str_replace(',', '.', trim((string) $value));
    return ($value === '' || !is_numeric($value)) ? null : (float) $value;
}
function intval_or_null($value): ?int
{
    if ($value === null) {
        return null;
    }
    $value = str_replace(',', '.', trim((string) $value));
    return ($value === '' || !is_numeric($value)) ? null : (int) round((float) $value);
}
function str_or_null(?string $value): ?string
{
    $value = trim((string) $value);
    return $value === '' ? null : $value;
}

$fields = [
    'meal_yesno' => null,
    'duration_min' => null,
    'calories' => null,
    'rpe' => null,
    'weight_kg' => null,
    'sleep_hours' => null,
    'sleep_quality' => null,
    'wind' => null,
    'tacks_gybes' => null,
    'feeling' => null,
    'link_url' => null,
    'photo_path' => null,
    'meters' => null,
    'activity_name' => null,
    'fatigue' => null,
    'supplements' => null,
    'notes' => str_or_null($_POST['notes'] ?? null),
];

/** "¿Lo hiciste?" para gym/agua: si es que no, solo se guarda el motivo. */
function handle_did_it(array &$fields, string $reasonField): void
{
    $didIt = ($_POST['did_it'] ?? '1') === '1';
    $fields['meal_yesno'] = $didIt ? 1 : 0;
    if (!$didIt) {
        $fields['notes'] = str_or_null($_POST[$reasonField] ?? null);
    }
}

switch ($type) {
    case 'breakfast':
    case 'lunch':
    case 'snack':
    case 'dinner':
    case 'extra':
        $fields['meal_yesno'] = isset($_POST['meal_yesno']) ? (int) $_POST['meal_yesno'] : null;
        $fields['supplements'] = str_or_null($_POST['supplements'] ?? null);
        if (isset($_FILES['photo'])) {
            $photo = bitacora_store_photo($_FILES['photo']);
            if ($photo['error'] !== null) {
                http_response_code(400);
                exit($photo['error']);
            }
            $fields['photo_path'] = $photo['path'];
        }
        break;
    case 'weight':
        $fields['weight_kg'] = num($_POST['weight_kg'] ?? null);
        if ($fields['weight_kg'] === null) {
            http_response_code(400);
            exit('Falta el peso.');
        }
        break;
    case 'gym':
        handle_did_it($fields, 'skip_reason');
        if ($fields['meal_yesno'] === 1) {
            $fields['duration_min'] = intval_or_null($_POST['duration_min'] ?? null);
            $fields['calories'] = intval_or_null($_POST['calories'] ?? null);
            $fields['rpe'] = str_or_null($_POST['rpe'] ?? null);
        }
        break;
    case 'water':
        handle_did_it($fields, 'skip_reason');
        if ($fields['meal_yesno'] === 1) {
            $fields['duration_min'] = intval_or_null($_POST['duration_min'] ?? null);
            $fields['wind'] = str_or_null($_POST['wind'] ?? null);
            $fields['tacks_gybes'] = intval_or_null($_POST['tacks_gybes'] ?? null);
            $fields['feeling'] = str_or_null($_POST['feeling'] ?? null);
            $link = str_or_null($_POST['link_url'] ?? null);
            if ($link !== null && !filter_var($link, FILTER_VALIDATE_URL)) {
                http_response_code(400);
                exit('El link del archivo GPS no es una URL válida.');
            }
            $fields['link_url'] = $link;
        }
        break;
    case 'sleep':
        $fields['sleep_hours'] = num($_POST['sleep_hours'] ?? null);
        $fields['sleep_quality'] = str_or_null($_POST['sleep_quality'] ?? null);
        break;
    case 'swim':
        $fields['calories'] = intval_or_null($_POST['calories'] ?? null);
        $fields['meters'] = intval_or_null($_POST['meters'] ?? null);
        $link = str_or_null($_POST['link_url'] ?? null);
        if ($link !== null && !filter_var($link, FILTER_VALIDATE_URL)) {
            http_response_code(400);
            exit('El link de la actividad no es una URL válida.');
        }
        $fields['link_url'] = $link;
        break;
    case 'stretch':
    case 'yoga':
        $fields['duration_min'] = intval_or_null($_POST['duration_min'] ?? null);
        break;
    case 'other_activity':
        $fields['duration_min'] = intval_or_null($_POST['duration_min'] ?? null);
        $fields['activity_name'] = str_or_null($_POST['activity_name'] ?? null);
        $link = str_or_null($_POST['link_url'] ?? null);
        if ($link !== null && !filter_var($link, FILTER_VALIDATE_URL)) {
            http_response_code(400);
            exit('El link de la actividad no es una URL válida.');
        }
        $fields['link_url'] = $link;
        break;
    case 'fatigue':
        $fields['fatigue'] = intval_or_null($_POST['fatigue'] ?? null);
        if ($fields['fatigue'] === null || $fields['fatigue'] < 1 || $fields['fatigue'] > 10) {
            http_response_code(400);
            exit('El nivel de cansancio tiene que ser entre 1 y 10.');
        }
        break;
    case 'note':
        // solo notas, ya seteado arriba
        break;
}

$pdo = bitacora_db();
$params = [
    'log_date' => $date,
    'type' => $type,
    'meal_yesno' => $fields['meal_yesno'],
    'duration_min' => $fields['duration_min'],
    'calories' => $fields['calories'],
    'rpe' => $fields['rpe'],
    'weight_kg' => $fields['weight_kg'],
    'sleep_hours' => $fields['sleep_hours'],
    'sleep_quality' => $fields['sleep_quality'],
    'wind' => $fields['wind'],
    'tacks_gybes' => $fields['tacks_gybes'],
    'feeling' => $fields['feeling'],
    'link_url' => $fields['link_url'],
    'photo_path' => $fields['photo_path'],
    'meters' => $fields['meters'],
    'activity_name' => $fields['activity_name'],
    'fatigue' => $fields['fatigue'],
    'supplements' => $fields['supplements'],
    'notes' => $fields['notes'],
];

// Los tipos de "una vez por día" corrigen el registro existente en vez de duplicarlo.
$existingId = null;
if (in_array($type, bitacora_one_per_day_types(), true)) {
    $find = $pdo->prepare('SELECT id FROM entries WHERE log_date = :log_date AND type = :type LIMIT 1');
    $find->execute(['log_date' => $date, 'type' => $type]);
    $existingId = $find->fetchColumn() ?: null;
}

if ($existingId) {
    $params['id'] = $existingId;
    $stmt = $pdo->prepare('
        UPDATE entries SET
            meal_yesno = :meal_yesno, duration_min = :duration_min, calories = :calories, rpe = :rpe,
            weight_kg = :weight_kg, sleep_hours = :sleep_hours, sleep_quality = :sleep_quality, wind = :wind,
            tacks_gybes = :tacks_gybes, feeling = :feeling, link_url = :link_url, photo_path = :photo_path,
            meters = :meters, activity_name = :activity_name, fatigue = :fatigue, supplements = :supplements,
            notes = :notes
        WHERE id = :id
    ');
    unset($params['log_date'], $params['type']);
    $stmt->execute($params);
} else {
    // Se fija la hora acá (con el huso horario de config.php) en vez de dejar que la
    // guarde la base de datos: MySQL usa su propio huso horario de servidor para
    // CURRENT_TIMESTAMP, que no es necesariamente el de Argentina.
    $params['created_at'] = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare('
        INSERT INTO entries
            (log_date, type, meal_yesno, duration_min, calories, rpe, weight_kg, sleep_hours, sleep_quality, wind, tacks_gybes, feeling, link_url, photo_path, meters, activity_name, fatigue, supplements, notes, created_at)
        VALUES
            (:log_date, :type, :meal_yesno, :duration_min, :calories, :rpe, :weight_kg, :sleep_hours, :sleep_quality, :wind, :tacks_gybes, :feeling, :link_url, :photo_path, :meters, :activity_name, :fatigue, :supplements, :notes, :created_at)
    ');
    $stmt->execute($params);
}

header('Location: ' . bitacora_url('index.php', ['t' => $token, 'date' => $date, 'saved' => 1]));
