<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$config = bitacora_config();
$role = bitacora_require_role();
$token = bitacora_token();

if ($role === 'viewer') {
    header('Location: ' . bitacora_url('week.php', ['t' => $token]));
    exit;
}

$date = bitacora_valid_date($_GET['date'] ?? null);
$pdo = bitacora_db();

$stmt = $pdo->prepare('SELECT * FROM entries WHERE log_date = :d ORDER BY created_at ASC, id ASC');
$stmt->execute(['d' => $date]);
$entries = $stmt->fetchAll();

$types = bitacora_entry_types();
$saved = isset($_GET['saved']);
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bitácora — <?= h($config['athlete_name']) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="top">
    <h1>🏄 Bitácora de <?= h($config['athlete_name']) ?></h1>
    <p>Cargá lo que hiciste hoy. Tarda menos de un minuto por actividad.</p>
</header>
<main>
    <div class="card">
        <form method="get" class="date-bar">
            <input type="hidden" name="t" value="<?= h($token) ?>">
            <label for="date" style="margin:0;">📅</label>
            <input type="date" id="date" name="date" value="<?= h($date) ?>" onchange="this.form.submit()">
            <?php if ($date !== bitacora_today()): ?>
                <a class="btn small secondary" href="<?= h(bitacora_url('index.php', ['t' => $token])) ?>">Ir a hoy</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($saved): ?>
        <div class="card" style="border-color: var(--green);">✅ Guardado.</div>
    <?php endif; ?>

    <div class="grid-types">
        <?php foreach ($types as $key => $meta): ?>
        <details class="type-card">
            <summary><span class="icon"><?= $meta['icon'] ?></span><?= h($meta['label']) ?></summary>
            <div class="form-body">
                <form method="post" action="save.php">
                    <input type="hidden" name="t" value="<?= h($token) ?>">
                    <input type="hidden" name="date" value="<?= h($date) ?>">
                    <input type="hidden" name="type" value="<?= h($key) ?>">

                    <?php if (in_array($key, ['breakfast', 'lunch', 'dinner'], true)): ?>
                        <div class="form-row">
                            <label>¿Comiste <?= strtolower(h($meta['label'])) ?>?</label>
                            <div class="yesno-buttons">
                                <button class="yes" type="submit" name="meal_yesno" value="1">✅ Sí</button>
                                <button class="no" type="submit" name="meal_yesno" value="0">❌ No</button>
                            </div>
                        </div>
                        <div class="form-row">
                            <label>Nota (opcional)</label>
                            <input type="text" name="notes" placeholder="Ej: huevos y avena">
                        </div>

                    <?php elseif ($key === 'weight'): ?>
                        <div class="form-row">
                            <label>Peso (kg)</label>
                            <input type="number" step="0.1" min="0" name="weight_kg" required>
                        </div>
                        <button class="btn" type="submit">Guardar peso</button>

                    <?php elseif ($key === 'gym'): ?>
                        <div class="form-row">
                            <label>Duración (minutos)</label>
                            <input type="number" min="0" name="duration_min">
                        </div>
                        <div class="form-row">
                            <label>Calorías (del reloj)</label>
                            <input type="number" min="0" name="calories">
                        </div>
                        <div class="form-row">
                            <label>¿Cómo se sintió?</label>
                            <select name="rpe">
                                <option value="Fácil">😌 Fácil</option>
                                <option value="Medio" selected>🙂 Medio</option>
                                <option value="Difícil">😓 Difícil</option>
                                <option value="Muy difícil">🥵 Muy difícil</option>
                            </select>
                        </div>
                        <div class="form-row">
                            <label>Notas</label>
                            <textarea name="notes" rows="2" placeholder="Ej: peso muerto 130kg, sentadilla 100kg"></textarea>
                        </div>
                        <button class="btn" type="submit">Guardar gimnasio</button>

                    <?php elseif ($key === 'water'): ?>
                        <div class="form-row">
                            <label>Duración (minutos)</label>
                            <input type="number" min="0" name="duration_min">
                        </div>
                        <div class="form-row">
                            <label>Viento</label>
                            <select name="wind">
                                <option value="Poco">🍃 Poco</option>
                                <option value="Medio" selected>💨 Medio</option>
                                <option value="Fuerte">🌬️ Fuerte</option>
                            </select>
                        </div>
                        <div class="form-row">
                            <label>Cantidad de viradas/trasluchadas</label>
                            <input type="number" min="0" name="tacks_gybes">
                        </div>
                        <div class="form-row">
                            <label>¿Cómo te sentiste?</label>
                            <select name="feeling">
                                <option value="Muy bien">🤩 Muy bien</option>
                                <option value="Bien" selected>🙂 Bien</option>
                                <option value="Regular">😐 Regular</option>
                                <option value="Mal">😞 Mal</option>
                            </select>
                        </div>
                        <div class="form-row">
                            <label>Link del archivo GPS (Garmin Connect, etc.)</label>
                            <input type="url" name="link_url" placeholder="https://connect.garmin.com/...">
                        </div>
                        <div class="form-row">
                            <label>Notas</label>
                            <textarea name="notes" rows="2" placeholder="Ej: buena velocidad en popa, practiqué salidas"></textarea>
                        </div>
                        <button class="btn" type="submit">Guardar entrenamiento en agua</button>

                    <?php elseif ($key === 'sleep'): ?>
                        <div class="form-row">
                            <label>Horas dormidas</label>
                            <input type="number" step="0.5" min="0" max="14" name="sleep_hours">
                        </div>
                        <div class="form-row">
                            <label>Calidad</label>
                            <select name="sleep_quality">
                                <option value="Buena">😴 Buena</option>
                                <option value="Regular" selected>😐 Regular</option>
                                <option value="Mala">🥱 Mala</option>
                            </select>
                        </div>
                        <button class="btn" type="submit">Guardar sueño</button>

                    <?php elseif ($key === 'note'): ?>
                        <div class="form-row">
                            <label>Contanos algo del día</label>
                            <textarea name="notes" rows="3" placeholder="Lo que quieras contar..."></textarea>
                        </div>
                        <button class="btn" type="submit">Guardar nota</button>
                    <?php endif; ?>
                </form>
            </div>
        </details>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">Lo cargado el <?= h(bitacora_day_label($date)) ?></h3>
        <?php if (!$entries): ?>
            <p class="empty">Todavía no cargaste nada este día.</p>
        <?php else: ?>
            <ul class="entry-list">
                <?php foreach ($entries as $e):
                    $meta = $types[$e['type']] ?? ['icon' => '•', 'label' => $e['type']];
                    $bits = [];
                    if ($e['type'] === 'weight') $bits[] = $e['weight_kg'] . ' kg';
                    if (in_array($e['type'], ['breakfast', 'lunch', 'dinner'], true)) $bits[] = $e['meal_yesno'] ? 'Sí' : 'No';
                    if ($e['duration_min']) $bits[] = $e['duration_min'] . ' min';
                    if ($e['calories']) $bits[] = $e['calories'] . ' kcal';
                    if ($e['rpe']) $bits[] = $e['rpe'];
                    if ($e['wind']) $bits[] = 'Viento ' . $e['wind'];
                    if ($e['tacks_gybes']) $bits[] = $e['tacks_gybes'] . ' viradas';
                    if ($e['feeling']) $bits[] = $e['feeling'];
                    if ($e['sleep_hours']) $bits[] = $e['sleep_hours'] . ' hs';
                    if ($e['sleep_quality']) $bits[] = $e['sleep_quality'];
                    if ($e['notes']) $bits[] = $e['notes'];
                ?>
                <li>
                    <span class="icon"><?= $meta['icon'] ?></span>
                    <span class="details">
                        <strong><?= h($meta['label']) ?></strong>
                        <span class="meta"><?= h(implode(' · ', $bits)) ?></span>
                        <?php if ($e['link_url']): ?>
                            <br><a class="file-link" href="<?= h($e['link_url']) ?>" target="_blank" rel="noopener">🔗 Ver archivo GPS</a>
                        <?php endif; ?>
                    </span>
                    <a class="btn small danger" href="<?= h(bitacora_url('delete.php', ['t' => $token, 'id' => $e['id'], 'date' => $date])) ?>" onclick="return confirm('¿Borrar este registro?')">✕</a>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="top-actions">
        <a class="btn secondary" href="<?= h(bitacora_url('week.php', ['t' => $token])) ?>">📊 Ver semana</a>
    </div>
</main>
</body>
</html>
