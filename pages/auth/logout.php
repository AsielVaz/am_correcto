<?php

// Destruir sesión y eliminar cookies
session_start();
session_unset();
session_destroy();

// Elimina cookies de sesión personalizadas si existen
setcookie("id", "", time() - 3600, "/");
setcookie("permiso", "", time() - 3600, "/");
setcookie("accesos", "", time() - 3600, "/");

// Elimina el token JWT del localStorage (frontend)
echo '<script>sessionStorage.clear(); localStorage.removeItem("token"); localStorage.removeItem("expire"); localStorage.removeItem("role"); localStorage.removeItem("departamento");</script>';

$pageTitle = 'Cerrar sesión';
include '../../components/main2.php';
?>

    <section class="auth-content" aria-labelledby="auth-title">
        <p class="kicker">Sesión cerrada</p>
        <h1 id="auth-title">¡Hasta luego!</h1>
        <p class="auth-subtitle">Cerraste sesión exitosamente.</p>
        <a href="<?php echo url('/'); ?>" class="btn btn-primary w-100">Iniciar sesión nuevamente <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></a>
        <footer class="auth-footer">&copy; <?php echo date('Y'); ?> EDWorld TCS · Todos los derechos reservados.</footer>
    </section>
</main>
</body>
</html>
