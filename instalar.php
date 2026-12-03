<?php
// Ejecutar en el navegador (http://localhost/tu_carpeta/instalar.php) con XAMPP activo.
require_once 'conexion.php';
header('Content-Type: text/plain; charset=utf-8');

$conn->query("CREATE TABLE IF NOT EXISTS proveedores (
  id_proveedor INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  usuario VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('admin','proveedor') NOT NULL DEFAULT 'proveedor',
  activo TINYINT(1) NOT NULL DEFAULT 1
) CHARACTER SET utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  genero VARCHAR(20) DEFAULT 'hombre',
  categoria VARCHAR(30) DEFAULT 'camisas',
  precio DECIMAL(10,2) NOT NULL,
  precio_anterior DECIMAL(10,2) NULL,
  en_oferta TINYINT(1) NOT NULL DEFAULT 0,
  imagen VARCHAR(500) NULL,
  tallas VARCHAR(120) DEFAULT 'S,M,L,XL',
  id_proveedor INT NULL,
  actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor) ON DELETE SET NULL
) CHARACTER SET utf8mb4");

// Asegurar columnas nuevas si la tabla ya existía de antes
$cols = [];
$resCols = $conn->query("SHOW COLUMNS FROM productos");
while ($c = $resCols->fetch_assoc()) { $cols[] = $c['Field']; }
if (!in_array('imagen', $cols)) {
  $conn->query("ALTER TABLE productos ADD COLUMN imagen VARCHAR(500) NULL AFTER en_oferta");
}
if (!in_array('tallas', $cols)) {
  $conn->query("ALTER TABLE productos ADD COLUMN tallas VARCHAR(120) DEFAULT 'S,M,L,XL' AFTER imagen");
}

// Llaves solicitadas: Joca / 123, diego / 456, brandon / 123456
$llaves = [
  ['nombre' => 'Joca',    'usuario' => 'Joca',    'password' => '123',    'rol' => 'proveedor'],
  ['nombre' => 'diego',   'usuario' => 'diego',   'password' => '456',    'rol' => 'proveedor'],
  ['nombre' => 'brandon', 'usuario' => 'brandon', 'password' => '123456', 'rol' => 'admin'],
];

$st = $conn->prepare("
  INSERT INTO proveedores (nombre, usuario, password_hash, rol, activo)
  VALUES (?, ?, ?, ?, 1)
  ON DUPLICATE KEY UPDATE
    nombre = VALUES(nombre),
    password_hash = VALUES(password_hash),
    rol = VALUES(rol),
    activo = 1
");

foreach ($llaves as $ll) {
  $hash = password_hash($ll['password'], PASSWORD_BCRYPT);
  $st->bind_param("ssss", $ll['nombre'], $ll['usuario'], $hash, $ll['rol']);
  $st->execute();
  echo "Llave lista -> Usuario: {$ll['usuario']} | Contraseña: {$ll['password']} | Rol: {$ll['rol']}\n";
}

echo "\nBase de datos y llaves listas.";