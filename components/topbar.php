<header class="workspace-nav">
    <a class="brand-link" href="<?php echo pagesUrl('business/manage.php'); ?>">
        <img src="<?php echo assetsUrl('images/logos/Logo-Codigo-Chips-Invertido.png'); ?>" alt="Código &amp; Chips" width="82" height="82">
    </a>
    <nav class="workspace-links" aria-label="Navegación principal">
        <a href="<?php echo pagesUrl('business/manage.php'); ?>" <?php if ($section === 'business') echo 'aria-current="page"'; ?>>
            <i class="bx bx-buildings" aria-hidden="true"></i> Empresas
        </a>
        <a href="<?php echo pagesUrl('users/manage.php'); ?>" data-requires="admin" <?php if ($section === 'users') echo 'aria-current="page"'; ?>>
            <i class="bx bx-group" aria-hidden="true"></i> Usuarios
        </a>
    </nav>
    <div class="workspace-tools">
        <div class="dropdown">
            <button type="button" class="topbar-button" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="bx bx-user-circle" aria-hidden="true"></i>
                Cuenta
                <i class="bx bx-chevron-down" aria-hidden="true"></i>
            </button>
            <div class="dropdown-menu" aria-labelledby="page-header-user-dropdown">
                <h6 class="dropdown-header">
                    Bienvenido
                    <small class="d-block text-muted mt-1 d-none" id="topbar-user-email"></small>
                    <small class="d-block text-muted mt-1 d-none" id="topbar-user-departamento"></small>
                </h6>
                <a class="dropdown-item" href="<?php echo pagesUrl('business/manage.php'); ?>">
                    <i class="bx bx-buildings" aria-hidden="true"></i> Administrar empresas
                </a>
                <a class="dropdown-item d-none" id="topbar-manage-users-link" href="<?php echo pagesUrl('users/manage.php'); ?>" data-requires="admin" aria-hidden="true" tabindex="-1">
                    <i class="bx bx-group" aria-hidden="true"></i> Administrar usuarios
                </a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item text-danger" href="<?php echo pagesUrl('auth/logout.php'); ?>">
                    <i class="bx bx-log-out" aria-hidden="true"></i> Cerrar sesión
                </a>
            </div>
        </div>
        <button type="button" class="topbar-button" id="light-dark-mode" aria-label="Cambiar tema" title="Cambiar tema">
            <i class="bx bx-moon light-mode" aria-hidden="true"></i>
            <i class="bx bx-sun dark-mode" aria-hidden="true"></i>
        </button>
    </div>
</header>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const manageUsersLink = document.getElementById('topbar-manage-users-link');
        const firstNameEl = document.getElementById('topbar-user-firstname');
        const emailEl = document.getElementById('topbar-user-email');
        const departamentoEl = document.getElementById('topbar-user-departamento');
        if (!manageUsersLink) {
            return;
        }
        const applyManageUsersVisibility = () => {
            const isAdmin = !!(window.appPermissions && window.appPermissions.isAdmin);
            manageUsersLink.classList.toggle('d-none', !isAdmin);
            if (isAdmin) {
                manageUsersLink.removeAttribute('aria-hidden');
                manageUsersLink.removeAttribute('tabindex');
            } else {
                manageUsersLink.setAttribute('aria-hidden', 'true');
                manageUsersLink.setAttribute('tabindex', '-1');
            }
        };
        applyManageUsersVisibility();
        window.addEventListener('permissions:updated', applyManageUsersVisibility);

        // Mostrar los datos de la sesión de esta pestaña.
        const decodeJwtPayload = (token) => {
            if (!token || typeof token !== 'string') return null;
            const parts = token.split('.');
            if (parts.length !== 3) return null;
            try {
                let payload = parts[1].replace(/-/g, '+').replace(/_/g, '/');
                while (payload.length % 4 !== 0) payload += '=';
                const json = atob(payload);
                return JSON.parse(json);
            } catch (e) {
                return null;
            }
        };

        const getFirstNameFromEmail = (email) => {
            if (!email || typeof email !== 'string') return '';
            const local = email.split('@')[0] || '';
            if (!local) return '';
            // Separar por . _ - o espacios y tomar la primera parte
            const raw = (local.split(/[._\-\s]+/)[0] || local).trim();
            if (!raw) return '';
            return raw.charAt(0).toUpperCase() + raw.slice(1).toLowerCase();
        };

        try {
            const token = sessionStorage.getItem('token');
            const payload = decodeJwtPayload(token) || {};
            const possibleId = payload && (payload.id ?? payload.userId ?? payload.user_id ?? payload.usuarioId ?? payload.usuario_id ?? null);
            let resolvedUserId = null;
            if (typeof possibleId === 'number' && Number.isFinite(possibleId)) {
                resolvedUserId = possibleId;
            } else if (typeof possibleId === 'string' && possibleId.trim() !== '') {
                const parsedId = parseInt(possibleId.trim(), 10);
                if (!Number.isNaN(parsedId)) {
                    resolvedUserId = parsedId;
                }
            }
            if (resolvedUserId !== null) {
                window.appCurrentUserId = resolvedUserId;
            } else if (typeof window.appCurrentUserId === 'undefined') {
                window.appCurrentUserId = null;
            }
            const email = typeof payload.email === 'string' ? payload.email : '';
            const firstName = getFirstNameFromEmail(email);
            const departamento = typeof payload.departamento === 'string' && payload.departamento.trim() !== '' ?
                payload.departamento :
                'Sin departamento';

            if (firstNameEl && firstName) {
                firstNameEl.textContent = ', ' + firstName;
            }
            if (emailEl && email) {
                emailEl.textContent = email;
                emailEl.classList.remove('d-none');
            }
            if (departamentoEl) {
                departamentoEl.textContent = departamento;
                departamentoEl.classList.remove('d-none');
            }
        } catch (err) {
            // Silencioso: si no hay token válido, dejamos solo "Bienvenido"
        } finally {
            if (typeof window.appCurrentUserId === 'undefined') {
                window.appCurrentUserId = null;
            }
        }
    });
</script>
