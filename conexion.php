<?php
// En local (XAMPP) usa root / sin contraseña / aurora_store.
// En producción o al configurar variables de entorno, toma los valores correspondientes.
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1'], true);

$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: ($isLocal ? 'root' : 'root');
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db   = getenv('DB_NAME') ?: 'aurora_store';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["status" => "error", "message" => "Fallo de conexión a MySQL"], JSON_UNESCAPED_UNICODE);
    exit();
}

$conn->set_charset("utf8mb4");
?>