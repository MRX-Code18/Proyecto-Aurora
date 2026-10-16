<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';

$d = json_decode(file_get_contents('php://input'), true) ?: [];
$a = $d['action'] ?? ($_GET['action'] ?? '');
function out($x){ echo json_encode($x); exit; }
function err($m,$c=400){ http_response_code($c); out(["status"=>"error","message"=>$m]); }

if ($a === 'login') {
  $st = $conn->prepare("SELECT id_proveedor,nombre,password_hash,rol FROM proveedores WHERE usuario=? AND activo=1");
  $u = trim($d['usuario'] ?? ''); $st->bind_param("s",$u); $st->execute();
  $r = $st->get_result()->fetch_assoc();
  if (!$r || !password_verify($d['password'] ?? '', $r['password_hash'])) err("Usuario o contraseña incorrectos",401);
  session_regenerate_id(true);
  $_SESSION['u'] = ["id"=>(int)$r['id_proveedor'],"nombre"=>$r['nombre'],"rol"=>$r['rol']];
  out(["status"=>"success","user"=>$_SESSION['u']]);
}
if ($a === 'logout') { session_destroy(); out(["status"=>"success"]); }
if ($a === 'me') { out(["status"=>isset($_SESSION['u'])?"success":"error","user"=>$_SESSION['u'] ?? null]); }

if (!isset($_SESSION['u'])) err("Sesión requerida",401);
$me = $_SESSION['u']; $admin = $me['rol']==='admin';

if ($a === 'productos') {
  $sql = "SELECT p.id,p.nombre,p.categoria,p.genero,p.precio,p.precio_anterior,p.en_oferta,p.id_proveedor,v.nombre AS proveedor
          FROM productos p LEFT JOIN proveedores v ON v.id_proveedor=p.id_proveedor";
  if ($admin) { $r = $conn->query("$sql ORDER BY p.id"); }
  else { $st=$conn->prepare("$sql WHERE p.id_proveedor=? ORDER BY p.id"); $st->bind_param("i",$me['id']); $st->execute(); $r=$st->get_result(); }
  out(["status"=>"success","items"=>$r->fetch_all(MYSQLI_ASSOC)]);
}

if ($a === 'guardar') { // precio, % de descuento o quitar oferta
  $id=(int)$d['id'];
  $st=$conn->prepare("SELECT precio,precio_anterior,id_proveedor FROM productos WHERE id=?"); $st->bind_param("i",$id); $st->execute();
  $p=$st->get_result()->fetch_assoc();
  if (!$p || (!$admin && (int)$p['id_proveedor']!==$me['id'])) err("Sin permiso sobre este producto",403);
  $precio=(float)$p['precio']; $old=$p['precio_anterior']; $of=$old!==null?1:0;
  $modo=$d['modo'] ?? 'precio';
  if ($modo==='precio') {
    $n=round((float)$d['precio'],2); if ($n<=0) err("Precio inválido");
    $precio=$n; if ($old!==null && $old<=$precio){ $old=null; $of=0; }
  } elseif ($modo==='descuento') {
    $pct=(float)$d['porcentaje']; if ($pct<=0||$pct>=90) err("Porcentaje entre 1 y 89");
    $base=$old!==null?(float)$old:$precio; $old=$base; $precio=round($base*(1-$pct/100)); $of=1;
  } elseif ($modo==='quitar') {
    if ($old!==null) $precio=(float)$old; $old=null; $of=0;
  }
  $st=$conn->prepare("UPDATE productos SET precio=?,precio_anterior=?,en_oferta=? WHERE id=?");
  $st->bind_param("ddii",$precio,$old,$of,$id); $st->execute();
  out(["status"=>"success","precio"=>$precio,"precio_anterior"=>$old,"en_oferta"=>$of]);
}

if (!$admin) err("Solo administrador",403);

if ($a === 'proveedores') { out(["status"=>"success","items"=>$conn->query("SELECT id_proveedor,nombre,usuario,rol,activo FROM proveedores ORDER BY id_proveedor")->fetch_all(MYSQLI_ASSOC)]); }
if ($a === 'crear_proveedor') {
  $n=trim($d['nombre']??''); $u=trim($d['usuario']??''); $pw=$d['password']??'';
  if ($n===''||$u===''||strlen($pw)<8) err("Nombre, usuario y contraseña (mín. 8) son obligatorios");
  $h=password_hash($pw,PASSWORD_BCRYPT);
  $st=$conn->prepare("INSERT INTO proveedores (nombre,usuario,password_hash) VALUES (?,?,?)"); $st->bind_param("sss",$n,$u,$h);
  if (!$st->execute()) err("Ese usuario ya existe");
  out(["status"=>"success"]);
}
if ($a === 'asignar') { // asignar producto a proveedor ('' = sin proveedor)
  $id=(int)$d['id']; $pv=($d['id_proveedor']??'')===''?null:(int)$d['id_proveedor'];
  $st=$conn->prepare("UPDATE productos SET id_proveedor=? WHERE id=?"); $st->bind_param("ii",$pv,$id); $st->execute();
  out(["status"=>"success"]);
}
err("Acción desconocida");
