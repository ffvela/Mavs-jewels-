<?php
declare(strict_types=1);

final class Administradora
{
    public const MAX_INTENTOS = 5;
    public const MINUTOS_BLOQUEO = 15;

    public static function buscarPorUsuario(string $usuario): ?array {
        $st = Database::conexion()->prepare("SELECT * FROM administradora WHERE usuario = ?");
        $st->execute([$usuario]);
        return $st->fetch() ?: null;
    }

    public static function registrarAccesoExitoso(int $id): void {
        Database::conexion()->prepare(
            "UPDATE administradora SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = NOW()
              WHERE id_admin = ?")->execute([$id]);
    }

    /**
     * Registra un intento fallido desde una IP. El bloqueo es por IP y no por cuenta: así quien prueba
     * contraseñas queda bloqueado, pero no puede dejar a la administradora sin acceso desde su propio equipo.
     */
    public static function registrarIntentoFallido(string $ipHash, ?int $idAdmin): void {
        $db = Database::conexion();
        $db->prepare("INSERT INTO intento_acceso (ip_hash, fecha) VALUES (?, NOW())")->execute([$ipHash]);
        $db->exec("DELETE FROM intento_acceso WHERE fecha < NOW() - INTERVAL 1 DAY");   // limpieza
        if ($idAdmin !== null) {   // solo informativo
            $db->prepare("UPDATE administradora SET intentos_fallidos = LEAST(intentos_fallidos + 1, 100)
                           WHERE id_admin = ?")->execute([$idAdmin]);
        }
    }

    /** ¿Esta IP falló 5 veces o más en los últimos 15 minutos? */
    public static function ipBloqueada(string $ipHash): bool {
        $st = Database::conexion()->prepare(
            "SELECT COUNT(*) FROM intento_acceso
              WHERE ip_hash = ? AND fecha > NOW() - INTERVAL " . self::MINUTOS_BLOQUEO . " MINUTE");
        $st->execute([$ipHash]);
        return (int)$st->fetchColumn() >= self::MAX_INTENTOS;
    }

    public static function limpiarIntentos(string $ipHash): void {
        Database::conexion()->prepare("DELETE FROM intento_acceso WHERE ip_hash = ?")->execute([$ipHash]);
    }

    public static function crear(string $usuario, string $correo, string $contrasena): void {
        Database::conexion()->prepare(
            "INSERT INTO administradora (usuario, correo, hash_contrasena, intentos_fallidos) VALUES (?, ?, ?, 0)")
            ->execute([$usuario, $correo, password_hash($contrasena, PASSWORD_DEFAULT)]);
    }
}
