
<?php
session_start();

require_once __DIR__ . '/../../config/conexion.php';

// SEGURIDAD
if (
    !isset($_SESSION['id_usuario']) ||
    ($_SESSION['rol'] ?? '') !== 'alumno'
) {
    header('Location: ../../auth/login.php');
    exit;
}

$idUsuario = (int) $_SESSION['id_usuario'];

$alumno = null;
$residencia = null;
$documentos = [];
$error = '';

try {

    // 1. Obtener información del alumno
    $sql = "SELECT
                a.id_alumno,
                a.numero_control,
                a.carrera,
                a.semestre,
                u.nombre_completo
            FROM alumnos a
            INNER JOIN usuarios u
                ON a.id_usuario = u.id_usuario
            WHERE a.id_usuario = :id_usuario
            LIMIT 1";

    $consulta = $conexion->prepare($sql);
    $consulta->execute(['id_usuario' => $idUsuario]);

    $alumno = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$alumno) {
        throw new RuntimeException(
            'No se encontró la información del alumno.'
        );
    }

    // 2. Buscar residencia del alumno
    $sql = "SELECT
                id_residencia,
                titulo_proyecto,
                fecha_inicio,
                fecha_fin,
                estado
            FROM residencias
            WHERE id_alumno = :id_alumno
            ORDER BY id_residencia DESC
            LIMIT 1";

    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        'id_alumno' => $alumno['id_alumno']
    ]);

    $residencia = $consulta->fetch(PDO::FETCH_ASSOC);

    // 3. Consultar catálogo y último documento entregado
    if ($residencia) {

        $sql = "SELECT
                    td.id_tipo_documento,
                    td.nombre,
                    td.descripcion,
                    td.obligatorio,
                    td.etapa,

                    d.id_documento,
                    d.nombre_archivo,
                    d.ruta_archivo,
                    d.fecha_entrega,
                    d.estado,
                    d.observaciones

                FROM tipos_documentos td

                LEFT JOIN documentos d
                    ON d.id_documento = (
                        SELECT MAX(d2.id_documento)
                        FROM documentos d2
                        WHERE d2.id_residencia = :id_residencia
                        AND d2.id_tipo_documento = td.id_tipo_documento
                    )

                WHERE td.activo = 1

                ORDER BY
                    CASE td.etapa
                        WHEN 'inicio' THEN 1
                        WHEN 'seguimiento' THEN 2
                        WHEN 'cierre' THEN 3
                        ELSE 4
                    END,
                    td.id_tipo_documento";

        $consulta = $conexion->prepare($sql);

        $consulta->execute([
            'id_residencia' => $residencia['id_residencia']
        ]);

        $documentos = $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Throwable $e) {
    $error = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Ocurrió un error al consultar el expediente.';
}

// 4. Calcular estadísticas
$total = count($documentos);
$entregados = 0;
$aprobados = 0;
$pendientes = 0;

foreach ($documentos as $doc) {

    if (!empty($doc['id_documento'])) {
        $entregados++;
    }

    if (($doc['estado'] ?? '') === 'aprobado') {
        $aprobados++;
    }

    if (
        empty($doc['id_documento']) ||
        ($doc['estado'] ?? '') === 'rechazado'
    ) {
        $pendientes++;
    }
}

$progreso = $total > 0
    ? round(($aprobados / $total) * 100)
    : 0;

function h($valor) {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
}

function nombreEtapa($etapa) {
    return match ($etapa) {
        'inicio' => 'Inicio',
        'seguimiento' => 'Seguimiento',
        'cierre' => 'Cierre',
        default => 'General'
    };
}

function nombreEstado($estado) {
    return match ($estado) {
        'pendiente' => 'Pendiente',
        'en_revision' => 'En revisión',
        'aprobado' => 'Aprobado',
        'rechazado' => 'Rechazado',
        default => 'Sin entregar'
    };
}
?>

<!DOCTYPE html>
<html lang="es" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#101713">

    <title>Mi expediente | SIGRP-ITTLA</title>

    <link rel="stylesheet" href="expediente.css">
</head>

<body>

<main class="expediente-container">

    <!-- ENCABEZADO -->

    <header class="expediente-header">

        <div class="header-content">

            <a href="../../dashboard/alumno/index.php"
               class="back-link">
                ← Volver al panel
            </a>

            <span class="eyebrow">
                GESTIÓN ACADÉMICA
            </span>

            <h1>Mi expediente</h1>

            <p>
                Consulta los documentos requeridos y
                da seguimiento a tu residencia profesional.
            </p>

        </div>

        <div class="student-card">

            <span>ALUMNO</span>

            <strong>
                <?= h($alumno['nombre_completo'] ?? '') ?>
            </strong>

            <small>
                Matrícula:
                <?= h($alumno['numero_control'] ?? '') ?>
            </small>

        </div>

    </header>

    <?php if ($error !== ''): ?>

        <div class="message error">
            <?= h($error) ?>
        </div>

    <?php elseif (!$residencia): ?>

        <!-- SIN RESIDENCIA -->

        <section class="empty-state">

            <div class="empty-icon">
                <span>▤</span>
            </div>

            <span class="eyebrow">
                EXPEDIENTE DIGITAL
            </span>

            <h2>Aún no tienes una residencia asignada</h2>

            <p>
                Cuando la coordinación asigne tu residencia
                profesional, aquí podrás consultar los
                documentos que necesitas entregar y
                revisar el estado de cada uno.
            </p>

            <a href="../../dashboard/alumno/index.php"
               class="primary-button">
                Regresar a mi panel
            </a>

        </section>

    <?php else: ?>

        <!-- INFORMACIÓN DE RESIDENCIA -->

        <section class="residence-card">

            <div class="residence-info">

                <span class="section-label">
                    RESIDENCIA PROFESIONAL
                </span>

                <h2>
                    <?= h($residencia['titulo_proyecto']) ?>
                </h2>

                <p>
                    Estado:
                    <strong>
                        <?= h(ucfirst(
                            str_replace('_', ' ', $residencia['estado'])
                        )) ?>
                    </strong>
                </p>

            </div>

            <div class="progress-area">

                <div class="progress-heading">
                    <span>Progreso del expediente</span>
                    <strong><?= $progreso ?>%</strong>
                </div>

                <div class="progress-track">
                    <div class="progress-fill"
                         style="width: <?= $progreso ?>%">
                    </div>
                </div>

                <small>
                    <?= $aprobados ?> de <?= $total ?>
                    documentos aprobados
                </small>

            </div>

        </section>

        <!-- ESTADÍSTICAS -->

        <section class="statistics">

            <article class="stat-card">
                <span>Requeridos</span>
                <strong><?= $total ?></strong>
            </article>

            <article class="stat-card">
                <span>Entregados</span>
                <strong><?= $entregados ?></strong>
            </article>

            <article class="stat-card">
                <span>Aprobados</span>
                <strong><?= $aprobados ?></strong>
            </article>

            <article class="stat-card">
                <span>Por atender</span>
                <strong><?= $pendientes ?></strong>
            </article>

        </section>

        <!-- LISTADO DE DOCUMENTOS -->

        <section class="documents-section">

            <div class="section-heading">

                <div>
                    <span class="eyebrow">
                        DOCUMENTACIÓN
                    </span>

                    <h2>Documentos requeridos</h2>
                </div>

                <span class="document-counter">
                    <?= $total ?> documentos
                </span>

            </div>

            <?php if (empty($documentos)): ?>

                <div class="message">
                    No hay documentos activos en el catálogo.
                </div>

            <?php else: ?>

                <div class="document-list">

                    <?php
                    $etapaActual = '';

                    foreach ($documentos as $doc):
                    ?>

                        <?php if ($etapaActual !== $doc['etapa']): ?>

                            <?php $etapaActual = $doc['etapa']; ?>

                            <div class="stage-heading">
                                <?= h(nombreEtapa($etapaActual)) ?>
                            </div>

                        <?php endif; ?>

                        <?php
                        $estado = $doc['estado'] ?? 'sin_entregar';

                        if (empty($doc['id_documento'])) {
                            $estado = 'sin_entregar';
                        }
                        ?>

                        <article class="document-card">

                            <div class="document-icon">
                                <span>PDF</span>
                            </div>

                            <div class="document-information">

                                <div class="document-title">

                                    <h3>
                                        <?= h($doc['nombre']) ?>
                                    </h3>

                                    <?php if ($doc['obligatorio']): ?>
                                        <span class="required-tag">
                                            Obligatorio
                                        </span>
                                    <?php else: ?>
                                        <span class="optional-tag">
                                            Opcional
                                        </span>
                                    <?php endif; ?>

                                </div>

                                <p>
                                    <?= h($doc['descripcion']) ?>
                                </p>

                                <?php if (!empty($doc['nombre_archivo'])): ?>

                                    <small class="file-name">
                                        Archivo:
                                        <?= h($doc['nombre_archivo']) ?>
                                    </small>

                                <?php endif; ?>

                                <?php if (!empty($doc['observaciones'])): ?>

                                    <div class="observations">
                                        <strong>Observaciones:</strong>
                                        <?= h($doc['observaciones']) ?>
                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="document-actions">

                                <span class="status <?= h($estado) ?>">
                                    <?= h(nombreEstado($estado)) ?>
                                </span>

                                <?php if (!empty($doc['fecha_entrega'])): ?>

                                    <small>
                                        Entregado:
                                        <?= h(date(
                                            'd/m/Y',
                                            strtotime($doc['fecha_entrega'])
                                        )) ?>
                                    </small>

                                <?php endif; ?>

                                <?php if ($estado === 'sin_entregar' ||
                                          $estado === 'rechazado'): ?>

                                    <button type="button"
                                            class="upload-button"
                                            disabled>
                                        Carga próximamente
                                    </button>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

    <footer class="expediente-footer">
        SIGRP-ITTLA © 2026
        <span>Sistema de Gestión de Residencias Profesionales</span>
    </footer>

</main>

</body>
</html>
