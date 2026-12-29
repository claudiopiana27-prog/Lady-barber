<?php
require __DIR__ . '/../src/bootstrap.php';
$servicios = db()->query('SELECT * FROM servicios ORDER BY id')->fetchAll();
cabecera('Barbería');
?>
<section class="py-6 text-center sm:py-10">
  <img src="/assets/logo.jpg" alt="Logo de ANTO.BARBER" width="150" height="150" class="mx-auto size-36 rounded-full ring-1 ring-amber-400/40">
  <h1 class="mt-6 font-display text-4xl font-bold tracking-widest text-stone-50 sm:text-6xl">ANTO<span class="text-amber-400">.</span>BARBER</h1>
  <p class="mt-4 text-sm font-semibold tracking-[0.25em] text-amber-400 uppercase">Lady Barber 💈 Colorista 🎨</p>
  <p class="mx-auto mt-4 max-w-lg text-stone-400">Cortes, barba, color y peinados con Antonella. Reservá tu turno en menos de un minuto.</p>
  <a href="/reservar.php" class="btn mt-8">Reservar turno</a>
</section>

<h2 class="title">Servicios</h2>
<div class="mt-6 grid gap-4 sm:grid-cols-2">
  <?php foreach ($servicios as $s): ?>
    <a href="/reservar.php?servicio=<?= $s['id'] ?>" class="card transition hover:border-amber-400">
      <div class="flex justify-between gap-4">
        <h3 class="font-semibold text-stone-50"><?= e($s['nombre']) ?></h3>
        <span class="font-bold text-amber-400"><?= precio($s['precio']) ?></span>
      </div>
      <p class="mt-2 text-sm text-stone-400"><?= e($s['descripcion']) ?></p>
      <p class="mt-3 text-xs text-stone-500"><?= $s['duracion'] ?> min</p>
    </a>
  <?php endforeach ?>
</div>

<div class="mt-14 grid gap-4 sm:grid-cols-2">
  <section class="card">
    <h2 class="font-display text-2xl font-bold text-stone-50">Sobre mí</h2>
    <p class="mt-3 text-stone-400">Soy Antonella, lady barber y colorista. Te atiendo en el centro de Berazategui.</p>
    <a href="<?= INSTAGRAM ?>" target="_blank" rel="noopener" class="btn-sec mt-5">Ver trabajos en Instagram</a>
  </section>
  <section class="card">
    <h2 class="font-display text-2xl font-bold text-stone-50">Dónde estamos</h2>
    <p class="mt-3 text-stone-400"><?= e(DIRECCION) ?><br>Lunes a sábado de <?= APERTURA ?> a <?= CIERRE ?></p>
    <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode(DIRECCION . ', Buenos Aires') ?>" target="_blank" rel="noopener" class="btn-sec mt-5">Cómo llegar</a>
  </section>
</div>
<?php pie();
