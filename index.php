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
$mealTypes = bitacora_meal_types();
$saved = isset($_GET['saved']);
$subtitle = 'Cargá lo que hiciste hoy. Tarda menos de un minuto por actividad.';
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
<?php include __DIR__ . '/templates/header.php'; ?>
<main>
    <div class="card">
        <form method="get" class="date-bar">
            <input type="hidden" name="t" value="<?= h($token) ?>">
            <label for="date" class="icon-label"><?= bitacora_icon('calendar') ?></label>
            <input type="date" id="date" name="date" value="<?= h($date) ?>" onchange="this.form.submit()">
            <?php if ($date !== bitacora_today()): ?>
                <a class="btn small secondary" href="<?= h(bitacora_url('index.php', ['t' => $token])) ?>">Ir a hoy</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($saved): ?>
        <div class="card" style="border-color: var(--green);"><?= bitacora_icon('check') ?> Guardado.</div>
    <?php endif; ?>

    <div class="grid-types">
        <!-- Peso -->
        <details class="type-card">
            <summary><span class="icon"><?= bitacora_icon('scale') ?></span>Peso</summary>
            <div class="form-body">
                <form method="post" action="save.php">
                    <input type="hidden" name="t" value="<?= h($token) ?>">
                    <input type="hidden" name="date" value="<?= h($date) ?>">
                    <input type="hidden" name="type" value="weight">
                    <div class="form-row">
                        <label>Peso (kg)</label>
                        <input type="text" inputmode="decimal" name="weight_kg" placeholder="Ej: 72.5" required>
                    </div>
                    <button class="btn" type="submit">Guardar peso</button>
                </form>
            </div>
        </details>

        <!-- Comida (Desayuno / Almuerzo / Merienda / Cena / Extra) -->
        <details class="type-card">
            <summary><span class="icon"><?= bitacora_icon('utensils') ?></span>Comida</summary>
            <div class="form-body">
                <form method="post" action="save.php" enctype="multipart/form-data">
                    <input type="hidden" name="t" value="<?= h($token) ?>">
                    <input type="hidden" name="date" value="<?= h($date) ?>">
                    <div class="form-row">
                        <label>¿Qué comida?</label>
                        <select name="type" required>
                            <option value="">Elegí una...</option>
                            <?php foreach ($mealTypes as $mKey => $mLabel): ?>
                                <option value="<?= h($mKey) ?>"><?= h($mLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <label>¿La comiste?</label>
                        <div class="yesno-buttons">
                            <button class="yes" type="submit" name="meal_yesno" value="1"><?= bitacora_icon('check') ?> Sí</button>
                            <button class="no" type="submit" name="meal_yesno" value="0"><?= bitacora_icon('x') ?> No</button>
                        </div>
                    </div>
                    <div class="form-row">
                        <label>Foto de la comida (opcional)</label>
                        <label class="btn secondary photo-pick" for="photo-input"><?= bitacora_icon('camera') ?> Sacar foto</label>
                        <input type="file" id="photo-input" name="photo" accept="image/*" capture="environment" class="visually-hidden" onchange="bitacoraPreviewPhoto(this)">
                        <div class="photo-preview">
                            <img alt="Vista previa de la foto">
                            <button type="button" class="btn small secondary" onclick="bitacoraClearPhoto(this)">Sacar otra</button>
                        </div>
                    </div>
                    <div class="form-row">
                        <label>Nota (opcional)</label>
                        <input type="text" name="notes" placeholder="Ej: huevos y avena">
                    </div>
                </form>
            </div>
        </details>

        <!-- Gimnasio -->
        <details class="type-card">
            <summary><span class="icon"><?= bitacora_icon('dumbbell') ?></span>Gimnasio</summary>
            <div class="form-body">
                <form method="post" action="save.php">
                    <input type="hidden" name="t" value="<?= h($token) ?>">
                    <input type="hidden" name="date" value="<?= h($date) ?>">
                    <input type="hidden" name="type" value="gym">
                    <div class="form-row">
                        <label>Duración (minutos)</label>
                        <input type="text" inputmode="numeric" name="duration_min" placeholder="Ej: 90">
                    </div>
                    <div class="form-row">
                        <label>Calorías (del reloj)</label>
                        <input type="text" inputmode="numeric" name="calories" placeholder="Ej: 600">
                    </div>
                    <div class="form-row">
                        <label>¿Cómo se sintió?</label>
                        <select name="rpe">
                            <option value="Fácil">Fácil</option>
                            <option value="Medio" selected>Medio</option>
                            <option value="Difícil">Difícil</option>
                            <option value="Muy difícil">Muy difícil</option>
                        </select>
                    </div>
                    <div class="form-row">
                        <label>Notas</label>
                        <textarea name="notes" rows="2" placeholder="Ej: peso muerto 130kg, sentadilla 100kg"></textarea>
                    </div>
                    <button class="btn" type="submit">Guardar gimnasio</button>
                </form>
            </div>
        </details>

        <!-- Entrenamiento en agua -->
        <details class="type-card">
            <summary><span class="icon"><?= bitacora_icon('sailboat') ?></span>Agua</summary>
            <div class="form-body">
                <form method="post" action="save.php">
                    <input type="hidden" name="t" value="<?= h($token) ?>">
                    <input type="hidden" name="date" value="<?= h($date) ?>">
                    <input type="hidden" name="type" value="water">
                    <div class="form-row">
                        <label>Duración (minutos)</label>
                        <input type="text" inputmode="numeric" name="duration_min" placeholder="Ej: 180">
                    </div>
                    <div class="form-row">
                        <label>Viento</label>
                        <select name="wind">
                            <option value="Poco">Poco</option>
                            <option value="Medio" selected>Medio</option>
                            <option value="Fuerte">Fuerte</option>
                        </select>
                    </div>
                    <div class="form-row">
                        <label>Cantidad de viradas/trasluchadas</label>
                        <input type="text" inputmode="numeric" name="tacks_gybes" placeholder="Ej: 70">
                    </div>
                    <div class="form-row">
                        <label>¿Cómo te sentiste?</label>
                        <select name="feeling">
                            <option value="Muy bien">Muy bien</option>
                            <option value="Bien" selected>Bien</option>
                            <option value="Regular">Regular</option>
                            <option value="Mal">Mal</option>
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
                </form>
            </div>
        </details>

        <!-- Sueño -->
        <details class="type-card">
            <summary><span class="icon"><?= bitacora_icon('moon') ?></span>Sueño</summary>
            <div class="form-body">
                <form method="post" action="save.php">
                    <input type="hidden" name="t" value="<?= h($token) ?>">
                    <input type="hidden" name="date" value="<?= h($date) ?>">
                    <input type="hidden" name="type" value="sleep">
                    <div class="form-row">
                        <label>Horas dormidas</label>
                        <input type="text" inputmode="decimal" name="sleep_hours" placeholder="Ej: 8 u 8,5">
                    </div>
                    <div class="form-row">
                        <label>Calidad</label>
                        <select name="sleep_quality">
                            <option value="Buena">Buena</option>
                            <option value="Regular" selected>Regular</option>
                            <option value="Mala">Mala</option>
                        </select>
                    </div>
                    <button class="btn" type="submit">Guardar sueño</button>
                </form>
            </div>
        </details>

        <!-- Nota libre -->
        <details class="type-card">
            <summary><span class="icon"><?= bitacora_icon('note') ?></span>Nota libre</summary>
            <div class="form-body">
                <form method="post" action="save.php">
                    <input type="hidden" name="t" value="<?= h($token) ?>">
                    <input type="hidden" name="date" value="<?= h($date) ?>">
                    <input type="hidden" name="type" value="note">
                    <div class="form-row">
                        <label>Contanos algo del día</label>
                        <textarea name="notes" rows="3" placeholder="Lo que quieras contar..."></textarea>
                    </div>
                    <button class="btn" type="submit">Guardar nota</button>
                </form>
            </div>
        </details>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">Lo cargado el <?= h(bitacora_day_label($date)) ?></h3>
        <?php if (!$entries): ?>
            <p class="empty">Todavía no cargaste nada este día.</p>
        <?php else: ?>
            <ul class="entry-list">
                <?php foreach ($entries as $e):
                    $meta = $types[$e['type']] ?? ['icon' => 'note', 'label' => $e['type']];
                    $bits = [];
                    if ($e['type'] === 'weight') $bits[] = $e['weight_kg'] . ' kg';
                    if (bitacora_is_meal_type($e['type'])) $bits[] = $e['meal_yesno'] ? 'Sí' : 'No';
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
                    <span class="icon"><?= bitacora_icon($meta['icon']) ?></span>
                    <span class="details">
                        <strong><?= h($meta['label']) ?></strong>
                        <span class="meta"><?= h(implode(' · ', $bits)) ?></span>
                        <?php if ($e['link_url']): ?>
                            <br><a class="file-link" href="<?= h($e['link_url']) ?>" target="_blank" rel="noopener"><?= bitacora_icon('link') ?> Ver archivo GPS</a>
                        <?php endif; ?>
                        <?php if (!empty($e['photo_path'])): ?>
                            <br><a href="<?= h($e['photo_path']) ?>" target="_blank" rel="noopener"><img class="meal-thumb" src="<?= h($e['photo_path']) ?>" alt="Foto de la comida"></a>
                        <?php endif; ?>
                    </span>
                    <a class="btn small danger" href="<?= h(bitacora_url('delete.php', ['t' => $token, 'id' => $e['id'], 'date' => $date])) ?>" onclick="return confirm('¿Borrar este registro?')" aria-label="Borrar"><?= bitacora_icon('trash', 'icon-svg icon-btn') ?></a>
                </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="top-actions">
        <a class="btn secondary" href="<?= h(bitacora_url('week.php', ['t' => $token])) ?>">Ver semana</a>
    </div>
</main>
<script>
function bitacoraPreviewPhoto(input) {
    var row = input.closest('.form-row');
    var wrap = row.querySelector('.photo-preview');
    var img = wrap.querySelector('img');
    var pickBtn = row.querySelector('.photo-pick');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) { img.src = e.target.result; };
        reader.readAsDataURL(input.files[0]);
        wrap.classList.add('active');
        pickBtn.style.display = 'none';
    }
}
function bitacoraClearPhoto(btn) {
    var row = btn.closest('.form-row');
    var input = row.querySelector('input[type=file]');
    var wrap = row.querySelector('.photo-preview');
    var pickBtn = row.querySelector('.photo-pick');
    input.value = '';
    wrap.classList.remove('active');
    pickBtn.style.display = '';
}
</script>
</body>
</html>
