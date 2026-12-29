<?php
require __DIR__ . '/bootstrap.php';

for ($i = 1; ; $i++) {
    try { $db = db(); break; }
    catch (PDOException $ex) {
        if ($i >= 30) throw $ex;
        sleep(2);
    }
}

$tablas = [
"CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(80) NOT NULL, email VARCHAR(160) NOT NULL UNIQUE,
  telefono VARCHAR(30) NOT NULL DEFAULT '', clave VARCHAR(255) NOT NULL,
  rol ENUM('cliente','admin') NOT NULL DEFAULT 'cliente', creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
"CREATE TABLE IF NOT EXISTS servicios (
  id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(80) NOT NULL UNIQUE, descripcion VARCHAR(200) NOT NULL,
  duracion INT NOT NULL, precio INT NOT NULL)",
"CREATE TABLE IF NOT EXISTS barberos (
  id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(80) NOT NULL UNIQUE, especialidad VARCHAR(120) NOT NULL)",
"CREATE TABLE IF NOT EXISTS reservas (
  id INT AUTO_INCREMENT PRIMARY KEY, usuario_id INT NOT NULL, barbero_id INT NOT NULL, servicio_id INT NOT NULL,
  inicio DATETIME NOT NULL, fin DATETIME NOT NULL, precio INT NOT NULL,
  estado ENUM('pendiente','confirmada','completada','cancelada') NOT NULL DEFAULT 'pendiente',
  creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (barbero_id, inicio), INDEX (usuario_id, inicio),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id), FOREIGN KEY (barbero_id) REFERENCES barberos(id),
  FOREIGN KEY (servicio_id) REFERENCES servicios(id))",
"CREATE TABLE IF NOT EXISTS intentos (
  id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(160) NOT NULL, creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (email, creado))",
];
foreach ($tablas as $sql) $db->exec($sql);

if (!$db->query('SELECT COUNT(*) FROM servicios')->fetchColumn()) {
    $q = $db->prepare('INSERT INTO servicios (nombre, descripcion, duracion, precio) VALUES (?,?,?,?)');
    foreach ([
        ['Corte clásico', 'Tijera o máquina, lavado y peinado.', 30, 9000],
        ['Arreglo de barba', 'Perfilado con navaja y toalla caliente.', 30, 6000],
        ['Corte + barba', 'El servicio completo para salir impecable.', 60, 14000],
        ['Color', 'Tintura o cobertura de canas.', 90, 18000],
        ['Peinado', 'Peinados para eventos y ocasiones especiales.', 60, 12000],
    ] as $s) $q->execute($s);
}
if (!$db->query('SELECT COUNT(*) FROM barberos')->fetchColumn()) {
    $q = $db->prepare('INSERT INTO barberos (nombre, especialidad) VALUES (?,?)');
    foreach ([['Antonella', 'Lady barber y colorista']] as $b) $q->execute($b);
}

$email = strtolower((string)getenv('ADMIN_EMAIL'));
$clave = (string)getenv('ADMIN_PASSWORD');
if ($email && $clave) {
    // Solo crea la cuenta; nunca asciende ni pisa una existente.
    $db->prepare("INSERT IGNORE INTO usuarios (nombre, email, clave, rol) VALUES ('Administrador', ?, ?, 'admin')")
       ->execute([$email, password_hash($clave, PASSWORD_DEFAULT)]);
}
echo "Base de datos lista\n";
