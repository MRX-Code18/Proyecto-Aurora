<?php
// Ejecutar UNA vez en el navegador (http://localhost/tu_carpeta/instalar.php) y luego BORRAR este archivo.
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
  id INT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  genero VARCHAR(20), categoria VARCHAR(30),
  precio DECIMAL(10,2) NOT NULL,
  precio_anterior DECIMAL(10,2) NULL,
  en_oferta TINYINT(1) NOT NULL DEFAULT 0,
  id_proveedor INT NULL,
  actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor) ON DELETE SET NULL
) CHARACTER SET utf8mb4");
if ($conn->query("SELECT 1 FROM proveedores WHERE rol='admin'")->num_rows === 0) {
  $h = password_hash('Cambiar123!', PASSWORD_BCRYPT);
  $conn->query("INSERT INTO proveedores (nombre,usuario,password_hash,rol) VALUES ('Administrador','admin','$h','admin')");
  echo "Admin creado: usuario 'admin' / contraseña 'Cambiar123!' (cámbiala y borra este archivo)\n";
}
echo "Listo.";
