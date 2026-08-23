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
$extraActivityTypes = bitacora_extra_activity_types();
$saved = isset($_GET['saved']);
$subtitle = 'Cargá lo que hiciste hoy. Tarda menos de un minuto por actividad.';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bitácora — <?= h($config['athlete_name']) ?></title>
<link rel="stylesheet" href="<?= h(bitacora_asset_url('assets/style.css')) ?>">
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
                        <label>Suplementos (opcional)</label>
                        <input type="text" name="supplements" placeholder="Ej: creatina, multivitamínico">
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
                    <input type="hidden" name="did_it" value="1">
                    <div class="form-row">
                        <label>¿Entrenaste hoy?</label>
                        <div class="toggle-buttons">
                            <button type="button" class="yes toggle-active" onclick="bitacoraSetDidIt(this,1)"><?= bitacora_icon('check') ?> Sí</button>
                            <button type="button" class="no" onclick="bitacoraSetDidIt(this,0)"><?= bitacora_icon('x') ?> No</button>
                        </div>
                    </div>
                    <div class="did-it-yes-fields">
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
                    </div>
                    <div class="did-it-no-fields" style="display:none;">
                        <div class="form-row">
                            <label>¿Por qué no entrenaste?</label>
                            <input type="text" name="skip_reason" placeholder="Ej: descanso, lesión, lluvia">
                        </div>
                    </div>
                    <button class="btn" type="submit">Guardar</button>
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
                    <input type="hidden" name="did_it" value="1">
                    <div class="form-row">
                        <label>¿Navegaste hoy?</label>
                        <div class="toggle-buttons">
                            <button type="button" class="yes toggle-active" onclick="bitacoraSetDidIt(this,1)"><?= bitacora_icon('check') ?> Sí</button>
                            <button type="button" class="no" onclick="bitacoraSetDidIt(this,0)"><?= bitacora_icon('x') ?> No</button>
                        </div>
                    </div>
                    <div class="did-it-yes-fields">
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
                    </div>
                    <div class="did-it-no-fields" style="display:none;">
                        <div class="form-row">
                            <label>¿Por qué no navegaste?</label>
                            <input type="text" name="skip_reason" placeholder="Ej: sin viento, lluvia, descanso">
                        </div>
                    </div>
                    <button class="btn" type="submit">Guardar</button>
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

        <!-- Actividad extra (Nadar / Elongar / Yoga / Otra) -->
        <details class="type-card">
            <summary><span class="icon"><?= bitacora_icon('plus-circle') ?></span>Actividad extra</summary>
            <div class="form-body">
                <form method="post" action="save.php">
                    <input type="hidden" name="t" value="<?= h($token) ?>">
                    <input type="hidden" name="date" value="<?= h($date) ?>">
                    <div class="form-row">
                        <label>¿Qué actividad?</label>
                        <select name="type" required onchange="bitacoraToggleExtraFields(this)">
                            <option value="">Elegí una...</option>
                            <?php foreach ($extraActivityTypes as $aKey => $aLabel): ?>
                                <option value="<?= h($aKey) ?>"><?= h($aLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row extra-field" data-for="stretch yoga other_activity" style="display:none;">
                        <label>Tiempo (minutos)</label>
                        <input type="text" inputmode="numeric" name="duration_min" placeholder="Ej: 20">
                    </div>
                    <div class="form-row extra-field" data-for="swim" style="display:none;">
                        <label>Calorías (del reloj)</label>
                        <input type="text" inputmode="numeric" name="calories" placeholder="Ej: 300">
                    </div>
                    <div class="form-row extra-field" data-for="swim" style="display:none;">
                        <label>Metros</label>
                        <input type="text" inputmode="numeric" name="meters" placeholder="Ej: 1500">
                    </div>
                    <div class="form-row extra-field" data-for="other_activity" style="display:none;">
                        <label>Nombre de la actividad</label>
                        <input type="text" name="activity_name" placeholder="Ej: pilates, boxeo">
                    </div>
                    <div class="form-row extra-field" data-for="swim other_activity" style="display:none;">
                        <label>Link de la actividad (opcional)</label>
                        <input type="url" name="link_url" placeholder="https://connect.garmin.com/...">
                    </div>
                    <div class="form-row">
                        <label>Notas</label>
                        <textarea name="notes" rows="2" placeholder="Opcional"></textarea>
                    </div>
                    <button class="btn" type="submit">Guardar actividad</button>
                </form>
            </div>
        </details>

        <!-- Cansancio (fin del día) -->
        <details class="type-card">
            <summary><span class="icon"><?= bitacora_icon('battery') ?></span>Cansancio</summary>
            <div class="form-body">
                <form method="post" action="save.php">
                    <input type="hidden" name="t" value="<?= h($token) ?>">
                    <input type="hidden" name="date" value="<?= h($date) ?>">
                    <input type="hidden" name="type" value="fatigue">
                    <div class="form-row">
                        <label>Nivel de cansancio general del día: <strong id="fatigue-value">5</strong>/10</label>
                        <input type="range" name="fatigue" min="1" max="10" value="5" oninput="document.getElementById('fatigue-value').textContent = this.value">
                        <div class="range-labels">
                            <span>1 · Poco cansado</span>
                            <span>10 · Exhausto</span>
                        </div>
                    </div>
                    <button class="btn" type="submit">Guardar cansancio</button>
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
                            <a class="btn small danger" href="<?= h(bitacora_url('delete.php', ['t' => $token, 'id' => $e['id'], 'date' => $date])) ?>" onclick="return confirm('¿Borrar este registro?')"><?= bitacora_icon('trash', 'icon-svg icon-btn') ?> Borrar</a>
                        </div>
                    </details>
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
function bitacoraSetDidIt(btn, val) {
    var form = btn.closest('form');
    form.querySelector('input[name=did_it]').value = val;
    var group = btn.closest('.toggle-buttons');
    group.querySelectorAll('button').forEach(function (b) { b.classList.remove('toggle-active'); });
    btn.classList.add('toggle-active');
    form.querySelector('.did-it-yes-fields').style.display = val == 1 ? '' : 'none';
    form.querySelector('.did-it-no-fields').style.display = val == 0 ? '' : 'none';
}
function bitacoraToggleExtraFields(select) {
    var form = select.closest('form');
    var val = select.value;
    form.querySelectorAll('.extra-field').forEach(function (row) {
        var types = (row.dataset.for || '').split(' ');
        row.style.display = types.indexOf(val) !== -1 ? '' : 'none';
    });
}
</script>
</body>
</html>
