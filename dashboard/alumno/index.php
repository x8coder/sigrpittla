
<?php
session_start();

require_once __DIR__ . '/../../config/conexion.php';

/* Verificar sesión */

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../auth/login.php');
    exit;
}

/* Verificar que sea alumno */

if (($_SESSION['rol'] ?? '') !== 'alumno') {
    http_response_code(403);
    exit('No tienes permiso para acceder a este apartado.');
}

/* Consultar información del alumno */

$consulta = $conexion->prepare("
    SELECT
        a.id_alumno,
        a.numero_control,
        a.carrera,
        a.semestre,
        a.correo_institucional,
        a.estado_academico,
        u.nombre_completo
    FROM alumnos a
    INNER JOIN usuarios u
        ON a.id_usuario = u.id_usuario
    WHERE a.id_usuario = :usuario
    LIMIT 1
");

$consulta->execute([
    'usuario' => $_SESSION['id_usuario']
]);

$alumno = $consulta->fetch(PDO::FETCH_ASSOC);

/* Si no existe un perfil de alumno */

if (!$alumno) {
    $errorPerfil = true;
} else {
    $errorPerfil = false;

    /* Consultar residencias del alumno */

    $consultaResidencias = $conexion->prepare("
        SELECT COUNT(*)
        FROM residencias
        WHERE id_alumno = :alumno
    ");

    $consultaResidencias->execute([
        'alumno' => $alumno['id_alumno']
    ]);

    $totalResidencias = (int) $consultaResidencias->fetchColumn();

    /* Consultar documentos entregados */

    $consultaDocumentos = $conexion->prepare("
        SELECT COUNT(*)
        FROM documentos d
        INNER JOIN residencias r
            ON d.id_residencia = r.id_residencia
        WHERE r.id_alumno = :alumno
    ");

    $consultaDocumentos->execute([
        'alumno' => $alumno['id_alumno']
    ]);

    $totalDocumentos = (int) $consultaDocumentos->fetchColumn();
}

function h($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="es" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#101713">

    <title>Panel del alumno | SIGRP-ITTLA</title>

    <link rel="stylesheet" href="assets/alumno.css">
</head>

<body>

<div class="student-layout">

    <!-- BARRA LATERAL -->

    <aside class="sidebar">

        <div class="brand">
            <img src="../../assets/img/log2.png" alt="SIGRP-ITTLA">
            <div>
                <strong>SIGRP</strong>
                <span>ITTLA</span>
            </div>
        </div>

        <div class="menu-label">MENÚ PRINCIPAL</div>

        <nav class="sidebar-menu">

            <a href="index.php" class="menu-item active">
                <span>⌂</span>
                <span>Inicio</span>
            </a>

            <a href="#" class="menu-item disabled">
                <span>▤</span>
                <span>Mi expediente</span>
            </a>

            <a href="#" class="menu-item disabled">
                <span>▧</span>
                <span>Documentos</span>
            </a>

            <a href="#" class="menu-item disabled">
                <span>◷</span>
                <span>Seguimiento</span>
            </a>

            <a href="#" class="menu-item disabled">
                <span>▦</span>
                <span>Oportunidades</span>
            </a>

        </nav>

        <div class="sidebar-bottom">

            <a href="../../logout.php" class="menu-item logout">
                <span>↪</span>
                <span>Cerrar sesión</span>
            </a>

        </div>

    </aside>

    <!-- CONTENIDO PRINCIPAL -->

    <main class="main-content">

        <header class="topbar">

            <div>
                <span class="topbar-label">PORTAL DEL ESTUDIANTE</span>
                <h2>Mi espacio académico</h2>
            </div>

            <div class="topbar-user">
                <div class="user-avatar">
                    <?= !$errorPerfil ? strtoupper(substr($alumno['nombre_completo'], 0, 1)) : 'A' ?>
                </div>

                <div class="user-info">
                    <strong>
                        <?= !$errorPerfil ? h($alumno['nombre_completo']) : 'Alumno' ?>
                    </strong>
                    <span>Estudiante</span>
                </div>
            </div>

        </header>

        <section class="welcome-section">

            <div>
                <span class="eyebrow">SISTEMA DE RESIDENCIAS PROFESIONALES</span>

                <h1>
                    ¡Bienvenido,
                    <?= !$errorPerfil
                        ? h(explode(' ', $alumno['nombre_completo'])[0])
                        : 'estudiante' ?>!
                </h1>

                <p>
                    Consulta tu información académica y administra
                    el proceso de tu residencia profesional desde aquí.
                </p>
            </div>

            <div class="welcome-decoration">
                <span>ITTLA</span>
            </div>

        </section>

        <?php if ($errorPerfil): ?>

            <section class="notice-card">
                <h3>Perfil académico no encontrado</h3>
                <p>
                    Tu cuenta existe, pero todavía no tiene un registro
                    asociado en el apartado de alumnos. Contacta al
                    administrador para revisar tu registro.
                </p>
            </section>

        <?php else: ?>

            <!-- INFORMACIÓN ACADÉMICA -->

            <section class="section-block">

                <div class="section-heading">
                    <div>
                        <span class="eyebrow">INFORMACIÓN PERSONAL</span>
                        <h2>Mi información académica</h2>
                    </div>
                </div>

                <div class="profile-grid">

                    <article class="profile-card">
                        <span>Nombre completo</span>
                        <strong><?= h($alumno['nombre_completo']) ?></strong>
                    </article>

                    <article class="profile-card">
                        <span>Número de control</span>
                        <strong><?= h($alumno['numero_control']) ?></strong>
                    </article>

                    <article class="profile-card">
                        <span>Carrera</span>
                        <strong><?= h($alumno['carrera']) ?></strong>
                    </article>

                    <article class="profile-card">
                        <span>Semestre</span>
                        <strong><?= h($alumno['semestre']) ?></strong>
                    </article>

                    <article class="profile-card">
                        <span>Correo institucional</span>
                        <strong><?= h($alumno['correo_institucional']) ?></strong>
                    </article>

                    <article class="profile-card">
                        <span>Estado académico</span>
                        <strong><?= h($alumno['estado_academico']) ?></strong>
                    </article>

                </div>

            </section>

            <!-- RESUMEN DEL EXPEDIENTE -->

            <section class="section-block">

                <div class="section-heading">
                    <div>
                        <span class="eyebrow">RESUMEN</span>
                        <h2>Mi residencia profesional</h2>
                    </div>
                </div>

                <div class="summary-grid">

                    <article class="summary-card">
                        <div class="summary-icon">▤</div>
                        <div>
                            <span>Residencias registradas</span>
                            <strong><?= $totalResidencias ?></strong>
                        </div>
                    </article>

                    <article class="summary-card">
                        <div class="summary-icon">▧</div>
                        <div>
                            <span>Documentos entregados</span>
                            <strong><?= $totalDocumentos ?></strong>
                        </div>
                    </article>

                </div>

            </section>

            <!-- ACCESOS RÁPIDOS -->

            <section class="section-block">

                <div class="section-heading">
                    <div>
                        <span class="eyebrow">ACCESOS RÁPIDOS</span>
                        <h2>¿Qué deseas hacer?</h2>
                    </div>
                </div>

                <div class="actions-grid">

                    <article class="action-card">
                        <span class="action-icon">▤</span>
                        <h3>Mi expediente</h3>
                        <p>Consulta el estado de tu proceso de residencia.</p>
                        <span class="coming-soon">Próximamente</span>
                    </article>

                    <article class="action-card">
                        <span class="action-icon">▧</span>
                        <h3>Mis documentos</h3>
                        <p>Entrega y consulta los documentos solicitados.</p>
                        <span class="coming-soon">Próximamente</span>
                    </article>

                    <article class="action-card">
                        <span class="action-icon">◷</span>
                        <h3>Seguimiento</h3>
                        <p>Consulta los avances de tu residencia profesional.</p>
                        <span class="coming-soon">Próximamente</span>
                    </article>

                </div>

            </section>

        <?php endif; ?>

        <footer class="student-footer">
            SIGRP-ITTLA · Sistema de Gestión de Residencias Profesionales
        </footer>

    </main>

</div>

<script src="assets/alumno.js" defer></script>

</body>
</html>
