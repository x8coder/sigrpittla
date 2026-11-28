
<?php
session_start();

require_once __DIR__ . '/../../config/conexion.php';

/* =====================================
   VALIDAR SESIÓN Y PERMISOS
===================================== */

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../auth/login.php');
    exit;
}

$rolesPermitidos = ['administrador', 'coordinador'];

if (!in_array($_SESSION['rol'] ?? '', $rolesPermitidos, true)) {
    header('Location: ../../auth/login.php');
    exit;
}

/* =====================================
   OBTENER ESTADÍSTICAS
===================================== */

$estadisticas = [
    'alumnos' => 0,
    'organizaciones' => 0,
    'convenios' => 0,
    'oportunidades' => 0,
    'residencias' => 0,
    'postulaciones' => 0
];

$tablas = [
    'alumnos' => 'alumnos',
    'organizaciones' => 'organizaciones',
    'convenios' => 'convenios',
    'oportunidades' => 'oportunidades',
    'residencias' => 'residencias',
    'postulaciones' => 'postulaciones'
];

try {
    foreach ($tablas as $clave => $tabla) {
        $consulta = $conexion->query("SELECT COUNT(*) FROM `$tabla`");
        $estadisticas[$clave] = (int) $consulta->fetchColumn();
    }
} catch (PDOException $e) {
    $errorEstadisticas = 'No fue posible cargar todas las estadísticas.';
}

$nombreUsuario = htmlspecialchars(
    $_SESSION['nombre'] ?? 'Usuario',
    ENT_QUOTES,
    'UTF-8'
);

$rolUsuario = htmlspecialchars(
    ucfirst($_SESSION['rol'] ?? 'Administrador'),
    ENT_QUOTES,
    'UTF-8'
);

function formatoNumero($numero) {
    return number_format($numero, 0, '.', ',');
}
?>

<!DOCTYPE html>
<html lang="es" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#101713">

    <title>Panel administrativo | SIGRP-ITTLA</title>

    <link rel="stylesheet" href="../assets/css/admin.css">
</head>

<body>

<div class="dashboard">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">

        <?php require_once __DIR__ . '/includes/header.php'; ?>

        <section class="dashboard-content">

            <div class="welcome-section">
                <div>
                    <span class="section-tag">PANEL DE CONTROL</span>

                    <h1>Bienvenido, <?= $nombreUsuario ?></h1>

                    <p>
                        Aquí puedes consultar y gestionar los procesos
                        de residencias profesionales.
                    </p>
                </div>

                <div class="welcome-date">
                    <span>Tu perfil</span>
                    <strong><?= $rolUsuario ?></strong>
                </div>
            </div>

            <?php if (isset($errorEstadisticas)): ?>
                <div class="dashboard-alert">
                    <?= htmlspecialchars($errorEstadisticas) ?>
                </div>
            <?php endif; ?>

            <!-- ESTADÍSTICAS -->

            <div class="section-heading">
                <div>
                    <h2>Resumen general</h2>
                    <p>Información actual de SIGRP-ITTLA</p>
                </div>
            </div>

            <div class="stats-grid">

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Alumnos registrados</span>
                        <div class="stat-icon">
                            <i class="icon">A</i>
                        </div>
                    </div>

                    <strong><?= formatoNumero($estadisticas['alumnos']) ?></strong>
                    <small>Estudiantes en el sistema</small>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Organizaciones</span>
                        <div class="stat-icon">
                            <i class="icon">O</i>
                        </div>
                    </div>

                    <strong><?= formatoNumero($estadisticas['organizaciones']) ?></strong>
                    <small>Empresas e instituciones</small>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Convenios</span>
                        <div class="stat-icon">
                            <i class="icon">C</i>
                        </div>
                    </div>

                    <strong><?= formatoNumero($estadisticas['convenios']) ?></strong>
                    <small>Convenios registrados</small>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Oportunidades</span>
                        <div class="stat-icon">
                            <i class="icon">P</i>
                        </div>
                    </div>

                    <strong><?= formatoNumero($estadisticas['oportunidades']) ?></strong>
                    <small>Oportunidades disponibles</small>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Residencias</span>
                        <div class="stat-icon">
                            <i class="icon">R</i>
                        </div>
                    </div>

                    <strong><?= formatoNumero($estadisticas['residencias']) ?></strong>
                    <small>Proyectos de residencia</small>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span>Postulaciones</span>
                        <div class="stat-icon">
                            <i class="icon">S</i>
                        </div>
                    </div>

                    <strong><?= formatoNumero($estadisticas['postulaciones']) ?></strong>
                    <small>Solicitudes registradas</small>
                </article>

            </div>

            <!-- ACCESOS RÁPIDOS -->

            <div class="section-heading quick-heading">
                <div>
                    <h2>Gestión del sistema</h2>
                    <p>Accede rápidamente a los módulos principales.</p>
                </div>
            </div>

            <div class="modules-grid">

                <a href="../../modules/organizaciones/index.php" class="module-card">
                    <span class="module-symbol">01</span>
                    <div>
                        <h3>Organizaciones</h3>
                        <p>Administrar empresas e instituciones.</p>
                    </div>
                    <span class="module-arrow">→</span>
                </a>

                <a href="../../modules/convenios/index.php" class="module-card">
                    <span class="module-symbol">02</span>
                    <div>
                        <h3>Convenios</h3>
                        <p>Consultar y gestionar convenios.</p>
                    </div>
                    <span class="module-arrow">→</span>
                </a>

                <div class="module-card module-pending">
                    <span class="module-symbol">03</span>
                    <div>
                        <h3>Alumnos</h3>
                        <p>Gestión de estudiantes.</p>
                    </div>
                    <span class="module-arrow">→</span>
                </div>

                <div class="module-card module-pending">
                    <span class="module-symbol">04</span>
                    <div>
                        <h3>Residencias</h3>
                        <p>Control de proyectos y procesos.</p>
                    </div>
                    <span class="module-arrow">→</span>
                </div>

                <div class="module-card module-pending">
                    <span class="module-symbol">05</span>
                    <div>
                        <h3>Asesores</h3>
                        <p>Asignación y seguimiento docente.</p>
                    </div>
                    <span class="module-arrow">→</span>
                </div>

                <div class="module-card module-pending">
                    <span class="module-symbol">06</span>
                    <div>
                        <h3>Reportes</h3>
                        <p>Información general de residencias.</p>
                    </div>
                    <span class="module-arrow">→</span>
                </div>

            </div>

        </section>

        <footer class="dashboard-footer">
            SIGRP-ITTLA © 2026
            <span>Sistema de Gestión y Seguimiento de Residencias Profesionales</span>
        </footer>

    </main>

</div>

<script src="assets/js/admin.js" defer></script>

</body>
</html>
