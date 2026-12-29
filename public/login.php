<?php
require __DIR__ . '/../src/bootstrap.php';
if (usuario()) redirigir('/mis-turnos.php');

$error = null;
$email = strtolower(campo($_POST, 'email'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
    $q = db()->prepare('SELECT COUNT(*) FROM intentos WHERE email = ? AND creado > NOW() - INTERVAL 15 MINUTE');
    $q->execute([substr($email, 0, 160)]);
    if ($q->fetchColumn() >= 8) {
        $error = 'Demasiados intentos. Probá de nuevo en 15 minutos.';
    } else {
        $q = db()->prepare('SELECT id, clave FROM usuarios WHERE email = ?');
        $q->execute([$email]);
        $u = $q->fetch();
        if ($u && password_verify($clave, $u['clave'])) {
            db()->prepare('DELETE FROM intentos WHERE email = ?')->execute([$email]);
            iniciarSesion((int)$u['id']);
        }
        db()->prepare('INSERT INTO intentos (email) VALUES (?)')->execute([substr($email, 0, 160)]);
        $error = 'Email o contraseña incorrectos.';
    }
}
cabecera('Ingresar');
?>
<form method="post" class="card mx-auto max-w-md space-y-4">
  <h1 class="title">Ingresar</h1>
  <?php if ($error): ?><p role="alert" class="text-sm text-red-400"><?= e($error) ?></p><?php endif ?>
  <?= csrf() ?>
  <label class="label">Email<input class="input" type="email" name="email" autocomplete="email" required value="<?= e($email) ?>"></label>
  <label class="label">Contraseña<input class="input" type="password" name="clave" autocomplete="current-password" required></label>
  <button class="btn w-full">Entrar</button>
  <p class="text-center text-sm">¿No tenés cuenta? <a href="/registro.php" class="text-amber-400 hover:underline">Registrate</a></p>
</form>
<?php pie();
