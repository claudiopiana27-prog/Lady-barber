<?php
require __DIR__ . '/../src/bootstrap.php';
$u = exigirLogin();
if ($u['rol'] !== 'admin') { http_response_code(403); exit('Acceso restringido.'); }

$fecha = campo($_GET, 'fecha');
if (!DateTime::createFromFormat('!Y-m-d', $fecha)) $fecha = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Los turnos cancelados no se reactivan: el horario pudo haberse ocupado.
    $estado = campo($_POST, 'estado');
    if (in_array($estado, ['confirmada', 'completada', 'cancelada'], true)) {
        db()->prepare("UPDATE reservas SET estado = ? WHERE id = ? AND estado IN ('pendiente','confirmada')")
            ->execute([$estado, (int)campo($_POST, 'id')]);
        flash('Agenda actualizada.');
    }
    redirigir('/admin.php?fecha=' . urlencode($fecha));
}

$q = db()->prepare('SELECT r.*, s.nombre AS servicio, b.nombre AS barbero, u.nombre AS cliente, u.telefono
  FROM reservas r JOIN servicios s ON s.id = r.servicio_id JOIN barberos b ON b.id = r.barbero_id
  JOIN usuarios u ON u.id = r.usuario_id WHERE DATE(r.inicio) = ? ORDER BY r.inicio, b.nombre');
$q->execute([$fecha]);
$reservas = $q->fetchAll();
$activas = array_filter($reservas, fn($r) => $r['estado'] !== 'cancelada');
cabecera('Agenda');
?>
<div class="flex flex-wrap items-end justify-between gap-4">
  <div>
    <h1 class="title">Agenda</h1>
    <p class="mt-2 text-stone-400"><?= e(fechaLarga($fecha)) ?> · <?= count($activas) ?> turno(s) · <?= precio(array_sum(array_column($activas, 'precio'))) ?></p>
  </div>
  <form method="get"><label class="label">Ver otro día<input class="input scheme-dark" type="date" name="fecha" value="<?= e($fecha) ?>" onchange="this.form.submit()"></label></form>
</div>
<div class="mt-6 space-y-3">
  <?php if (!$reservas): ?><p class="card text-stone-400">No hay turnos para este día.</p><?php endif ?>
  <?php foreach ($reservas as $r): ?>
    <article class="card flex flex-wrap items-center justify-between gap-4">
      <div class="flex gap-5">
        <p class="font-display text-2xl font-bold text-amber-400"><?= substr($r['inicio'], 11, 5) ?></p>
        <div>
          <h2 class="font-semibold text-stone-50"><?= e($r['cliente']) ?> <span class="text-sm font-normal text-stone-500"><?= e($r['telefono']) ?></span></h2>
          <p class="mt-1 text-sm text-stone-400"><?= e($r['servicio']) ?> con <?= e($r['barbero']) ?></p>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <?= etiquetaEstado($r['estado']) ?>
        <?php if (in_array($r['estado'], ['pendiente', 'confirmada'], true)): ?>
          <form method="post" class="flex gap-2">
            <?= csrf() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <?php if ($r['estado'] === 'pendiente'): ?><button class="btn-sec" name="estado" value="confirmada">Confirmar</button><?php endif ?>
            <button class="btn-sec" name="estado" value="completada">Completar</button>
            <button class="btn-sec" name="estado" value="cancelada">Cancelar</button>
          </form>
        <?php endif ?>
      </div>
    </article>
  <?php endforeach ?>
</div>
<?php pie();
