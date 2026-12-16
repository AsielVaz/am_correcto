<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../utils/jwt_helper.php';
require_once __DIR__ . '/../utils/auth_guard.php';

$accion = isset($_POST['accion']) ? $_POST['accion'] : null;

if (!$accion) {
  respondWithError(400, 'Acción requerida');
}

if ($accion !== 'inicio') {
  requireAuth();
  ensureAdmin();
}

require_once __DIR__ . '/../controllers/adminUsuarios.php';
require_once __DIR__ . '/../controllers/adminLoginLog.php';
require_once __DIR__ . '/../utils/limite_intentos.php';

$casoAgregar = "agregar";
$casoEliminar = "eliminar";
$casoModificar = "modificar";
$casoVerRegistros = "ver";
$casoInicio = "inicio";
$casoVerUnRegistro  = "verUno";
$casoActualizar = "actualizar";
$casoDireccion = "direccion";
$casoSubirImagen = "imagen";
$casoRecuperar = "recuperar-contrasena";
$casoCambiarContrasena = "cambiar-contrasena";
$casoAcender = "acender";
$casoDecender = "desender";
$casoDeshabilitar = "deshabilitar";

function procesarDeshabilitar()
{
  $id = $_POST['id'];
  $admin = new AdministradorUsuario();
  $admin->deshabilitaUsuario($id);
  echo "1";
}


function GUIDv4($trim = true)
{
  // Windows
  if (function_exists('com_create_guid') === true) {
    if ($trim === true)
      return trim(com_create_guid(), '{}');
    else
      return com_create_guid();
  }

  // OSX/Linux
  if (function_exists('openssl_random_pseudo_bytes') === true) {
    $data = openssl_random_pseudo_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);    // set version to 0100
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);    // set bits 6-7 to 10
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
  }

  // Fallback (PHP 4.2+)
  mt_srand((float)microtime() * 10000);
  $charid = strtolower(md5(uniqid(rand(), true)));
  $hyphen = chr(45);                  // "-"
  $lbrace = $trim ? "" : chr(123);    // "{"
  $rbrace = $trim ? "" : chr(125);    // "}"
  $guidv4 = $lbrace .
    substr($charid,  0,  8) . $hyphen .
    substr($charid,  8,  4) . $hyphen .
    substr($charid, 12,  4) . $hyphen .
    substr($charid, 16,  4) . $hyphen .
    substr($charid, 20, 12) .
    $rbrace;
  return $guidv4;
}

function normalizarRol($valor)
{
  if (!is_string($valor)) {
    return 'Usuario';
  }
  $map = [
    'usuario' => 'Usuario',
    'capturista' => 'Capturista',
    'admin' => 'Admin',
    'administrador' => 'Admin'
  ];
  $clave = strtolower(trim($valor));
  return $map[$clave] ?? 'Usuario';
}



function procesarImagen($id)
{

  $carpetaDestino = '/Imagenes/Usuarios/';
  $pesoMaxicoImagen = 2000000;
  $nombreCompuestoImagen = "default.txt";
  $nombre_imagen = basename($_FILES['archivo']['name']);
  $tipo_Imgaen = $_FILES['archivo']['type'];
  $tamanio_imagen = $_FILES['archivo']['size'];

  $casoPng = ".png";
  $casoJpeg = ".jpg";
  //comprovadores de peso y tipo de imagen

  if ($tamanio_imagen < $pesoMaxicoImagen) {
    if ($tipo_Imgaen == "image/jpeg" || $tipo_Imgaen == "image/png") {
      //mueve la imagen a la carpeta seleccionada 
      move_uploaded_file($_FILES['archivo']['tmp_name'], APP_ROOT . $carpetaDestino . $nombre_imagen);
      chmod(appFilesystemPath($carpetaDestino . $nombre_imagen), 0640);
      switch ($tipo_Imgaen) {
        case "image/jpeg":
          $nombreCompuestoImagen = $carpetaDestino . "Imagen" . $id . $casoJpeg;
          break;
        case "image/png":
          $nombreCompuestoImagen = $carpetaDestino . "Imagen" . $id .  $casoPng;
          break;
      }
      rename(APP_ROOT . $carpetaDestino . $nombre_imagen, APP_ROOT . $nombreCompuestoImagen);
      chmod(APP_ROOT . $nombreCompuestoImagen, 0640);
      return $nombreCompuestoImagen;
    } else {
      echo json_encode("El formato de la imagen no esta permitido");
    }
  } else {
    echo json_encode("La imagen supera el tamaño establecido");
  }
}

function idUsuarioSolicitado(): int
{
  $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
  if (!$id) {
    respondWithError(422, 'Usuario inválido.');
  }
  return $id;
}

function correoSolicitado(): string
{
  $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
  if (strlen($email) > 45 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respondWithError(422, 'Escribe un correo válido de hasta 45 caracteres.');
  }
  return $email;
}

function nombreSolicitado(string $campo): ?string
{
  if ($campo !== 'nombre' && !isset($_POST[$campo])) {
    return null;
  }
  $valor = is_string($_POST[$campo] ?? null) ? trim($_POST[$campo]) : '';
  if (($campo === 'nombre' && $valor === '') || mb_strlen($valor, 'UTF-8') > 45) {
    respondWithError(422, 'Escribe el nombre y usa hasta 45 caracteres por campo.');
  }
  return $valor;
}

function nuevaContrasena(): string
{
  $pass = $_POST['pass'] ?? null;
  if (!is_string($pass) || trim($pass) === '' || mb_strlen($pass, 'UTF-8') < 6) {
    respondWithError(422, 'La contraseña debe tener al menos 6 caracteres y no puede contener solo espacios.');
  }
  if (strlen($pass) > 72 || strpbrk($pass, "\0\r\n") !== false || !preg_match('//u', $pass)) {
    respondWithError(422, 'La contraseña supera el límite de 72 bytes o contiene caracteres no admitidos.');
  }
  return $pass;
}

function procesarAlta()
{
  $nombre = nombreSolicitado('nombre');
  $apellidoPaterno = nombreSolicitado('appat');
  $apellidoMaterno = nombreSolicitado('apmat');
  $email = correoSolicitado();
  $rol = normalizarRol($_POST['rol'] ?? '');
  $contrasena = nuevaContrasena();
  $departamento = isset($_POST['departamento']) ? $_POST['departamento'] : null;
  $tipo = 0;
  $empleado = isset($_POST['empleado']) ? $_POST['empleado'] : "0";
  $permisos = "";
  if (isset($_POST['RolAdmin'])) {
    $permisos .= "admin,";
  }
  if (isset($_POST['RolCap'])) {
    $permisos .= "cap,";
  }
  if (isset($_POST['RolCont1'])) {
    $permisos .= "cont1,";
  }
  if (isset($_POST['RolCont2'])) {
    $permisos .= "cont2,";
  }
  if (isset($_POST['RolFact'])) {
    $permisos .= "fact,";
  }
  if (isset($_POST['RolBancos'])) {
    $permisos .= "ban,";
  }
  if (isset($_POST['RodDocumentos'])) {
    $permisos .= "doc,";
  }
  $permisos .= "user";
  $admin = new AdministradorUsuario();
  $admin->insertaUsuario($nombre, $apellidoPaterno, $apellidoMaterno, $email, $contrasena, "3333333333", "No definido", "No definido", "No definido", "No definido", 50, $rol, $departamento, $empleado, GUIDv4(), $permisos);
  echo "1";
}

function procesarActualizacion()
{
  $id = idUsuarioSolicitado();
  $nombre = nombreSolicitado('nombre');
  $apellidoPaterno = nombreSolicitado('appat');
  $apellidoMaterno = nombreSolicitado('apmat');
  $email = correoSolicitado();
  $rol = normalizarRol($_POST['rol'] ?? '');
  $departamento = isset($_POST['departamento']) ? $_POST['departamento'] : null;
  $permisos = "";
  if (isset($_POST['RolAdmin'])) {
    $permisos .= "admin,";
  }
  if (isset($_POST['RolCap'])) {
    $permisos .= "cap,";
  }
  if (isset($_POST['RolCont1'])) {
    $permisos .= "cont1,";
  }
  if (isset($_POST['RolCont2'])) {
    $permisos .= "cont2,";
  }
  if (isset($_POST['RolFact'])) {
    $permisos .= "fact,";
  }
  if (isset($_POST['RodDocumentos'])) {
    $permisos .= "doc,";
  }
  if (isset($_POST['RolBancos'])) {
    $permisos .= "ban,";
  }
  $permisos .= "user";
  $activo = isset($_POST['activo']) ? intval($_POST['activo']) : 1;
  $admin = new AdministradorUsuario();
  $admin->actualizarUsuario($id, $nombre, $apellidoPaterno, $apellidoMaterno, $email, "No definido", "No definido", "No definido", "No definido", "No definido", $permisos, $rol, $departamento, $activo);
  echo "1";
}

function procesarCambioContrasena(bool $recuperacion = false)
{
  $id = idUsuarioSolicitado();
  $pass = nuevaContrasena();
  $token = $recuperacion ? ($_POST['token'] ?? '') : null;
  if ($recuperacion && (!is_string($token) || $token === '')) {
    respondWithError(422, 'Se requiere el código de recuperación.');
  }

  $admin = new AdministradorUsuario();
  if (!$admin->actualizarContrasena($id, $pass, $token)) {
    if ($recuperacion) {
      echo "0";
      return;
    }
    respondWithError(404, 'El usuario no existe.');
  }
  $loginLog = new AdminLoginLog();
  $loginLog->registrar($id, $_SERVER['REMOTE_ADDR'] ?? '', 1, 'password_reset');
  echo $recuperacion ? "1" : json_encode(['success' => true]);
}

function procesarActualizacionDireccion()
{
  $id = idUsuarioSolicitado();
  $direccion = $_POST['direccion'];
  $calle = $_POST['calle'];
  $ciudad = $_POST['ciudad'];
  $pais = $_POST['pais'];
  $email = correoSolicitado();
  $admin = new AdministradorUsuario();
  $admin->actualizarDireccion($id, $email, $calle, $ciudad, $pais, $direccion);
  echo "1";
}

function procesarBaja()
{
  $id = $_POST['id'];
  $admin = new AdministradorUsuario();
  $admin->eliminaUsuario($id);
  echo "1";
}

function procesarAcender()
{
  $id = $_POST['id'];
  $admin = new AdministradorUsuario();
  $admin->acenderUsuario($id);
  echo "1";
}

function procesarDesender()
{
  $id = $_POST['id'];
  $admin = new AdministradorUsuario();
  $admin->desenderUsuario($id);
  echo "1";
}

function procesarImagenUsuario()
{
  $id = $_POST['id'];
  $imagen = procesarImagen($id);
  $admin = new AdministradorUsuario();
  $admin->asignarImagen($id, $imagen);
  echo "1";
}

function inicioSesion()
{
  $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
  $contrasena = $_POST['pass'] ?? null;
  if ($email === '' || !is_string($contrasena) || $contrasena === '') {
    respondWithError(422, 'Usuario y contraseña son obligatorios.');
  }

  $admin = new AdministradorUsuario();
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  $ids = $admin->idsPorCorreo($email);
  $idFallido = $ids[0] ?? null;
  $limite = new LimiteIntentos();
  $loginLog = new AdminLoginLog();
  if ($limite->excedido($ids, $ip)) {
    $loginLog->registrar($idFallido, $ip, 0, 'ban');
    echo json_encode(['error' => 'Demasiados intentos fallidos. Intenta de nuevo en 1 hora.']);
    return;
  }
  $usuario = $admin->dameUsuario($email, $contrasena);
  if ($usuario->id === -1) {
    $loginLog->registrar($idFallido, $ip, 0, 'inactivo');
    echo json_encode(['error' => 'El usuario está inactivo. Contacta al administrador.']);
    return;
  }
  if ($usuario->id <= 0) {
    $loginLog->registrar($idFallido, $ip, 0);
    echo json_encode(['error' => 'Usuario o contraseña incorrectos']);
    return;
  }

  $payload = [
    'id' => $usuario->id,
    'email' => $usuario->email,
    'permisos' => $usuario->permisos,
    'rol' => $usuario->rol,
    'departamento' => $usuario->departamento
  ];
  $token = JwtHelper::generar($payload);
  $loginLog->registrar($usuario->id, $ip, 1);
  echo json_encode([
    'id' => $usuario->id,
    'tipoUsuario' => $usuario->tipoUsuario,
    'permisos' => $usuario->permisos,
    'rol' => $usuario->rol,
    'departamento' => $usuario->departamento,
    'token' => $token,
    'expire' => time() + (int) env('JWT_TTL', 3600)
  ]);
}

try {
  switch ($accion) {
    case $casoAgregar:
      procesarAlta();
      break;
    case $casoActualizar:
      procesarActualizacion();
      break;
    case $casoEliminar:
      procesarBaja();
      break;
    case $casoDeshabilitar:
      procesarDeshabilitar();
      break;
    case $casoInicio:
      inicioSesion();
      break;
    case $casoVerUnRegistro:
      break;
    case $casoDireccion:
      procesarActualizacionDireccion();
      break;
    case $casoSubirImagen:
      procesarImagenUsuario();
      break;
    case $casoRecuperar:
      procesarCambioContrasena(true);
      break;
    case $casoCambiarContrasena:
      procesarCambioContrasena();
      break;
    case $casoAcender:
      procesarAcender();
      break;
    case $casoDecender:
      procesarDesender();
      break;
    default:
      echo '0';
      break;
  }
} catch (DomainException $exception) {
  respondWithError(409, $exception->getMessage());
} catch (Throwable $exception) {
  error_log('User operation failed: ' . $exception->getMessage());
  respondWithError(500, $accion === $casoInicio
    ? 'No fue posible iniciar sesión. Intenta nuevamente.'
    : 'No se pudieron guardar los cambios. Intenta nuevamente.');
}
