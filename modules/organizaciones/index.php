
<?php

require_once __DIR__ . '/../../config/conexion.php';

/* =========================================
   1. TOTAL DE ORGANIZACIONES REGISTRADAS
========================================= */

$totalStmt = $conexion->query(
    "SELECT COUNT(*) FROM organizaciones"
);

$totalOrganizaciones = (int) $totalStmt->fetchColumn();


/* =========================================
   2. BÚSQUEDA DE ORGANIZACIONES
========================================= */

$busqueda = trim($_GET['buscar'] ?? '');

$sql = "SELECT
            o.id_organizacion,
            o.nombre,
            o.giro,
            o.domicilio,
            o.tipo,
            o.estado,
            COUNT(DISTINCT c.id_convenio) AS total_convenios

        FROM organizaciones o

        LEFT JOIN convenios c
            ON o.id_organizacion = c.id_organizacion";


if ($busqueda !== '') {

    $sql .= " WHERE
                o.nombre LIKE :buscar
                OR o.giro LIKE :buscar
                OR o.domicilio LIKE :buscar";

}


$sql .= " GROUP BY
            o.id_organizacion,
            o.nombre,
            o.giro,
            o.domicilio,
            o.tipo,
            o.estado

          ORDER BY o.nombre ASC";


$stmt = $conexion->prepare($sql);


if ($busqueda !== '') {

    $stmt->bindValue(':buscar', "%{$busqueda}%");

}


$stmt->execute();

$organizaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================
   3. FUNCIÓN PARA PROTEGER LA SALIDA HTML
========================================= */

function e($valor) {

    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );

}


/* =========================================
   4. NOTIFICACIONES
========================================= */

$mensajes = [

    'creada' => 'Organización registrada correctamente.',

    'actualizada' => 'Organización actualizada correctamente.'

];

$mensaje = $mensajes[$_GET['mensaje'] ?? ''] ?? null;

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Organizaciones | SIGRP-ITTLA</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

<main class="admin-container">


    <!-- ENCABEZADO -->

    <header class="admin-header">

        <div>

            <span class="eyebrow">
                GESTIÓN INSTITUCIONAL
            </span>

            <h1>Organizaciones</h1>

            <p>
                Administración de empresas y dependencias
                con convenio.
            </p>

        </div>

        <a href="nuevo.php" class="btn-primary">
            + Nueva organización
        </a>

    </header>


    <!-- NOTIFICACIONES -->

    <?php if ($mensaje): ?>

        <div class="success-message">
            <?= e($mensaje) ?>
        </div>

    <?php endif; ?>


    <!-- TARJETAS DE ESTADÍSTICAS -->

    <section class="stats-card">

        <div>

            <span>Organizaciones registradas</span>

            <strong>
                <?= $totalOrganizaciones ?>
            </strong>

        </div>


        <div>

            <span>Resultados de búsqueda</span>

            <strong>
                <?= count($organizaciones) ?>
            </strong>

        </div>

    </section>


    <!-- CONTENIDO PRINCIPAL -->

    <section class="content-card">


        <!-- BUSCADOR -->

        <form method="GET" class="search-form">

            <input
                type="search"
                name="buscar"
                placeholder="Buscar por nombre, giro o domicilio..."
                value="<?= e($busqueda) ?>"
            >

            <button type="submit" class="btn-primary">
                Buscar
            </button>


            <?php if ($busqueda !== ''): ?>

                <a href="index.php" class="btn-secondary">
                    Limpiar
                </a>

            <?php endif; ?>

        </form>


        <!-- TABLA DE ORGANIZACIONES -->

        <div class="table-wrapper">

            <table class="organizations-table">

                <thead>

                    <tr>

                        <th>Organización</th>

                        <th>Tipo</th>

                        <th>Giro</th>

                        <th>Convenios</th>

                        <th>Estado</th>

                        <th>Acciones</th>

                    </tr>

                </thead>


                <tbody>


                <?php if (count($organizaciones) > 0): ?>


                    <?php foreach ($organizaciones as $org): ?>

                        <tr>


                            <!-- NOMBRE Y DOMICILIO -->

                            <td>

                                <strong>
                                    <?= e($org['nombre']) ?>
                                </strong>

                                <small>
                                    <?= e($org['domicilio']) ?>
                                </small>

                            </td>


                            <!-- TIPO -->

                            <td>
                                <?= e($org['tipo']) ?>
                            </td>


                            <!-- GIRO -->

                            <td>

                                <?= e(
                                    $org['giro'] ?: 'Pendiente de completar'
                                ) ?>

                            </td>


                            <!-- CONVENIOS -->

                            <td>
                                <?= (int)$org['total_convenios'] ?>
                            </td>


                            <!-- ESTADO -->

                            <td>

                                <span class="status-label">

                                    <?= e($org['estado']) ?>

                                </span>

                            </td>


                            <!-- ACCIONES -->

                            <td>

                                <a href="editar.php?id=<?= (int)$org['id_organizacion'] ?>">
                                    Editar
                                </a>

                            </td>


                        </tr>

                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td colspan="6">

                            No se encontraron organizaciones.

                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>

            </table>

        </div>

    </section>

</main>

</body>

</html>
