
<?php
session_start();

require_once __DIR__ . '/../../config/conexion.php';

/* =========================================
   SEGURIDAD Y PERMISOS
========================================= */

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../auth/login.php');
    exit;
}

$rolesPermitidos = ['administrador', 'coordinador'];

if (!in_array($_SESSION['rol'] ?? '', $rolesPermitidos, true)) {
    http_response_code(403);
    exit('No tienes permiso para acceder a este módulo.');
}

/* =========================================
   TOKEN DE SEGURIDAD
========================================= */

if (empty($_SESSION['csrf_documentos'])) {
    $_SESSION['csrf_documentos'] = bin2hex(random_bytes(32));
}

$error = '';

/* =========================================
   PROCESAR REVISIÓN
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_documentos'], $token)) {
        $error = 'La solicitud no es válida. Actualiza la página.';

    } else {

        $idDocumento = filter_input(
            INPUT_POST,
            'id_documento',
            FILTER_VALIDATE_INT
        );

        $nuevoEstado = $_POST['estado'] ?? '';
        $observaciones = trim($_POST['observaciones'] ?? '');

        $estadosPermitidos = [
            'en_revision',
            'aprobado',
            'rechazado'
        ];

        if (!$idDocumento || !in_array($nuevoEstado, $estadosPermitidos, true)) {
            $error = 'Los datos de revisión no son válidos.';

        } elseif ($nuevoEstado === 'rechazado' && $observaciones === '') {
            $error = 'Debes indicar el motivo del rechazo.';

        } else {

            try {
                $conexion->beginTransaction();

                $consulta = $conexion->prepare("
                    SELECT id_residencia, estado
                    FROM documentos
                    WHERE id_documento = :id
                    FOR UPDATE
                ");

                $consulta->execute(['id' => $idDocumento]);

                $documento = $consulta->fetch(PDO::FETCH_ASSOC);

                if (!$documento) {
                    throw new RuntimeException('El documento no existe.');
                }

                $actualizar = $conexion->prepare("
                    UPDATE documentos
                    SET estado = :estado,
                        observaciones = :observaciones
                    WHERE id_documento = :id
                ");

                $actualizar->execute([
                    'estado' => $nuevoEstado,
                    'observaciones' => $observaciones !== ''
                        ? $observaciones
                        : null,
                    'id' => $idDocumento
                ]);

                /* Registrar la decisión en el seguimiento */

                $descripcion = match ($nuevoEstado) {
                    'aprobado' => 'El coordinador aprobó el documento.',
                    'rechazado' => 'El coordinador rechazó el documento. Observaciones: ' . $observaciones,
                    default => 'El coordinador colocó el documento en revisión.'
                };

                $registro = $conexion->prepare("
                    INSERT INTO seguimiento
                        (id_residencia, id_usuario, tipo, descripcion)
                    VALUES
                        (:residencia, :usuario, :tipo, :descripcion)
                ");

                $registro->execute([
                    'residencia' => $documento['id_residencia'],
                    'usuario' => $_SESSION['id_usuario'],
                    'tipo' => 'revision_documental',
                    'descripcion' => $descripcion
                ]);

                $conexion->commit();

                header('Location: index.php?actualizado=1');
                exit;

            } catch (Throwable $e) {

                if ($conexion->inTransaction()) {
                    $conexion->rollBack();
                }

                $error = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'No fue posible actualizar el documento.';
            }
        }
    }
}

/* =========================================
   CONSULTAR DOCUMENTOS
========================================= */

$filtro = $_GET['estado'] ?? 'todos';

$estadosFiltro = [
    'todos',
    'pendiente',
    'en_revision',
    'aprobado',
    'rechazado'
];

if (!in_array($filtro, $estadosFiltro, true)) {
    $filtro = 'todos';
}

$sql = "
    SELECT
        d.id_documento,
        d.id_residencia,
        d.nombre_archivo,
        d.ruta_archivo,
        d.fecha_entrega,
        d.estado,
        d.observaciones,

        td.nombre AS tipo_documento,

        r.titulo_proyecto,

        a.numero_control,
        a.carrera,

        u.nombre_completo AS alumno,

        o.nombre AS organizacion

    FROM documentos d

    INNER JOIN tipos_documentos td
        ON d.id_tipo_documento = td.id_tipo_documento

    INNER JOIN residencias r
        ON d.id_residencia = r.id_residencia

    INNER JOIN alumnos a
        ON r.id_alumno = a.id_alumno

    INNER JOIN usuarios u
        ON a.id_usuario = u.id_usuario

    INNER JOIN oportunidades op
        ON r.id_oportunidad = op.id_oportunidad

    INNER JOIN organizaciones o
        ON op.id_organizacion = o.id_organizacion
";

if ($filtro !== 'todos') {
    $sql .= " WHERE d.estado = :estado";
}

$sql .= " ORDER BY
    CASE d.estado
        WHEN 'pendiente' THEN 1
        WHEN 'en_revision' THEN 2
        WHEN 'rechazado' THEN 3
        WHEN 'aprobado' THEN 4
    END,
    d.fecha_entrega DESC
";

$consulta = $conexion->prepare($sql);

if ($filtro !== 'todos') {
    $consulta->execute(['estado' => $filtro]);
} else {
    $consulta->execute();
}

$documentos = $consulta->fetchAll(PDO::FETCH_ASSOC);

/* =========================================
   CONTADORES
========================================= */

$contadores = [
    'pendiente' => 0,
    'en_revision' => 0,
    'aprobado' => 0,
    'rechazado' => 0
];

$consultaContadores = $conexion->query("
    SELECT estado, COUNT(*) AS total
    FROM documentos
    GROUP BY estado
");

foreach ($consultaContadores->fetchAll(PDO::FETCH_ASSOC) as $fila) {
    $contadores[$fila['estado']] = (int) $fila['total'];
}

function h($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function estadoTexto($estado) {
    return match ($estado) {
        'pendiente' => 'Pendiente',
        'en_revision' => 'En revisión',
        'aprobado' => 'Aprobado',
        'rechazado' => 'Rechazado',
        default => 'Desconocido'
    };
}
?>

<!DOCTYPE html>
<html lang="es" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#101713">

    <title>Revisión documental | SIGRP-ITTLA</title>

    <link rel="stylesheet" href="documentos.css">
</head>

<body>

<main class="documents-page">

    <header class="documents-header">

        <div>
            <span class="eyebrow">GESTIÓN ACADÉMICA</span>
            <h1>Revisión documental</h1>
            <p>Consulta y administra los documentos de las residencias profesionales.</p>
        </div>

        <a href="../../dashboard/administrativo/index.php" class="back-button">
            ← Volver al dashboard
        </a>

    </header>

    <?php if (isset($_GET['actualizado'])): ?>
        <div class="success-message">
            El estado del documento se actualizó correctamente.
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error-message">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <section class="document-stats">

        <article>
            <span>Pendientes</span>
            <strong><?= $contadores['pendiente'] ?></strong>
        </article>

        <article>
            <span>En revisión</span>
            <strong><?= $contadores['en_revision'] ?></strong>
        </article>

        <article>
            <span>Aprobados</span>
            <strong><?= $contadores['aprobado'] ?></strong>
        </article>

        <article>
            <span>Rechazados</span>
            <strong><?= $contadores['rechazado'] ?></strong>
        </article>

    </section>

    <section class="documents-panel">

        <div class="panel-heading">
            <div>
                <h2>Documentos recibidos</h2>
                <p>Revisa el estado de cada documento enviado.</p>
            </div>

            <form method="GET" class="filter-form">

                <select name="estado" onchange="this.form.submit()">

                    <option value="todos" <?= $filtro === 'todos' ? 'selected' : '' ?>>
                        Todos los estados
                    </option>

                    <option value="pendiente" <?= $filtro === 'pendiente' ? 'selected' : '' ?>>
                        Pendientes
                    </option>

                    <option value="en_revision" <?= $filtro === 'en_revision' ? 'selected' : '' ?>>
                        En revisión
                    </option>

                    <option value="aprobado" <?= $filtro === 'aprobado' ? 'selected' : '' ?>>
                        Aprobados
                    </option>

                    <option value="rechazado" <?= $filtro === 'rechazado' ? 'selected' : '' ?>>
                        Rechazados
                    </option>

                </select>

            </form>
        </div>

        <div class="table-wrapper">

            <table class="documents-table">

                <thead>
                    <tr>
                        <th>Alumno</th>
                        <th>Documento</th>
                        <th>Proyecto / Empresa</th>
                        <th>Entrega</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($documentos)): ?>

                    <tr>
                        <td colspan="6" class="empty-state">
                            No hay documentos para mostrar.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($documentos as $doc): ?>

                        <tr>

                            <td>
                                <strong><?= h($doc['alumno']) ?></strong>
                                <small><?= h($doc['numero_control']) ?></small>
                            </td>

                            <td>
                                <strong><?= h($doc['tipo_documento']) ?></strong>
                                <small><?= h($doc['nombre_archivo']) ?></small>
                            </td>

                            <td>
                                <strong><?= h($doc['titulo_proyecto']) ?></strong>
                                <small><?= h($doc['organizacion']) ?></small>
                            </td>

                            <td>
                                <?= h(date('d/m/Y', strtotime($doc['fecha_entrega']))) ?>
                            </td>

                            <td>
                                <span class="status-badge <?= h($doc['estado']) ?>">
                                    <?= h(estadoTexto($doc['estado'])) ?>
                                </span>
                            </td>

                            <td>
                                <button
                                    type="button"
                                    class="review-button"
                                    data-id="<?= (int) $doc['id_documento'] ?>"
                                    data-name="<?= h($doc['tipo_documento']) ?>"
                                    data-status="<?= h($doc['estado']) ?>"
                                    data-observations="<?= h($doc['observaciones']) ?>"
                                >
                                    Revisar
                                </button>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<!-- VENTANA DE REVISIÓN -->

<div class="modal" id="reviewModal">

    <div class="modal-content">

        <button type="button" class="modal-close" id="closeModal">
            ×
        </button>

        <span class="eyebrow">REVISIÓN DE DOCUMENTOS</span>

        <h2 id="modalTitle">Revisar documento</h2>

        <p>Selecciona el resultado de la revisión y agrega observaciones.</p>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                value="<?= h($_SESSION['csrf_documentos']) ?>">

            <input type="hidden" name="id_documento" id="modalDocumentId">

            <div class="form-group">

                <label for="estado">Resultado de revisión</label>

                <select name="estado" id="estado" required>
                    <option value="en_revision">Mantener en revisión</option>
                    <option value="aprobado">Aprobar documento</option>
                    <option value="rechazado">Rechazar documento</option>
                </select>

            </div>

            <div class="form-group">

                <label for="observaciones">Observaciones</label>

                <textarea
                    name="observaciones"
                    id="observaciones"
                    rows="4"
                    placeholder="Escribe observaciones o motivos del rechazo..."
                ></textarea>

            </div>

            <div class="modal-actions">

                <button type="button" class="cancel-button" id="cancelReview">
                    Cancelar
                </button>

                <button type="submit" class="save-button">
                    Guardar revisión
                </button>

            </div>

        </form>

    </div>

</div>

<script src="../../assets/js/documentos.js" defer></script>

</body>
</html>
