<?php
declare(strict_types=1);

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/Argentina/Buenos_Aires');

const APERTURA = '09:00';
const CIERRE = '20:00';
const PASO_MIN = 30;
const DIAS_ADELANTE = 30;
const DIRECCION = 'Av. 14 4635, Berazategui centro';
const INSTAGRAM = 'https://www.instagram.com/anto.barber__/';

require __DIR__ . '/db.php';
require __DIR__ . '/views.php';

if (PHP_SAPI !== 'cli') {
    $https = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
    session_start();
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    if ($_SERVER['REQUEST_METHOD'] === 'POST'
        && (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], campo($_POST, 'csrf')))) {
        http_response_code(400);
        exit('La sesión expiró. Volvé atrás y recargá la página.');
    }
}

function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/** Lee un campo como texto; ignora arrays enviados a mano. */
function campo(array $origen, string $clave): string {
    return is_string($origen[$clave] ?? null) ? trim($origen[$clave]) : '';
}

function csrf(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function redirigir(string $a): never { header("Location: $a"); exit; }

function flash(string $mensaje, string $tipo = 'ok'): void { $_SESSION['flash'] = [$tipo, $mensaje]; }

function usuario(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (isset($_SESSION['uid'])) {
            $q = db()->prepare('SELECT id, nombre, email, telefono, rol FROM usuarios WHERE id = ?');
            $q->execute([$_SESSION['uid']]);
            $u = $q->fetch() ?: null;
        }
    }
    return $u;
}

function exigirLogin(): array {
    if ($u = usuario()) return $u;
    $_SESSION['volver'] = $_SERVER['REQUEST_URI'];
    flash('Ingresá a tu cuenta para continuar.', 'error');
    redirigir('/login.php');
}

function iniciarSesion(int $id): never {
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    $volver = $_SESSION['volver'] ?? '/mis-turnos.php';
    unset($_SESSION['volver']);
    redirigir($volver);
}

function fechaLarga(string $fecha): string {
    $d = new DateTime($fecha);
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    return ucfirst($dias[(int)$d->format('w')]) . ' ' . $d->format('j') . ' de ' . $meses[(int)$d->format('n') - 1];
}

function precio(int|string $p): string { return '$' . number_format((float)$p, 0, ',', '.'); }

require __DIR__ . '/turnos.php';
