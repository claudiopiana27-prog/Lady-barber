<?php
require __DIR__ . '/../src/bootstrap.php';
$u = exigirLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = db()->prepare("UPDATE reservas SET estado = 'cancelada' WHERE id = ? AND usuario_id = ? AND inicio > ? AND estado IN ('pendiente','confirmada')");
    $q->execute([(int)campo($_POST, 'id'), $u['id'], date('Y-m-d H:i:s')]);
    $q->rowCount() ? flash('Turno cancelado.') : flash('Ese turno no se puede cancelar.', 'error');
    redirigir('/mis-turnos.php');
}

$q = db()->prepare('SELECT r.*, s.nombre AS servicio, b.nombre AS barbero FROM reservas r
  JOIN servicios s ON s.id = r.servicio_id JOIN barberos b ON b.id = r.barbero_id
  WHERE r.usuario_id = ? ORDER BY r.inicio DESC');
$q->execute([$u['id']]);
$reservas = $q->fetchAll();
cabecera('Mis turnos');
?>
<div class="flex flex-wrap items-center justify-between gap-4">
  <h1 class="title">Mis turnos</h1>
  <a href="/reservar.php" class="btn">Nuevo turno</a>
</div>
<p class="mt-2 text-stone-400">Hola, <?= e($u['nombre']) ?>.</p>
<div class="mt-6 space-y-3">
  <?php if (!$reservas): ?><p class="card text-stone-400">Todavía no tenés turnos reservados.</p><?php endif ?>
  <?php foreach ($reservas as $r): ?>
    <article class="card flex flex-wrap items-center justify-between gap-4">
      <div>
        <h2 class="font-semibold text-stone-50"><?= e(fechaLarga($r['inicio'])) ?> · <?= substr($r['inicio'], 11, 5) ?></h2>
        <p class="mt-1 text-sm text-stone-400"><?= e($r['servicio']) ?> con <?= e($r['barbero']) ?> · <?= precio($r['precio']) ?></p>
      </div>
      <div class="flex items-center gap-3">
        <?= etiquetaEstado($r['estado']) ?>
        <?php if (strtotime($r['inicio']) > time() && in_array($r['estado'], ['pendiente', 'confirmada'], true)): ?>
          <form method="post" onsubmit="return confirm('¿Cancelar este turno?')">
            <?= csrf() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn-sec">Cancelar</button>
          </form>
        <?php endif ?>
      </div>
    </article>
  <?php endforeach ?>
</div>
<?php pie();
