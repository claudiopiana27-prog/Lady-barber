<?php
function cabecera(string $titulo): void {
    $u = usuario();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    ?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> · ANTO.BARBER</title>
  <link rel="icon" href="/assets/logo.jpg">
  <link rel="stylesheet" href="/assets/app.css?v=<?= @filemtime('/var/www/html/assets/app.css') ?>">
</head>
<body class="flex min-h-screen flex-col bg-stone-950 text-stone-300 antialiased">
  <header class="border-b border-stone-800">
    <nav class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4">
      <a href="/" class="flex items-center gap-3 font-display text-xl font-bold tracking-wider text-stone-50">
        <img src="/assets/logo.jpg" alt="" width="40" height="40" class="size-10 rounded-full">
        <span>ANTO<span class="text-amber-400">.</span>BARBER</span>
      </a>
      <div class="flex flex-wrap items-center gap-4 text-sm">
        <a href="/reservar.php" class="hover:text-amber-300">Reservar</a>
        <?php if ($u): ?>
          <a href="/mis-turnos.php" class="hover:text-amber-300">Mis turnos</a>
          <?php if ($u['rol'] === 'admin'): ?><a href="/admin.php" class="hover:text-amber-300">Agenda</a><?php endif ?>
          <form method="post" action="/logout.php"><?= csrf() ?><button class="btn-sec">Salir</button></form>
        <?php else: ?>
          <a href="/login.php" class="btn-sec">Ingresar</a>
        <?php endif ?>
      </div>
    </nav>
  </header>
  <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-10">
  <?php if ($flash): ?>
    <p role="status" class="mb-6 rounded-lg border px-4 py-3 text-sm <?= $flash[0] === 'ok' ? 'border-emerald-700 bg-emerald-950 text-emerald-200' : 'border-red-800 bg-red-950 text-red-200' ?>"><?= e($flash[1]) ?></p>
  <?php endif;
}

function pie(): void {
    ?></main>
  <footer class="space-y-1 border-t border-stone-800 px-4 py-6 text-center text-sm text-stone-400">
    <p class="font-display font-bold tracking-wider text-stone-100">ANTO<span class="text-amber-400">.</span>BARBER</p>
    <p><?= e(DIRECCION) ?> · Lunes a sábado de <?= APERTURA ?> a <?= CIERRE ?></p>
    <p><a href="<?= INSTAGRAM ?>" target="_blank" rel="noopener" class="hover:text-amber-300">Instagram @anto.barber__</a></p>
  </footer>
</body>
</html><?php
}

function etiquetaEstado(string $estado): string {
    $c = ['pendiente' => 'bg-amber-950 text-amber-300', 'confirmada' => 'bg-emerald-950 text-emerald-300',
          'completada' => 'bg-sky-950 text-sky-300', 'cancelada' => 'bg-stone-800 text-stone-400'][$estado];
    return '<span class="rounded-full px-2.5 py-1 text-xs font-semibold ' . $c . '">' . e(ucfirst($estado)) . '</span>';
}
