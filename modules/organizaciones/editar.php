
<?php

session_start();

require_once __DIR__ . '/../../config/conexion.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($valor) {
    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Obtener ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identificador de organización no válido.');
}

// Consultar organización
$stmt = $conexion->prepare(
    "SELECT * FROM organizaciones
     WHERE id_organizacion = :id"
);

$stmt->execute(['id' => $id]);

$organizacion = $stmt->fetch();

if (!$organizacion) {
    http_response_code(404);
    exit('La organización no existe.');
}

$errores = [];

$nombre = $organizacion['nombre'];
$giro = $organizacion['giro'];
$domicilio = $organizacion['domicilio'];
$tipo = $organizacion['tipo'];
$estado = $organizacion['estado'];
$observaciones = $organizacion['observaciones'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $errores[] = 'La solicitud no es válida. Recarga la página.';
    }

    $nombre = trim($_POST['nombre'] ?? '');
    $giro = trim($_POST['giro'] ?? '');
    $domicilio = trim($_POST['domicilio'] ?? '');
    $tipo = $_POST['tipo'] ?? '';
    $estado = $_POST['estado'] ?? '';
    $observaciones = trim($_POST['observaciones'] ?? '');

    $tiposPermitidos = [
        'empresa',
        'dependencia_gubernamental',
        'institucion_educativa',
        'asociacion',
        'otro'
    ];

    $estadosPermitidos = [
        'activa',
        'inactiva',
        'por_verificar'
    ];

    if ($nombre === '') {
        $errores[] = 'El nombre es obligatorio.';
    }

    if (strlen($nombre) > 220) {
        $errores[] = 'El nombre no puede superar los 220 caracteres.';
    }

    if (!in_array($tipo, $tiposPermitidos, true)) {
        $errores[] = 'Tipo de organización no válido.';
    }

    if (!in_array($estado, $estadosPermitidos, true)) {
        $errores[] = 'Estado no válido.';
    }

    if (empty($errores)) {

        // Verificar duplicados, excluyendo el registro actual
        $duplicado = $conexion->prepare(
            "SELECT id_organizacion
             FROM organizaciones
             WHERE nombre = :nombre
             AND id_organizacion != :id"
        );

        $duplicado->execute([
            'nombre' => $nombre,
            'id' => $id
        ]);

        if ($duplicado->fetch()) {

            $errores[] = 'Ya existe otra organización con ese nombre.';

        } else {

            try {

                $sql = "UPDATE organizaciones SET
                            nombre = :nombre,
                            giro = :giro,
                            domicilio = :domicilio,
                            tipo = :tipo,
                            estado = :estado,
                            observaciones = :observaciones
                        WHERE id_organizacion = :id";

                $actualizar = $conexion->prepare($sql);

                $actualizar->execute([
                    'nombre' => $nombre,
                    'giro' => $giro !== '' ? $giro : null,
                    'domicilio' => $domicilio !== '' ? $domicilio : null,
                    'tipo' => $tipo,
                    'estado' => $estado,
                    'observaciones' => $observaciones !== '' ? $observaciones : null,
                    'id' => $id
                ]);

                header('Location: index.php?mensaje=actualizada');
                exit;

            } catch (PDOException $e) {

                error_log($e->getMessage());
                $errores[] = 'No fue posible actualizar la organización.';
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar organización | SIGRP-ITTLA</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

<main class="admin-container">

    <header class="admin-header">

        <div>
            <span class="eyebrow">GESTIÓN INSTITUCIONAL</span>
            <h1>Editar organización</h1>
            <p>Actualiza la información del registro seleccionado.</p>
        </div>

        <a href="index.php" class="btn-secondary">
            Volver al listado
        </a>

    </header>

    <?php if (!empty($errores)): ?>

        <div class="form-errors">

            <?php foreach ($errores as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <section class="content-card">

        <form method="POST" class="organization-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <div class="form-group full-width">

                <label for="nombre">Nombre de la organización *</label>

                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    maxlength="220"
                    value="<?= e($nombre) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="tipo">Tipo de organización *</label>

                <select id="tipo" name="tipo" required>

                    <option value="empresa" <?= $tipo === 'empresa' ? 'selected' : '' ?>>
                        Empresa
                    </option>

                    <option value="dependencia_gubernamental" <?= $tipo === 'dependencia_gubernamental' ? 'selected' : '' ?>>
                        Dependencia gubernamental
                    </option>

                    <option value="institucion_educativa" <?= $tipo === 'institucion_educativa' ? 'selected' : '' ?>>
                        Institución educativa
                    </option>

                    <option value="asociacion" <?= $tipo === 'asociacion' ? 'selected' : '' ?>>
                        Asociación
                    </option>

                    <option value="otro" <?= $tipo === 'otro' ? 'selected' : '' ?>>
                        Otro
                    </option>

                </select>

            </div>

            <div class="form-group">

                <label for="estado">Estado del registro *</label>

                <select id="estado" name="estado" required>

                    <option value="por_verificar" <?= $estado === 'por_verificar' ? 'selected' : '' ?>>
                        Por verificar
                    </option>

                    <option value="activa" <?= $estado === 'activa' ? 'selected' : '' ?>>
                        Activa
                    </option>

                    <option value="inactiva" <?= $estado === 'inactiva' ? 'selected' : '' ?>>
                        Inactiva
                    </option>

                </select>

            </div>

            <div class="form-group full-width">

                <label for="giro">Giro de la organización</label>

                <textarea
                    id="giro"
                    name="giro"
                    rows="4"
                ><?= e($giro) ?></textarea>

            </div>

            <div class="form-group full-width">

                <label for="domicilio">Domicilio</label>

                <textarea
                    id="domicilio"
                    name="domicilio"
                    rows="3"
                ><?= e($domicilio) ?></textarea>

            </div>

            <div class="form-group full-width">

                <label for="observaciones">Observaciones</label>

                <textarea
                    id="observaciones"
                    name="observaciones"
                    rows="3"
                ><?= e($observaciones) ?></textarea>

            </div>

            <div class="form-actions full-width">

                <a href="index.php" class="btn-secondary">
                    Cancelar
                </a>

                <button type="submit" class="btn-primary">
                    Guardar cambios
                </button>

            </div>

        </form>

    </section>

</main>

</body>
</html>
