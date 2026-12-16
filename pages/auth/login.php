<?php
$pageTitle = 'Iniciar sesión';
include "../../components/main2.php";
?>

<script>
    // Redirigir si ya está logueado
    document.addEventListener('DOMContentLoaded', function() {
        const token = sessionStorage.getItem('token');
        const expire = parseInt(sessionStorage.getItem('expire'), 10);
        if (token && expire && Date.now() / 1000 < expire) {
            window.location.href = '<?php echo url("/pages/business/manage.php"); ?>';
        }
    });
</script>

    <section class="auth-content" aria-labelledby="auth-title">
        <p class="kicker">Acceso al sistema</p>
        <h1 id="auth-title">¡Bienvenido!</h1>
        <p class="auth-subtitle">Inicia sesión en tu cuenta para continuar.</p>
        <div id="loginError" class="alert alert-danger d-none" role="alert"></div>
        <form id="loginForm" method="post">
            <label for="user" class="form-label">Correo electrónico</label>
            <div class="auth-input">
                <i class="bx bx-envelope" aria-hidden="true"></i>
                <input type="text" class="form-control" id="user" inputmode="email" autocomplete="username" placeholder="Ingresa tu correo" required>
            </div>
            <label for="password" class="form-label">Contraseña</label>
            <div class="auth-input">
                <i class="bx bx-lock-alt" aria-hidden="true"></i>
                <input type="password" class="form-control" id="password" autocomplete="current-password" placeholder="Ingresa tu contraseña" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Iniciar sesión <i class="bx bx-right-arrow-alt" aria-hidden="true"></i></button>
        </form>
        <footer class="auth-footer">&copy; <?php echo date('Y'); ?> EDWorld TCS · Todos los derechos reservados.</footer>
    </section>
</main>
<script>
    // Manejo de login con fetch
    const loginForm = document.getElementById('loginForm');
    const loginError = document.getElementById('loginError');
    const loginButton = loginForm.querySelector('button[type="submit"]');
    const loginApiUrl = <?php echo json_encode(url('api/routes/apiUsuarios.php'), JSON_UNESCAPED_SLASHES); ?>;
    loginForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        loginError.classList.add('d-none');
        const username = document.getElementById('user').value.trim();
        const password = document.getElementById('password').value;
        if (!username || !password) {
            loginError.textContent = 'Ingresa tu usuario y contraseña.';
            loginError.classList.remove('d-none');
            return;
        }
        const originalButtonContent = loginButton.innerHTML;
        loginButton.disabled = true;
        loginButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Ingresando...';
        try {
            const formData = new FormData();
            formData.append('accion', 'inicio');
            formData.append('email', username);
            formData.append('pass', password);
            const response = await fetch(loginApiUrl, {
                method: 'POST',
                body: formData
            });
            const responseText = await response.text();
            let data;
            try {
                data = responseText ? JSON.parse(responseText) : {};
            } catch (_) {
                throw new Error('El servidor devolvió una respuesta inválida.');
            }
            if (!response.ok) {
                throw new Error(data.error || 'No fue posible iniciar sesión.');
            }
            if (data && data.token) {
                sessionStorage.setItem('token', data.token);
                sessionStorage.setItem('expire', data.expire);
                sessionStorage.setItem('departamento', data.departamento || '');
                if (data.rol) {
                    sessionStorage.setItem('role', data.rol);
                    if (typeof window.refreshAppPermissions === 'function') {
                        window.refreshAppPermissions(data.rol, data.departamento);
                    }
                }
                window.location.href = '<?php echo url("/pages/business/manage.php"); ?>';
            } else if (data && data.error) {
                loginError.textContent = data.error;
                loginError.classList.remove('d-none');
            } else {
                loginError.textContent = 'Usuario o contraseña incorrectos';
                loginError.classList.remove('d-none');
            }
        } catch (err) {
            loginError.textContent = err.message || 'Error de conexión con el servidor';
            loginError.classList.remove('d-none');
        } finally {
            loginButton.disabled = false;
            loginButton.innerHTML = originalButtonContent;
        }
    });
</script>
</body>
</html>
