<?php

declare(strict_types=1);

// Ejecutar con php tests/usuario_login.php. No necesita servidor ni datos reales.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../api/controllers/adminUsuarios.php';

final class FilasPrueba extends mysqli_result
{
    public function __construct(private array $filas) {}

    public function fetch_assoc(): ?array
    {
        return array_shift($this->filas);
    }
}

final class UsuariosPrueba extends AdministradorUsuario
{
    public bool $truncar = false;
    private array $respaldo = [];

    public function __construct(public array $filas) {}

    protected function getConn(): mysqli
    {
        throw new LogicException('La prueba no permite conexiones a MySQL.');
    }

    public function iniciarTransaccion(): void { $this->respaldo = $this->filas; }
    public function confirmarTransaccion(): void { $this->respaldo = []; }
    public function revertirTransaccion(): void { $this->filas = $this->respaldo; }

    public function preparar(string $query, array $params = [], string $types = ''): mysqli_result|bool
    {
        if (str_starts_with($query, 'UPDATE usuario SET contrasena')) {
            [$hash, $id] = $params;
            if (isset($this->filas[$id])) {
                $this->filas[$id]['contrasena'] = $this->truncar ? substr($hash, 0, 40) : $hash;
            }
            return true;
        }
        if (str_starts_with($query, 'SELECT contrasena FROM usuario WHERE id = ?')) {
            return new FilasPrueba(isset($this->filas[$params[0]]) ? [$this->filas[$params[0]]] : []);
        }
        if (str_contains($query, 'FROM usuario WHERE TRIM(email) = ')) {
            $excluir = $params[1] ?? null;
            $email = $excluir === null ? $params[0] : ($this->filas[$params[0]]['email'] ?? null);
            $filas = array_filter($this->filas, static fn ($fila) =>
                $fila['email'] === $email && $fila['id'] !== $excluir
            );
            return new FilasPrueba(str_contains($query, 'LIMIT 1') ? array_slice($filas, 0, 1) : $filas);
        }
        throw new LogicException('Consulta inesperada en la prueba.');
    }
}

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$correo = 'compartido@example.test';
$usuarios = new UsuariosPrueba([
    1 => ['id' => 1, 'email' => $correo, 'rol' => 'Admin', 'contrasena' => sha1('Primera-1')],
    2 => ['id' => 2, 'email' => $correo, 'rol' => 'Usuario', 'contrasena' => sha1('Segunda-2')],
    3 => ['id' => 3, 'email' => 'otra@example.test', 'activo' => 0, 'contrasena' => sha1('Inactiva-3')],
]);
$clave = '  Prueba Ñ &+!  ';
comprobar($usuarios->idsPorCorreo($correo) === [1, 2], 'Falta un ID para contar los intentos.');
comprobar($usuarios->actualizarContrasena(2, $clave), 'Falló el cambio de la segunda cuenta.');
$guardadas = $usuarios->filas;
$sesion = $usuarios->dameUsuario(' COMPARTIDO@example.test ', $clave);
comprobar($sesion->id === 2 && $sesion->rol === 'Usuario', 'El login eligió la cuenta o el rol equivocado.');
comprobar($usuarios->dameUsuario($correo, 'Primera-1')->id === 1, 'Falló la cuenta heredada.');
comprobar($usuarios->dameUsuario($correo, 'Segunda-2')->id === 0, 'Se aceptó la contraseña anterior.');
comprobar($usuarios->dameUsuario($correo, trim($clave))->id === 0, 'Se ignoraron los espacios.');
comprobar($usuarios->dameUsuario('otra@example.test', 'Inactiva-3')->id === -1, 'Se permitió una cuenta inactiva.');
comprobar($usuarios->filas === $guardadas, 'El login modificó una cuenta.');
comprobar(!$usuarios->actualizarContrasena(99, $clave), 'Se confirmó un ID inexistente.');

try {
    $usuarios->actualizarContrasena(2, 'Primera-1');
    throw new LogicException('Se permitió una contraseña ambigua.');
} catch (DomainException) {
    comprobar($usuarios->filas === $guardadas, 'Cambió la contraseña tras el rechazo.');
}

$usuarios->truncar = true;
try {
    $usuarios->actualizarContrasena(2, 'Tercera-3');
    throw new LogicException('Se confirmó un hash incompleto.');
} catch (RuntimeException) {
    comprobar($usuarios->filas === $guardadas, 'No se revirtió el cambio incompleto.');
}

$usuarios->filas[1]['contrasena'] = sha1($clave);
comprobar($usuarios->dameUsuario($correo, $clave)->id === 0, 'Se concedió una sesión ambigua.');
echo "OK. Cambio de contraseña y acceso por cuenta verificados.\n";
