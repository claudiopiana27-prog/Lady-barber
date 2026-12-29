<?php
require __DIR__ . '/../src/bootstrap.php';
if (usuario()) redirigir('/mis-turnos.php');

$error = null;
$nombre = campo($_POST, 'nombre');
$email = strtolower(campo($_POST, 'email'));
$telefono = campo($_POST, 'telefono');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
    if ($nombre === '' || mb_strlen($nombre) > 80) $error = 'Ingresá tu nombre (hasta 80 caracteres).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 160) $error = 'El email no es válido.';
    elseif ($telefono === '' || mb_strlen($telefono) > 30) $error = 'Ingresá un teléfono de contacto.';
    elseif (strlen($clave) < 8 || strlen($clave) > 72) $error = 'La contraseña debe tener entre 8 y 72 caracteres.';
    else {
        try {
            db()->prepare('INSERT INTO usuarios (nombre, email, telefono, clave) VALUES (?,?,?,?)')
                ->execute([$nombre, $email, $telefono, password_hash($clave, PASSWORD_DEFAULT)]);
            flash('Cuenta creada. Ya podés reservar.');
            iniciarSesion((int)db()->lastInsertId());
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $error = 'Ya existe una cuenta con ese email.';
        }
    }
}
cabecera('Crear cuenta');
?>
<form method="post" class="card mx-auto max-w-md space-y-4">
  <h1 class="title">Crear cuenta</h1>
  <?php if ($error): ?><p role="alert" class="text-sm text-red-400"><?= e($error) ?></p><?php endif ?>
  <?= csrf() ?>
  <label class="label">Nombre<input class="input" name="nombre" autocomplete="name" maxlength="80" required value="<?= e($nombre) ?>"></label>
  <label class="label">Email<input class="input" type="email" name="email" autocomplete="email" required value="<?= e($email) ?>"></label>
  <label class="label">Teléfono<input class="input" type="tel" name="telefono" autocomplete="tel" maxlength="30" required value="<?= e($telefono) ?>"></label>
  <label class="label">Contraseña (mínimo 8)<input class="input" type="password" name="clave" autocomplete="new-password" minlength="8" maxlength="72" required></label>
  <button class="btn w-full">Registrarme</button>
  <p class="text-center text-sm">¿Ya tenés cuenta? <a href="/login.php" class="text-amber-400 hover:underline">Ingresar</a></p>
</form>
<?php pie();
