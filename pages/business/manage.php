<?php
$pageTitle = 'Administrar empresas';
$section = 'business';
include '../../components/main.php';
?>

<header class="page-heading">
    <div>
        <p class="kicker">Directorio</p>
        <h1>Administrar empresas</h1>
        <p class="page-description">Consulta los datos, documentos y accesos de cada empresa.</p>
    </div>
    <form id="search-form" role="search" onsubmit="return false;">
        <div class="search-field">
            <i class="bx bx-search" aria-hidden="true"></i>
            <input type="search" class="form-control" id="search-input" aria-label="Buscar empresas" placeholder="Buscar empresa…">
        </div>
        <button class="btn btn-primary" type="submit">Buscar</button>
    </form>
</header>

<section class="card directory" aria-labelledby="companies-title">
    <div class="directory-head">
        <h2 id="companies-title"><i class="bx bx-folder-open" aria-hidden="true"></i> Documentación y accesos</h2>
        <button type="button" class="btn btn-outline-secondary" id="estados-info-btn" data-bs-toggle="popover" data-bs-placement="bottom" data-bs-trigger="hover focus" data-bs-html="true">
            <i class="bx bx-info-circle" aria-hidden="true"></i> Simbología
        </button>
    </div>
    <?php include 'components/empresas-table.php'; ?>
    <?php include 'components/pagination.php'; ?>
</section>

<!-- Incluir todos los modales -->
<?php include 'modals/modal-proof-address.php'; ?>
<?php include 'modals/modal-constancy.php'; ?>
<?php include 'modals/modal-32d.php'; ?>
<?php include 'modals/modal-web.php'; ?>
<?php include 'modals/modal-accounts.php'; ?>
<?php include 'modals/modal-phone.php'; ?>
<?php include 'modals/modal-email.php'; ?>
<?php include 'modals/modal-end-domain.php'; ?>
<?php include 'modals/modal-password-sat.php'; ?>
<?php include 'modals/modal-stamps-sat.php'; ?>
<?php include 'modals/modal-fiel.php'; ?>
<?php include 'modals/modal-password-bank.php'; ?>
<?php include 'modals/modal-permanent-files.php'; ?>
<?php include 'modals/modal-states-account.php'; ?>
<?php include 'modals/modal-banks-cover.php'; ?>
<?php include 'modals/modal-imss.php'; ?>
<?php include 'modals/iofacturo.php'; ?>


<!-- Plantilla popover estados -->
<div id="estados-info-template" class="d-none">
    <div class="d-flex flex-column gap-2" style="min-width:220px;">
        <div class="d-flex align-items-center gap-2">
            <i class="bx bx-check-circle text-success fs-5"></i>
            <span class="small">Completado: toda la información está actualizada y verificada.</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <i class="bx bx-search-alt text-info fs-5"></i>
            <span class="small">Revisión: el documento recién cargado se encuentra en espera de validación.</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <i class="bx bx-time-five text-warning fs-5"></i>
            <span class="small">Archivo faltante: el documento reportado no se encuentra disponible o requiere complementarlo.</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <i class="bx bx-error text-danger fs-5"></i>
            <span class="small">Rechazado: el documento en revisión fue rechazado y requiere reemplazo.</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <i class="bx bx-x-circle text-danger fs-5"></i>
            <span class="small">Sin datos: no se ha registrado información para este campo.</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <i class="bx bxs-circle pulse-red text-danger fs-5"></i>
            <span class="small">Urgente: requiere atención inmediata.</span>
        </div>
    </div>
</div>

<!-- JavaScript principal -->
<script src="scripts/manage.js?v=2"></script>
<?php include 'modals/modal-edicion.php'; ?>
<script src="scripts/inline-edicion.js"></script>

<?php include '../../components/footer.php'; ?>
