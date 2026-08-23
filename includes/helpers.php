<?php
declare(strict_types=1);

/**
 * Catálogo de tipos de actividad de la bitácora: ícono, etiqueta y qué campos usa cada uno.
 */
function bitacora_entry_types(): array
{
    return [
        'weight' => ['icon' => 'scale', 'label' => 'Peso'],
        'breakfast' => ['icon' => 'utensils', 'label' => 'Desayuno'],
        'lunch' => ['icon' => 'utensils', 'label' => 'Almuerzo'],
        'snack' => ['icon' => 'utensils', 'label' => 'Merienda'],
        'dinner' => ['icon' => 'utensils', 'label' => 'Cena'],
        'extra' => ['icon' => 'utensils', 'label' => 'Comida extra'],
        'gym' => ['icon' => 'dumbbell', 'label' => 'Gimnasio'],
        'water' => ['icon' => 'sailboat', 'label' => 'Entrenamiento en agua'],
        'sleep' => ['icon' => 'moon', 'label' => 'Sueño'],
        'swim' => ['icon' => 'waves', 'label' => 'Natación'],
        'stretch' => ['icon' => 'stretch', 'label' => 'Elongación'],
        'yoga' => ['icon' => 'yoga', 'label' => 'Yoga'],
        'other_activity' => ['icon' => 'plus-circle', 'label' => 'Otra actividad'],
        'fatigue' => ['icon' => 'battery', 'label' => 'Cansancio'],
        'note' => ['icon' => 'note', 'label' => 'Nota libre'],
    ];
}

/** Los tipos que se cargan juntos bajo la tarjeta única "Comida". */
function bitacora_meal_types(): array
{
    return [
        'breakfast' => 'Desayuno',
        'lunch' => 'Almuerzo',
        'snack' => 'Merienda',
        'dinner' => 'Cena',
        'extra' => 'Comida extra',
    ];
}

function bitacora_is_meal_type(string $type): bool
{
    return array_key_exists($type, bitacora_meal_types());
}

/** Los tipos que se cargan juntos bajo la tarjeta única "Actividad extra". */
function bitacora_extra_activity_types(): array
{
    return [
        'swim' => 'Nadar',
        'stretch' => 'Elongar',
        'yoga' => 'Yoga',
        'other_activity' => 'Otra',
    ];
}

/**
 * Tipos de los que solo tiene sentido cargar uno por día (si se vuelve a
 * guardar el mismo tipo el mismo día, se corrige el registro existente
 * en vez de crear uno duplicado).
 */
function bitacora_one_per_day_types(): array
{
    return ['weight', 'breakfast', 'lunch', 'snack', 'dinner', 'gym', 'water', 'sleep', 'fatigue'];
}

function bitacora_today(): string
{
    return date('Y-m-d');
}

function bitacora_valid_date(?string $value): string
{
    if ($value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return $value;
    }
    return bitacora_today();
}

/** Lunes y domingo de la semana que contiene $date (formato Y-m-d). */
function bitacora_week_bounds(string $date): array
{
    $dt = new DateTime($date);
    $dow = (int) $dt->format('N'); // 1 (lunes) .. 7 (domingo)
    $monday = (clone $dt)->modify('-' . ($dow - 1) . ' days');
    $sunday = (clone $monday)->modify('+6 days');
    return [$monday->format('Y-m-d'), $sunday->format('Y-m-d')];
}

function bitacora_day_label(string $date): string
{
    $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
    $dt = new DateTime($date);
    return $dias[((int) $dt->format('N')) - 1] . ' ' . $dt->format('d/m');
}

function h($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function bitacora_url(string $file, array $params = []): string
{
    $query = http_build_query($params);
    return $file . ($query ? '?' . $query : '');
}

/**
 * URL de un archivo estático (CSS, imagen) con la fecha de modificación como
 * parámetro, para que el navegador pida la versión nueva apenas se actualiza
 * el archivo en el servidor, sin quedarse con una copia vieja en caché.
 */
function bitacora_asset_url(string $relativePath): string
{
    $fullPath = __DIR__ . '/../' . $relativePath;
    $version = file_exists($fullPath) ? filemtime($fullPath) : time();
    return $relativePath . '?v=' . $version;
}

/** Arma los "bits" de texto (duración, kcal, sensación, etc.) para mostrar un registro en las listas. */
function bitacora_entry_bits(array $e): array
{
    $bits = [];
    $didIt = $e['meal_yesno'] === null ? null : (int) $e['meal_yesno'];

    if ($e['type'] === 'weight') $bits[] = $e['weight_kg'] . ' kg';
    if (bitacora_is_meal_type($e['type'])) $bits[] = $didIt ? 'Sí' : 'No';
    if (in_array($e['type'], ['gym', 'water'], true) && $didIt === 0) $bits[] = 'No entrenó';
    if ($e['duration_min']) $bits[] = $e['duration_min'] . ' min';
    if ($e['calories']) $bits[] = $e['calories'] . ' kcal';
    if ($e['meters']) $bits[] = $e['meters'] . ' m';
    if ($e['activity_name']) $bits[] = $e['activity_name'];
    if ($e['rpe']) $bits[] = $e['rpe'];
    if ($e['wind']) $bits[] = 'Viento ' . $e['wind'];
    if ($e['tacks_gybes']) $bits[] = $e['tacks_gybes'] . ' viradas';
    if ($e['feeling']) $bits[] = $e['feeling'];
    if ($e['sleep_hours']) $bits[] = $e['sleep_hours'] . ' hs';
    if ($e['sleep_quality']) $bits[] = $e['sleep_quality'];
    if (!empty($e['fatigue'])) $bits[] = 'Nivel ' . $e['fatigue'] . '/10';
    if (!empty($e['supplements'])) $bits[] = 'Suplementos: ' . $e['supplements'];
    if ($e['notes']) $bits[] = $e['notes'];

    return $bits;
}

/** Hora (HH:MM) en la que se cargó un registro, para el informe de horarios. */
function bitacora_entry_time(array $e): string
{
    return substr((string) $e['created_at'], 11, 5);
}

/** Detalle completo de un registro como pares [etiqueta, valor], para la vista expandida. */
function bitacora_entry_detail_rows(array $e): array
{
    $rows = [];
    $didIt = $e['meal_yesno'] === null ? null : (int) $e['meal_yesno'];
    $isSkipped = in_array($e['type'], ['gym', 'water'], true) && $didIt === 0;

    if ($e['type'] === 'weight') $rows[] = ['Peso', $e['weight_kg'] . ' kg'];
    if (bitacora_is_meal_type($e['type'])) $rows[] = ['¿La comiste?', $didIt ? 'Sí' : 'No'];
    if ($e['type'] === 'gym') $rows[] = ['¿Entrenaste?', $isSkipped ? 'No' : 'Sí'];
    if ($e['type'] === 'water') $rows[] = ['¿Navegaste?', $isSkipped ? 'No' : 'Sí'];
    if ($e['duration_min']) $rows[] = ['Duración', $e['duration_min'] . ' min'];
    if ($e['calories']) $rows[] = ['Calorías', $e['calories'] . ' kcal'];
    if ($e['meters']) $rows[] = ['Metros', $e['meters'] . ' m'];
    if ($e['activity_name']) $rows[] = ['Actividad', $e['activity_name']];
    if ($e['rpe']) $rows[] = ['Sensación', $e['rpe']];
    if ($e['wind']) $rows[] = ['Viento', $e['wind']];
    if ($e['tacks_gybes']) $rows[] = ['Viradas/trasluchadas', $e['tacks_gybes']];
    if ($e['feeling']) $rows[] = ['Sensación', $e['feeling']];
    if ($e['sleep_hours']) $rows[] = ['Horas dormidas', $e['sleep_hours'] . ' hs'];
    if ($e['sleep_quality']) $rows[] = ['Calidad del sueño', $e['sleep_quality']];
    if (!empty($e['fatigue'])) $rows[] = ['Nivel de cansancio', $e['fatigue'] . '/10'];
    if (!empty($e['supplements'])) $rows[] = ['Suplementos', $e['supplements']];
    if ($e['notes']) $rows[] = [$isSkipped ? 'Motivo' : 'Notas', $e['notes']];

    return $rows;
}

/** Iniciales para el avatar de respaldo cuando no hay foto de perfil configurada. */
function bitacora_initials(string $name): string
{
    $initials = '';
    foreach (preg_split('/\s+/', trim($name)) as $part) {
        if ($part !== '') {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        if (mb_strlen($initials) >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : '?';
}

/**
 * Procesa y guarda la foto de una comida subida por el atleta.
 * Valida que sea una imagen real, corrige la rotación y la comprime.
 * Devuelve ['path' => ruta relativa o null, 'error' => mensaje o null].
 */
function bitacora_store_photo(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'No se pudo subir la foto. Probá sacarla de nuevo.'];
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return ['path' => null, 'error' => 'No se pudo subir la foto. Probá sacarla de nuevo.'];
    }
    if ($file['size'] > 12 * 1024 * 1024) {
        return ['path' => null, 'error' => 'La foto pesa demasiado (máx. 12MB). Probá sacarla de nuevo.'];
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return ['path' => null, 'error' => 'El archivo no parece ser una foto válida. Probá de nuevo.'];
    }
    [$width, $height, $imageType] = $info;

    switch ($imageType) {
        case IMAGETYPE_JPEG:
            $src = @imagecreatefromjpeg($file['tmp_name']);
            break;
        case IMAGETYPE_PNG:
            $src = @imagecreatefrompng($file['tmp_name']);
            break;
        case IMAGETYPE_WEBP:
            $src = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false;
            break;
        default:
            $src = false;
    }
    if (!$src) {
        return ['path' => null, 'error' => 'No se pudo procesar la foto. Probá sacarla de nuevo.'];
    }

    // Las fotos de celular suelen venir "acostadas": corregimos con el dato EXIF.
    if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file['tmp_name']);
        $orientation = $exif['Orientation'] ?? 1;
        if ($orientation === 3) {
            $src = imagerotate($src, 180, 0);
        } elseif ($orientation === 6) {
            $src = imagerotate($src, -90, 0);
        } elseif ($orientation === 8) {
            $src = imagerotate($src, 90, 0);
        }
        $width = imagesx($src);
        $height = imagesy($src);
    }

    // Redimensionamos si es muy grande, para no llenar el disco del hosting.
    $maxSide = 1600;
    if ($width > $maxSide || $height > $maxSide) {
        $ratio = min($maxSide / $width, $maxSide / $height);
        $newW = max(1, (int) round($width * $ratio));
        $newH = max(1, (int) round($height * $ratio));
        $resized = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($resized, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);
        imagedestroy($src);
        $src = $resized;
    }

    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $filename = bin2hex(random_bytes(8)) . '.jpg';
    $ok = imagejpeg($src, $dir . '/' . $filename, 82);
    imagedestroy($src);

    if (!$ok) {
        return ['path' => null, 'error' => 'No se pudo guardar la foto en el servidor.'];
    }

    return ['path' => 'uploads/' . $filename, 'error' => null];
}

/**
 * Íconos SVG monolínea (sin dependencias externas) para reemplazar los emojis.
 * Devuelve markup ya listo para imprimir (heredan el color de texto vía currentColor).
 */
function bitacora_icon(string $name, string $class = 'icon-svg'): string
{
    $paths = [
        'scale' => '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M9 13.5a3 3 0 1 1 6 0"/><path d="M12 13.5V11"/>',
        'utensils' => '<path d="M6 2v7a2 2 0 0 0 2 2v11"/><path d="M6 2v7"/><path d="M9 2v7"/><path d="M18 2c-1.6 1.4-2.2 3.3-2.2 6.2S16.4 13.6 18 15v7"/>',
        'dumbbell' => '<path d="M6.5 6.5l11 11"/><path d="M4.5 8.5 3 10l2 2M19.5 15.5l2 2-2 2M7.5 4.5l-2 2 2 2M16.5 19.5l2 2 2-2"/>',
        'sailboat' => '<path d="M3 18h18"/><path d="M12 3v11"/><path d="M12 4c2.8 1 4.5 4 4.5 8H12"/><path d="M12 9c-2 .2-3.6 1.6-4.4 4H12"/>',
        'moon' => '<path d="M20 14.2A8.5 8.5 0 1 1 9.8 4a7 7 0 0 0 10.2 10.2Z"/>',
        'note' => '<path d="M5 3h11l4 4v14H5z"/><path d="M16 3v4h4"/><path d="M8.5 11h7M8.5 15h7M8.5 7h3"/>',
        'check' => '<path d="M5 13l4 4 10-10"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'printer' => '<path d="M6 9V3h12v6"/><rect x="4" y="9" width="16" height="8" rx="1"/><path d="M6 17v4h12v-4"/>',
        'link' => '<path d="M9.5 14.5l5-5"/><path d="M13 5.5l1-1a4 4 0 1 1 5.5 5.8l-1.2 1.2"/><path d="M11 18.5l-1 1a4 4 0 1 1-5.5-5.8l1.2-1.2"/>',
        'chevron-left' => '<path d="M14 6l-6 6 6 6"/>',
        'chevron-right' => '<path d="M10 6l6 6-6 6"/>',
        'trash' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6.5 7l1 13h9l1-13"/>',
        'camera' => '<path d="M4 8h3.2l1.8-2h6l1.8 2H20v11H4z"/><circle cx="12" cy="13.5" r="3.3"/>',
        'waves' => '<path d="M2.5 9c1.4-1.6 2.9-1.6 4.3 0s2.9 1.6 4.3 0 2.9-1.6 4.3 0 2.9 1.6 4.3 0"/><path d="M2.5 15c1.4-1.6 2.9-1.6 4.3 0s2.9 1.6 4.3 0 2.9-1.6 4.3 0 2.9 1.6 4.3 0"/>',
        'stretch' => '<path d="M12 2.5v19"/><path d="M6.5 7l5.5-4.5L17.5 7"/><path d="M6.5 17l5.5 4.5L17.5 17"/>',
        'yoga' => '<circle cx="12" cy="5.5" r="2.2"/><path d="M6 19.5c1-4.8 3.2-7.5 6-7.5s5 2.7 6 7.5"/><path d="M8.3 14.7L4.5 18.5M15.7 14.7l3.8 3.8"/>',
        'plus-circle' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'battery' => '<rect x="2.5" y="8" width="15.5" height="8" rx="2"/><path d="M20.5 10.5v3"/>',
    ];
    $inner = $paths[$name] ?? '';
    return '<svg class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 24 24" '
        . 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $inner . '</svg>';
}
