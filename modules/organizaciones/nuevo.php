
<?php

session_start();

require_once __DIR__ . '/../../config/conexion.php';

// Token de seguridad CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errores = [];

$nombre = '';
$giro = '';
$domicilio = '';
$tipo = 'empresa';
$estado = 'por_verificar';
$observaciones = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verificar token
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
        $errores[] = 'El nombre de la organización es obligatorio.';
    }

    if (strlen($nombre) > 220) {
        $errores[] = 'El nombre no puede superar los 220 caracteres.';
    }

    if (!in_array($tipo, $tiposPermitidos, true)) {
        $errores[] = 'Selecciona un tipo de organización válido.';
    }

    if (!in_array($estado, $estadosPermitidos, true)) {
        $errores[] = 'Selecciona un estado válido.';
    }

    if (empty($errores)) {

        // Evitar organizaciones duplicadas
        $consulta = $conexion->prepare(
            "SELECT id_organizacion
             FROM organizaciones
             WHERE nombre = :nombre"
        );

        $consulta->execute(['nombre' => $nombre]);

        if ($consulta->fetch()) {
            $errores[] = 'Ya existe una organización con ese nombre.';
        } else {

            try {

                $sql = "INSERT INTO organizaciones
                        (nombre, giro, domicilio, tipo, estado, observaciones)
                        VALUES
                        (:nombre, :giro, :domicilio, :tipo, :estado, :observaciones)";

                $stmt = $conexion->prepare($sql);

                $stmt->execute([
                    'nombre' => $nombre,
                    'giro' => $giro !== '' ? $giro : null,
                    'domicilio' => $domicilio !== '' ? $domicilio : null,
                    'tipo' => $tipo,
                    'estado' => $estado,
                    'observaciones' => $observaciones !== '' ? $observaciones : null
                ]);

                header('Location: index.php?mensaje=creada');
                exit;

            } catch (PDOException $e) {

                error_log($e->getMessage());
                $errores[] = 'No fue posible registrar la organización.';
            }
        }
    }
}

function e($valor) {
    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nueva organización | SIGRP-ITTLA</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<main class="admin-container">

    <header class="admin-header">

        <div>
            <span class="eyebrow">GESTIÓN INSTITUCIONAL</span>
            <h1>Nueva organización</h1>
            <p>Registra una empresa o dependencia en el catálogo institucional.</p>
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
                    placeholder="Nombre completo de la empresa o dependencia"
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
                    placeholder="Describe las actividades principales de la organización..."
                ><?= e($giro) ?></textarea>
            </div>

            <div class="form-group full-width">
                <label for="domicilio">Domicilio</label>

                <textarea
                    id="domicilio"
                    name="domicilio"
                    rows="3"
                    placeholder="Dirección completa de la organización..."
                ><?= e($domicilio) ?></textarea>
            </div>

            <div class="form-group full-width">
                <label for="observaciones">Observaciones</label>

                <textarea
                    id="observaciones"
                    name="observaciones"
                    rows="3"
                    placeholder="Información adicional..."
                ><?= e($observaciones) ?></textarea>
            </div>

            <div class="form-actions full-width">

                <a href="index.php" class="btn-secondary">
                    Cancelar
                </a>

                <button type="submit" class="btn-primary">
                    Guardar organización
                </button>

            </div>

        </form>

    </section>

</main>

</body>
</html>
