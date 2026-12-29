<?php
/** Devuelve el error de la fecha, o null si se puede reservar. */
function errorFecha(string $fecha): ?string {
    $d = DateTime::createFromFormat('!Y-m-d', $fecha);
    if (!$d || $d->format('Y-m-d') !== $fecha) return 'Fecha inválida.';
    if ($d < new DateTime('today') || $d > new DateTime('+' . DIAS_ADELANTE . ' days')) {
        return 'Podés reservar desde hoy hasta ' . DIAS_ADELANTE . ' días adelante.';
    }
    if ($d->format('w') === '0') return 'Los domingos está cerrado.';
    return null;
}

/** Horarios libres (HH:MM) para un barbero, fecha y duración en minutos. */
function horariosLibres(int $barberoId, string $fecha, int $duracion): array {
    if (errorFecha($fecha)) return [];
    $q = db()->prepare("SELECT inicio, fin FROM reservas WHERE barbero_id = ? AND DATE(inicio) = ? AND estado <> 'cancelada'");
    $q->execute([$barberoId, $fecha]);
    $ocupados = array_map(fn($r) => [strtotime($r['inicio']), strtotime($r['fin'])], $q->fetchAll());

    $libres = [];
    $cierre = strtotime("$fecha " . CIERRE);
    for ($t = strtotime("$fecha " . APERTURA); $t + $duracion * 60 <= $cierre; $t += PASO_MIN * 60) {
        if ($t <= time()) continue;
        foreach ($ocupados as [$ini, $fin]) {
            if ($t < $fin && $t + $duracion * 60 > $ini) continue 2;
        }
        $libres[] = date('H:i', $t);
    }
    return $libres;
}

/** Crea la reserva. El bloqueo de la fila del barbero evita dos reservas simultáneas. */
function reservar(int $usuarioId, int $barberoId, array $servicio, string $fecha, string $hora): bool {
    $db = db();
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    $q = $db->prepare('SELECT id FROM barberos WHERE id = ? FOR UPDATE');
    $q->execute([$barberoId]);
    if (!$q->fetch() || !in_array($hora, horariosLibres($barberoId, $fecha, (int)$servicio['duracion']), true)) {
        $db->rollBack();
        return false;
    }
    $inicio = "$fecha $hora:00";
    $fin = date('Y-m-d H:i:s', strtotime($inicio) + $servicio['duracion'] * 60);
    $db->prepare('INSERT INTO reservas (usuario_id, barbero_id, servicio_id, inicio, fin, precio) VALUES (?,?,?,?,?,?)')
       ->execute([$usuarioId, $barberoId, $servicio['id'], $inicio, $fin, $servicio['precio']]);
    $db->commit();
    return true;
}
