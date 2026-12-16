<?php
// Limita los intentos de login por usuario (email) y por IP
include_once __DIR__ . '/../config/conectorBD.php';
class LimiteIntentos extends conector
{
	private int $maxIntentosUsuario = 5;
	private int $maxIntentosIp = 25;
	private int $minutos = 60;

    public function excedido(array $usuarios, string $ip): bool
    {
		try {
			// Los intentos fallidos se atribuyen al correo, incluso si hay varios IDs heredados.
			$ids = $usuarios ?: [0];
			$marcas = implode(',', array_fill(0, count($ids), '?'));
			$sql = "SELECT
				SUM(CASE WHEN usuario IN ($marcas) AND id > COALESCE((
					SELECT MAX(id) FROM login_log
					WHERE usuario IN ($marcas) AND evento = 'password_reset' AND exito = 1
				), 0) THEN 1 ELSE 0 END) AS total_usuario,
				SUM(CASE WHEN ip = ? THEN 1 ELSE 0 END) AS total_ip
				FROM login_log
				WHERE exito = 0
				AND (evento IS NULL OR evento <> 'ban')
				AND fecha > (NOW() - INTERVAL {$this->minutos} MINUTE)";
			$res = $this->preparar($sql, [...$ids, ...$ids, $ip]);
			if ($res instanceof mysqli_result && ($row = $res->fetch_assoc())) {
				$totalUsuario = (int) ($row['total_usuario'] ?? 0);
				$totalIp = (int) ($row['total_ip'] ?? 0);
				return ($usuarios !== [] && $totalUsuario >= $this->maxIntentosUsuario)
					|| $totalIp >= $this->maxIntentosIp;
			}
		} catch (Throwable $exception) {
			// El registro de intentos es una protección auxiliar; su ausencia no debe bloquear usuarios válidos.
			error_log('Login rate limiter unavailable: ' . $exception->getMessage());
        }
        return false;
    }
}
