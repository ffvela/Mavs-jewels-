<?php
declare(strict_types=1);

final class AuthController
{
    public function login(): void {
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_validar();
            $ip = ip_cliente();
            $admin = Administradora::buscarPorUsuario(trim($_POST['usuario'] ?? ''));

            if (Administradora::ipBloqueada($ip)) {
                $error = 'Demasiados intentos desde esta conexión. Espera 15 minutos e inténtalo de nuevo.';
            } elseif ($admin && password_verify($_POST['contrasena'] ?? '', $admin['hash_contrasena'])) {
                Administradora::limpiarIntentos($ip);
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$admin['id_admin'];
                $_SESSION['ultima_actividad'] = time();
                Administradora::registrarAccesoExitoso((int)$admin['id_admin']);
                header('Location: /admin/productos');
                exit;
            } else {
                Administradora::registrarIntentoFallido($ip, $admin ? (int)$admin['id_admin'] : null); // al 5.º, esta IP espera 15 min
                $error = 'Usuario o contraseña incorrectos.';
            }
        }
        require __DIR__ . '/../Views/admin/login.php';
    }

    /** Lo llama panel.js mientras la administradora escribe: la sesión ya se renovó al pasar por Auth. */
    public function mantener(): void {
        http_response_code(204);
    }

    public function logout(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_validar();
            $_SESSION = [];
            session_regenerate_id(true);
        }
        redirigir('admin/login');
    }
}
