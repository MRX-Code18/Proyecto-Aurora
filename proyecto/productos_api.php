<?php
// Público: la tienda lee precios actuales de aquí. Si la tabla está vacía, la tienda la siembra una sola vez.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $vacia = $conn->query("SELECT COUNT(*) c FROM productos")->fetch_assoc()['c'] == 0;
  $d = json_decode(file_get_contents('php://input'), true);
  if (!$vacia || !is_array($d)) { echo json_encode(["status"=>"ignored"]); exit; }
  $st = $conn->prepare("INSERT INTO productos (id,nombre,genero,categoria,precio,precio_anterior,en_oferta) VALUES (?,?,?,?,?,?,?)");
  foreach ($d as $p) {
    $id=(int)$p['id']; $n=$p['name']; $g=$p['gender']; $c=$p['category'];
    $pr=(float)$p['price']; $old=$p['oldPrice'] ? (float)$p['oldPrice'] : null; $of=$p['isSale'] ? 1 : 0;
    $st->bind_param("isssddi",$id,$n,$g,$c,$pr,$old,$of); $st->execute();
  }
  echo json_encode(["status"=>"seeded"]); exit;
}

$r = $conn->query("SELECT id, precio, precio_anterior, en_oferta FROM productos");
$out = [];
while ($x = $r->fetch_assoc()) {
  $out[] = ["id"=>(int)$x['id'], "price"=>(float)$x['precio'],
            "oldPrice"=>$x['precio_anterior']!==null ? (float)$x['precio_anterior'] : null,
            "isSale"=>(bool)$x['en_oferta']];
}
echo json_encode($out);
