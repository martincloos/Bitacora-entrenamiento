<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$config = bitacora_config();
$role = bitacora_require_role();
$token = bitacora_token();
$pdo = bitacora_db();

$ref = bitacora_valid_date($_GET['ref'] ?? null);
[$weekStart, $weekEnd] = bitacora_week_bounds($ref);

$stmt = $pdo->prepare('SELECT * FROM entries WHERE log_date BETWEEN :start AND :end ORDER BY log_date ASC, created_at ASC');
$stmt->execute(['start' => $weekStart, 'end' => $weekEnd]);
$rows = $stmt->fetchAll();

$types = bitacora_entry_types();
$byDate = [];
$p = new DatePeriod(new DateTime($weekStart), new DateInterval('P1D'), (new DateTime($weekEnd))->modify('+1 day'));
foreach ($p as $d) {
    $byDate[$d->format('Y-m-d')] = [];
}
foreach ($rows as $row) {
    $byDate[$row['log_date']][] = $row;
}

$gymCount = $gymMinutes = $gymSkipped = 0;
$waterCount = $waterMinutes = $waterSkipped = 0;
$mealsYes = $mealsTotal = 0;
$sleepSum = $sleepCount = 0;
$fatigueSum = $fatigueCount = 0;
foreach ($rows as $row) {
    $didIt = $row['meal_yesno'] === null ? null : (int) $row['meal_yesno'];
    if ($row['type'] === 'gym') {
        if ($didIt === 0) {
            $gymSkipped++;
        } else {
            $gymCount++;
            $gymMinutes += (int) ($row['duration_min'] ?? 0);
        }
    }
    if ($row['type'] === 'water') {
        if ($didIt === 0) {
            $waterSkipped++;
        } else {
            $waterCount++;
            $waterMinutes += (int) ($row['duration_min'] ?? 0);
        }
    }
    if (bitacora_is_meal_type($row['type'])) {
        $mealsTotal++;
        if ($didIt === 1) {
            $mealsYes++;
        }
    }
    if ($row['type'] === 'sleep' && $row['sleep_hours'] !== null) {
        $sleepSum += (float) $row['sleep_hours'];
        $sleepCount++;
    }
    if ($row['type'] === 'fatigue' && $row['fatigue'] !== null) {
        $fatigueSum += (int) $row['fatigue'];
        $fatigueCount++;
    }
}
$mealsPct = $mealsTotal > 0 ? round(($mealsYes / $mealsTotal) * 100) : null;
$sleepAvg = $sleepCount > 0 ? round($sleepSum / $sleepCount, 1) : null;
$fatigueAvg = $fatigueCount > 0 ? round($fatigueSum / $fatigueCount, 1) : null;

// Historial de peso (para ver progreso, independiente de la semana elegida)
$weightHistory = $pdo->query("SELECT log_date, weight_kg FROM entries WHERE type = 'weight' ORDER BY log_date ASC")->fetchAll();
$weightDelta = null;
if (count($weightHistory) >= 2) {
    $first = (float) $weightHistory[0]['weight_kg'];
    $last = (float) $weightHistory[count($weightHistory) - 1]['weight_kg'];
    $weightDelta = round($last - $first, 1);
}

function bitacora_sparkline(array $points): string
{
    if (count($points) < 2) {
        return '';
    }
    $values = array_map(fn($p) => (float) $p['weight_kg'], $points);
    $min = min($values);
    $max = max($values);
    $range = max($max - $min, 0.1);
    $w = 300;
    $h = 50;
    $step = $w / (count($values) - 1);
    $coords = [];
    foreach ($values as $i => $v) {
        $x = round($i * $step, 1);
        $y = round($h - (($v - $min) / $range) * $h, 1);
        $coords[] = "$x,$y";
    }
    $poly = implode(' ', $coords);
    [$lastX, $lastY] = explode(',', end($coords));
    return '<svg class="sparkline" viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none">'
        . '<polyline fill="none" stroke="#6C3FA6" stroke-width="2" points="' . h($poly) . '" />'
        . '<circle cx="' . h($lastX) . '" cy="' . h($lastY) . '" r="3" fill="#4f2d7a" />'
        . '</svg>';
}

$prevRef = (new DateTime($weekStart))->modify('-7 days')->format('Y-m-d');
$nextRef = (new DateTime($weekStart))->modify('+7 days')->format('Y-m-d');
$subtitle = bitacora_day_label($weekStart) . ' — ' . bitacora_day_label($weekEnd);
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Semana — <?= h($config['athlete_name']) ?></title>
<link rel="stylesheet" href="<?= h(bitacora_asset_url('assets/style.css')) ?>">
</head>
<body>
<?php include __DIR__ . '/templates/header.php'; ?>
<main>
    <div class="week-nav">
        <a class="btn secondary small" href="<?= h(bitacora_url('week.php', ['t' => $token, 'ref' => $prevRef])) ?>"><?= bitacora_icon('chevron-left') ?> Semana anterior</a>
        <a class="btn secondary small" href="<?= h(bitacora_url('week.php', ['t' => $token, 'ref' => $nextRef])) ?>">Semana siguiente <?= bitacora_icon('chevron-right') ?></a>
    </div>

    <?php if ($weightHistory): ?>
    <div class="card">
        <h3 style="margin-top:0;">Progreso de peso</h3>
        <?= bitacora_sparkline($weightHistory) ?>
        <p class="meta" style="color:var(--muted);">
            Último: <strong><?= h(end($weightHistory)['weight_kg']) ?> kg</strong>
            <?php if ($weightDelta !== null): ?>
                &nbsp;·&nbsp; Cambio total: <strong><?= ($weightDelta >= 0 ? '+' : '') . h((string) $weightDelta) ?> kg</strong>
            <?php endif; ?>
        </p>
    </div>
    <?php endif; ?>

    <div class="card">
        <h3 style="margin-top:0;">Resumen de la semana</h3>
        <div class="summary-grid">
            <div class="stat">
                <div class="value"><?= $gymCount ?></div>
                <div class="label">Gimnasio (<?= $gymMinutes ?> min)</div>
            </div>
            <div class="stat">
                <div class="value"><?= $waterCount ?></div>
                <div class="label">Agua (<?= $waterMinutes ?> min)</div>
            </div>
            <div class="stat">
                <div class="value"><?= $mealsPct !== null ? $mealsPct . '%' : '—' ?></div>
                <div class="label">Comidas cumplidas</div>
            </div>
            <div class="stat">
                <div class="value"><?= $sleepAvg !== null ? $sleepAvg : '—' ?></div>
                <div class="label">Prom. horas sueño</div>
            </div>
            <div class="stat">
                <div class="value"><?= $fatigueAvg !== null ? $fatigueAvg . '/10' : '—' ?></div>
                <div class="label">Prom. cansancio</div>
            </div>
            <?php if ($gymSkipped > 0): ?>
            <div class="stat">
                <div class="value"><?= $gymSkipped ?></div>
                <div class="label">Días sin gimnasio</div>
            </div>
            <?php endif; ?>
            <?php if ($waterSkipped > 0): ?>
            <div class="stat">
                <div class="value"><?= $waterSkipped ?></div>
                <div class="label">Días sin navegar</div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach ($byDate as $date => $dayEntries): ?>
    <div class="card">
        <div class="week-day-title">
            <h3><?= h(bitacora_day_label($date)) ?></h3>
            <?php if ($role === 'editor'): ?>
                <a class="btn small secondary" href="<?= h(bitacora_url('index.php', ['t' => $token, 'date' => $date])) ?>">+ Cargar</a>
            <?php endif; ?>
        </div>
        <?php if (!$dayEntries): ?>
            <p class="empty">Sin registros.</p>
        <?php else: ?>
            <ul class="entry-list">
                <?php foreach ($dayEntries as $e):
                    $meta = $types[$e['type']] ?? ['icon' => 'note', 'label' => $e['type']];
                    $bits = bitacora_entry_bits($e);
                    $detailRows = bitacora_entry_detail_rows($e);
                ?>
                <li>
                    <details class="entry-item">
                        <summary>
                            <span class="icon"><?= bitacora_icon($meta['icon']) ?></span>
                            <span class="details">
                                <strong><?= h($meta['label']) ?></strong>
                                <span class="entry-time"><?= h(bitacora_entry_time($e)) ?></span>
                                <span class="meta"><?= h(implode(' · ', $bits)) ?></span>
                            </span>
                        </summary>
                        <div class="entry-body">
                            <?php if (!empty($e['photo_path'])): ?>
                                <a href="<?= h($e['photo_path']) ?>" target="_blank" rel="noopener">
                                    <img class="entry-photo-full" src="<?= h($e['photo_path']) ?>" alt="Foto de la comida">
                                </a>
                            <?php endif; ?>
                            <?php foreach ($detailRows as [$label, $value]): ?>
                                <div class="entry-field-row">
                                    <span class="field-label"><?= h($label) ?></span>
                                    <span class="field-value"><?= h((string) $value) ?></span>
                                </div>
                            <?php endforeach; ?>
                            <?php if ($e['link_url']): ?>
                                <a class="file-link" href="<?= h($e['link_url']) ?>" target="_blank" rel="noopener"><?= bitacora_icon('link') ?> Ver archivo GPS / actividad</a>
                            <?php endif; ?>
                        </div>
                    </details>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <div class="top-actions">
        <button class="btn secondary" onclick="window.print()"><?= bitacora_icon('printer') ?> Imprimir / Guardar PDF</button>
        <?php if ($role === 'editor'): ?>
            <a class="btn secondary" href="<?= h(bitacora_url('index.php', ['t' => $token])) ?>"><?= bitacora_icon('chevron-left') ?> Volver a hoy</a>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
