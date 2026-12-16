<?php
declare(strict_types=1);

/** Contenidos editables del sitio: punto de venta, testimonios, ejemplos de encargos, piedras y clics de WhatsApp. */
final class Contenido
{
    public static function puntosDeVenta(): array {
        return Database::conexion()->query(
            "SELECT * FROM punto_venta WHERE visible = 1 AND fecha_fin >= CURDATE() ORDER BY fecha_inicio LIMIT 4")->fetchAll();
    }

    /** Ejemplos de encargos visibles para la página Personalizadas (los 3 más recientes). */
    public static function casosEncargo(): array {
        return Database::conexion()->query(
            "SELECT * FROM caso_encargo WHERE visible = 1 ORDER BY creado_en DESC LIMIT 3")->fetchAll();
    }

    public static function testimonios(): array {
        return Database::conexion()->query(
            "SELECT * FROM testimonio WHERE visible = 1 ORDER BY id_testimonio LIMIT 3")->fetchAll();
    }

    public static function piedras(): array {
        return Database::conexion()->query("SELECT * FROM piedra ORDER BY id_piedra")->fetchAll();
    }

    /** Registra un clic en el botón de WhatsApp (RF-25). */
    public static function registrarClic(string $pagina): void {
        Database::conexion()->prepare("INSERT INTO clic_whatsapp (pagina, fecha) VALUES (?, NOW())")
            ->execute([mb_substr($pagina, 0, 120)]);
    }

    public static function clicsDelMes(): int {
        return (int)Database::conexion()->query(
            "SELECT COUNT(*) FROM clic_whatsapp
              WHERE fecha >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn();
    }

    /* ---------- Panel: puntos de venta ---------- */

    /** Todos los puntos de venta, los próximos primero y los ya pasados al final. */
    public static function listarPuntos(): array {
        return Database::conexion()->query(
            "SELECT *, fecha_fin < CURDATE() AS pasado FROM punto_venta
              ORDER BY fecha_fin < CURDATE(), fecha_inicio")->fetchAll();
    }

    public static function buscarPunto(int $id): ?array {
        $st = Database::conexion()->prepare("SELECT * FROM punto_venta WHERE id_punto = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function guardarPunto(array $d): void {
        $valores = [$d['lugar'], $d['direccion'], $d['fecha_inicio'], $d['fecha_fin'], $d['horario'], $d['visible']];
        if ($d['id_punto']) {
            Database::conexion()->prepare(
                "UPDATE punto_venta SET lugar = ?, direccion = ?, fecha_inicio = ?, fecha_fin = ?, horario = ?, visible = ?
                  WHERE id_punto = ?")->execute([...$valores, $d['id_punto']]);
        } else {
            Database::conexion()->prepare(
                "INSERT INTO punto_venta (lugar, direccion, fecha_inicio, fecha_fin, horario, visible)
                 VALUES (?, ?, ?, ?, ?, ?)")->execute($valores);
        }
    }

    public static function borrarPunto(int $id): void {
        Database::conexion()->prepare("DELETE FROM punto_venta WHERE id_punto = ?")->execute([$id]);
    }

    /* ---------- Panel: testimonios ---------- */

    public static function listarTestimonios(): array {
        return Database::conexion()->query("SELECT * FROM testimonio ORDER BY id_testimonio")->fetchAll();
    }

    public static function buscarTestimonio(int $id): ?array {
        $st = Database::conexion()->prepare("SELECT * FROM testimonio WHERE id_testimonio = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function guardarTestimonio(array $d): void {
        $valores = [$d['nombre_mostrado'], $d['tipo_identificacion'], $d['texto'], $d['video'], $d['visible']];
        if ($d['id_testimonio']) {
            Database::conexion()->prepare(
                "UPDATE testimonio SET nombre_mostrado = ?, tipo_identificacion = ?, texto = ?, video = ?, visible = ?
                  WHERE id_testimonio = ?")->execute([...$valores, $d['id_testimonio']]);
        } else {
            Database::conexion()->prepare(
                "INSERT INTO testimonio (nombre_mostrado, tipo_identificacion, texto, video, visible)
                 VALUES (?, ?, ?, ?, ?)")->execute($valores);
        }
    }

    public static function borrarTestimonio(int $id): void {
        Database::conexion()->prepare("DELETE FROM testimonio WHERE id_testimonio = ?")->execute([$id]);
    }

    /* ---------- Panel: ejemplos de encargos ---------- */

    public static function listarCasos(): array {
        return Database::conexion()->query("SELECT * FROM caso_encargo ORDER BY creado_en DESC")->fetchAll();
    }

    public static function buscarCaso(int $id): ?array {
        $st = Database::conexion()->prepare("SELECT * FROM caso_encargo WHERE id_caso = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Crea o actualiza el caso y devuelve su id. La foto se guarda aparte con cambiarFotoCaso(). */
    public static function guardarCaso(array $d): int {
        $valores = [$d['titulo'], $d['para'] ?: null, $d['texto'], $d['detalles'] ?: null, $d['visible']];
        if ($d['id_caso']) {
            Database::conexion()->prepare(
                "UPDATE caso_encargo SET titulo = ?, para = ?, texto = ?, detalles = ?, visible = ? WHERE id_caso = ?")
                ->execute([...$valores, $d['id_caso']]);
            return $d['id_caso'];
        }
        Database::conexion()->prepare(
            "INSERT INTO caso_encargo (titulo, para, texto, detalles, visible, foto, creado_en) VALUES (?, ?, ?, ?, ?, '', NOW())")
            ->execute($valores);
        return (int)Database::conexion()->lastInsertId();
    }

    public static function ocultarCaso(int $id): void {
        Database::conexion()->prepare("UPDATE caso_encargo SET visible = 0 WHERE id_caso = ?")->execute([$id]);
    }

    public static function cambiarFotoCaso(int $id, string $ruta): void {
        Database::conexion()->prepare("UPDATE caso_encargo SET foto = ? WHERE id_caso = ?")->execute([$ruta, $id]);
    }

    /** Borra el caso y devuelve la ruta de su foto para eliminar el archivo. */
    public static function borrarCaso(int $id): ?string {
        $caso = self::buscarCaso($id);
        if (!$caso) return null;
        Database::conexion()->prepare("DELETE FROM caso_encargo WHERE id_caso = ?")->execute([$id]);
        return $caso['foto'] ?: null;
    }

    /* ---------- Piedras (página Piedras y fichas de producto) ---------- */

    /** Piedras para el panel, con cuántas piezas las usan. */
    public static function listarPiedrasPanel(): array {
        return Database::conexion()->query(
            "SELECT pi.*, COUNT(pp.id_producto) AS en_piezas FROM piedra pi
               LEFT JOIN producto_piedra pp ON pp.id_piedra = pi.id_piedra
              GROUP BY pi.id_piedra ORDER BY pi.nombre")->fetchAll();
    }

    public static function buscarPiedra(int $id): ?array {
        $st = Database::conexion()->prepare("SELECT * FROM piedra WHERE id_piedra = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function cambiarSignificadoPiedra(int $id, string $significado): void {
        Database::conexion()->prepare("UPDATE piedra SET significado = ? WHERE id_piedra = ?")->execute([$significado, $id]);
    }

    public static function cambiarFotoPiedra(int $id, ?string $ruta): void {
        Database::conexion()->prepare("UPDATE piedra SET foto = ? WHERE id_piedra = ?")->execute([$ruta, $id]);
    }

    /** Fotos subidas desde el panel, por nombre de piedra (las usa gema()). */
    public static function fotosPiedras(): array {
        return Database::conexion()->query("SELECT nombre, foto FROM piedra WHERE foto IS NOT NULL AND foto <> ''")
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** Videos disponibles en public/video. Se suben por FTP o cPanel, porque pesan demasiado para el formulario. */
    public static function videosDisponibles(): array {
        $archivos = glob(PUBLIC_DIR . '/video/*.mp4') ?: [];
        return array_map('basename', $archivos);
    }

    /** Nombre que se muestra bajo un testimonio, según cómo autorizó la clienta ser identificada. */
    public static function firmaTestimonio(array $t): string {
        return $t['tipo_identificacion'] === 'anonimo' || trim((string)$t['nombre_mostrado']) === ''
            ? 'Clienta de Mavs Jewelry'
            : (string)$t['nombre_mostrado'];
    }
}
