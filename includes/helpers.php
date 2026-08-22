<?php
declare(strict_types=1);

/**
 * Catálogo de tipos de actividad de la bitácora: ícono, etiqueta y qué campos usa cada uno.
 */
function bitacora_entry_types(): array
{
    return [
        'weight' => ['icon' => '⚖️', 'label' => 'Peso'],
        'breakfast' => ['icon' => '🍳', 'label' => 'Desayuno'],
        'lunch' => ['icon' => '🍽️', 'label' => 'Almuerzo'],
        'dinner' => ['icon' => '🌙', 'label' => 'Cena'],
        'gym' => ['icon' => '🏋️', 'label' => 'Gimnasio'],
        'water' => ['icon' => '⛵', 'label' => 'Entrenamiento en agua'],
        'sleep' => ['icon' => '😴', 'label' => 'Sueño'],
        'note' => ['icon' => '📝', 'label' => 'Nota libre'],
    ];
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
