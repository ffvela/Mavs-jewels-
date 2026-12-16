<?php
declare(strict_types=1);

/** Conexión única a MySQL mediante PDO, con consultas preparadas y errores como excepciones. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function conexion(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $_ENV['DB_HOST'], $_ENV['DB_PORT'] ?? '3306', $_ENV['DB_NAME']);
            self::$pdo = new PDO($dsn, $_ENV['DB_USER'], $_ENV['DB_PASS'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                // rowCount() = filas encontradas, no solo cambiadas: reservar una pieza no única no cambia la fila
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ]);
            // Hora de Chile continental: -03:00 en verano y -04:00 en invierno (la misma que usa PHP)
            $offset = (new DateTime('now', new DateTimeZone('America/Santiago')))->format('P');
            self::$pdo->exec("SET time_zone = '$offset'");
        }
        return self::$pdo;
    }
}
