<?php
require __DIR__ . '/../src/bootstrap.php';

$servicios = db()->query('SELECT * FROM servicios ORDER BY id')->fetchAll();
$barberos = db()->query('SELECT * FROM barberos ORDER BY id')->fetchAll();
$porId = array_column($servicios, null, 'id');

$datos = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$servicio = $porId[campo($datos, 'servicio')] ?? $servicios[0];
$barberoId = (int)campo($datos, 'barbero');
if (!in_array($barberoId, array_column($barberos, 'id'), true)) $barberoId = $barberos[0]['id'];
$manana = new DateTime('today');
if ($manana->format('w') === '0' || time() > strtotime(CIERRE) - 3600) $manana->modify('+1 day');
if ($manana->format('w') === '0') $manana->modify('+1 day');
$fecha = campo($datos, 'fecha') ?: $manana->format('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $volver = '/reservar.php?' . http_build_query(['servicio' => $servicio['id'], 'barbero' => $barberoId, 'fecha' => $fecha]);
    if (!usuario()) {
        $_SESSION['volver'] = $volver;
        flash('Ingresá o registrate para confirmar el turno.', 'error');
        redirigir('/login.php');
    }
    if (reservar((int)usuario()['id'], $barberoId, $servicio, $fecha, campo($_POST, 'hora'))) {
        flash('Turno reservado. Queda pendiente de confirmación.');
        redirigir('/mis-turnos.php');
    }
    flash('Ese horario ya no está disponible. Elegí otro.', 'error');
    redirigir($volver);
}

$errorFecha = errorFecha($fecha);
$horas = horariosLibres($barberoId, $fecha, (int)$servicio['duracion']);
cabecera('Reservar');
?>
<h1 class="title">Reservá tu turno</h1>
<div class="mt-8 grid gap-6 md:grid-cols-2">
  <form method="get" class="card space-y-4">
    <h2 class="font-semibold text-stone-50">1. Elegí qué y cuándo</h2>
    <label class="label">Servicio
      <select class="input" name="servicio">
        <?php foreach ($servicios as $s): ?>
          <option value="<?= $s['id'] ?>" <?= $s['id'] === $servicio['id'] ? 'selected' : '' ?>><?= e($s['nombre']) ?> · <?= $s['duracion'] ?> min · <?= precio($s['precio']) ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <label class="label">Barbero
      <select class="input" name="barbero">
        <?php foreach ($barberos as $b): ?>
          <option value="<?= $b['id'] ?>" <?= $b['id'] === $barberoId ? 'selected' : '' ?>><?= e($b['nombre']) ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <label class="label">Fecha
      <input class="input scheme-dark" type="date" name="fecha" value="<?= e($fecha) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . DIAS_ADELANTE . ' days')) ?>" required>
    </label>
    <button class="btn w-full">Ver horarios</button>
  </form>

  <form method="post" class="card">
    <h2 class="font-semibold text-stone-50">2. Elegí el horario</h2>
    <?= csrf() ?>
    <input type="hidden" name="servicio" value="<?= $servicio['id'] ?>">
    <input type="hidden" name="barbero" value="<?= $barberoId ?>">
    <input type="hidden" name="fecha" value="<?= e($fecha) ?>">
    <?php if ($errorFecha): ?>
      <p class="mt-4 text-sm text-red-400"><?= e($errorFecha) ?></p>
    <?php elseif (!$horas): ?>
      <p class="mt-4 text-sm text-stone-400">No quedan horarios ese día. Probá otra fecha u otro barbero.</p>
    <?php else: ?>
      <p class="mt-1 text-sm text-stone-400"><?= e(fechaLarga($fecha)) ?> · <?= e($servicio['nombre']) ?></p>
      <div class="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-4">
        <?php foreach ($horas as $h): ?>
          <label class="cursor-pointer">
            <input type="radio" name="hora" value="<?= $h ?>" class="peer sr-only" required>
            <span class="block rounded-lg border border-stone-700 py-2 text-center text-sm peer-checked:border-amber-400 peer-checked:bg-amber-400 peer-checked:font-bold peer-checked:text-stone-950 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-200 hover:border-amber-400"><?= $h ?></span>
          </label>
        <?php endforeach ?>
      </div>
      <button class="btn mt-6 w-full">Confirmar reserva</button>
    <?php endif ?>
  </form>
</div>
<script>
  // Actualiza los horarios apenas cambia una opción
  document.querySelector('form[method=get]').addEventListener('change', e => e.currentTarget.requestSubmit());
</script>
<?php pie();
