
<?php

require_once __DIR__ . '/../../config/conexion.php';

/* =========================================
   1. ESTADÍSTICAS GENERALES
========================================= */

// Total de organizaciones
$totalOrganizaciones = (int) $conexion->query(
    "SELECT COUNT(*) FROM organizaciones"
)->fetchColumn();

// Total de convenios documentados
$totalConvenios = (int) $conexion->query(
    "SELECT COUNT(*) FROM convenios"
)->fetchColumn();

// Organizaciones sin convenio documentado
$totalSinConvenio = (int) $conexion->query(
    "SELECT COUNT(*)
     FROM organizaciones o
     LEFT JOIN convenios c
        ON o.id_organizacion = c.id_organizacion
     WHERE c.id_convenio IS NULL"
)->fetchColumn();


/* =========================================
   2. FILTROS DE BÚSQUEDA
========================================= */

$busqueda = trim($_GET['buscar'] ?? '');
$filtroEstado = $_GET['estado'] ?? 'todos';

$estadosPermitidos = [
    'todos',
    'vigente',
    'vencido',
    'en_renovacion',
    'suspendido',
    'por_verificar',
    'sin_registro'
];

if (!in_array($filtroEstado, $estadosPermitidos, true)) {
    $filtroEstado = 'todos';
}


/* =========================================
   3. CONSULTA DE ORGANIZACIONES Y CONVENIOS
========================================= */

$sql = "SELECT
            o.id_organizacion,
            o.nombre,
            o.tipo,

            c.id_convenio,
            c.numero_convenio,
            c.fecha_inicio,
            c.fecha_fin,
            c.estado AS estado_convenio,

            CASE
                WHEN c.id_convenio IS NULL
                    THEN 'sin_registro'

                WHEN c.estado = 'vigente'
                     AND c.fecha_fin IS NOT NULL
                     AND c.fecha_fin < CURDATE()
                    THEN 'vencido'

                ELSE c.estado
            END AS estado_calculado,

            EXISTS (
                SELECT 1
                FROM catalogo_organizaciones co
                WHERE co.id_organizacion = o.id_organizacion
            ) AS pertenece_catalogo

        FROM organizaciones o

        LEFT JOIN convenios c
            ON o.id_organizacion = c.id_organizacion

        WHERE 1 = 1";


$parametros = [];

// Buscar organización o número de convenio
if ($busqueda !== '') {

    $sql .= " AND (
                o.nombre LIKE :buscar_nombre
                OR c.numero_convenio LIKE :buscar_numero
              )";

    $parametros['buscar_nombre'] = "%{$busqueda}%";
    $parametros['buscar_numero'] = "%{$busqueda}%";
}


// Filtrar por estado
if ($filtroEstado === 'sin_registro') {

    $sql .= " AND c.id_convenio IS NULL";

} elseif ($filtroEstado === 'vencido') {

    $sql .= " AND (
                c.estado = 'vencido'
                OR (
                    c.estado = 'vigente'
                    AND c.fecha_fin IS NOT NULL
                    AND c.fecha_fin < CURDATE()
                )
              )";

} elseif ($filtroEstado !== 'todos') {

    $sql .= " AND c.estado = :estado";

    $parametros['estado'] = $filtroEstado;

}


$sql .= " ORDER BY
            o.nombre ASC,
            c.fecha_inicio DESC,
            c.id_convenio DESC";


$stmt = $conexion->prepare($sql);
$stmt->execute($parametros);

$registros = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================
   4. FUNCIONES AUXILIARES
========================================= */

function e($valor) {

    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );

}


function fecha($valor) {

    if (!$valor) {
        return 'No registrada';
    }

    return date('d/m/Y', strtotime($valor));

}


function estadoTexto($estado) {

    $estados = [
        'vigente' => 'Vigente',
        'vencido' => 'Vencido',
        'en_renovacion' => 'En renovación',
        'suspendido' => 'Suspendido',
        'por_verificar' => 'Por verificar',
        'sin_registro' => 'Sin documento'
    ];

    return $estados[$estado] ?? 'Sin clasificar';

}


?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Convenios | SIGRP-ITTLA</title>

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

            <h1>Convenios</h1>

            <p>
                Administración y seguimiento de convenios
                con empresas y dependencias.
            </p>

        </div>

        <a href="nuevo.php" class="btn-primary">
            + Registrar convenio
        </a>

    </header>


    <!-- ESTADÍSTICAS -->

    <section class="stats-card">

        <div>

            <span>Organizaciones registradas</span>

            <strong>
                <?= $totalOrganizaciones ?>
            </strong>

        </div>


        <div>

            <span>Convenios documentados</span>

            <strong>
                <?= $totalConvenios ?>
            </strong>

        </div>


        <div>

            <span>Sin convenio documentado</span>

            <strong>
                <?= $totalSinConvenio ?>
            </strong>

        </div>

    </section>


    <!-- CONTENIDO -->

    <section class="content-card">


        <!-- BUSCADOR Y FILTROS -->

        <form method="GET" class="search-form">

            <input
                type="search"
                name="buscar"
                placeholder="Buscar organización o número de convenio..."
                value="<?= e($busqueda) ?>"
            >


            <select name="estado">

                <option value="todos"
                    <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>
                    Todos los estados
                </option>

                <option value="vigente"
                    <?= $filtroEstado === 'vigente' ? 'selected' : '' ?>>
                    Vigentes
                </option>

                <option value="vencido"
                    <?= $filtroEstado === 'vencido' ? 'selected' : '' ?>>
                    Vencidos
                </option>

                <option value="en_renovacion"
                    <?= $filtroEstado === 'en_renovacion' ? 'selected' : '' ?>>
                    En renovación
                </option>

                <option value="suspendido"
                    <?= $filtroEstado === 'suspendido' ? 'selected' : '' ?>>
                    Suspendidos
                </option>

                <option value="por_verificar"
                    <?= $filtroEstado === 'por_verificar' ? 'selected' : '' ?>>
                    Por verificar
                </option>

                <option value="sin_registro"
                    <?= $filtroEstado === 'sin_registro' ? 'selected' : '' ?>>
                    Sin documento
                </option>

            </select>


            <button type="submit" class="btn-primary">
                Buscar
            </button>


            <?php if ($busqueda !== '' || $filtroEstado !== 'todos'): ?>

                <a href="index.php" class="btn-secondary">
                    Limpiar
                </a>

            <?php endif; ?>

        </form>


        <!-- TABLA -->

        <div class="table-wrapper">

            <table class="organizations-table">

                <thead>

                    <tr>

                        <th>Organización</th>

                        <th>Origen</th>

                        <th>No. de convenio</th>

                        <th>Fecha de inicio</th>

                        <th>Fecha de vencimiento</th>

                        <th>Estado</th>

                        <th>Acciones</th>

                    </tr>

                </thead>


                <tbody>


                <?php if (count($registros) > 0): ?>


                    <?php foreach ($registros as $registro): ?>

                        <?php
                            $estado = $registro['estado_calculado'];

                            $clases = [
                                'vigente' => 'vigente',
                                'vencido' => 'vencido',
                                'en_renovacion' => 'renovacion',
                                'suspendido' => 'suspendido',
                                'por_verificar' => 'verificar',
                                'sin_registro' => 'sin-registro'
                            ];

                            $clase = $clases[$estado] ?? 'verificar';
                        ?>


                        <tr>


                            <!-- ORGANIZACIÓN -->

                            <td>

                                <strong>
                                    <?= e($registro['nombre']) ?>
                                </strong>

                                <small>
                                    <?= e($registro['tipo']) ?>
                                </small>

                            </td>


                            <!-- ORIGEN -->

                            <td>

                                <?php if ($registro['pertenece_catalogo']): ?>

                                    <span class="origin-label">
                                        Catálogo ITTLA
                                    </span>

                                <?php else: ?>

                                    <span class="origin-label extra">
                                        Registro adicional
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- NÚMERO -->

                            <td>

                                <?= $registro['numero_convenio']
                                    ? e($registro['numero_convenio'])
                                    : '—' ?>

                            </td>


                            <!-- INICIO -->

                            <td>
                                <?= fecha($registro['fecha_inicio']) ?>
                            </td>


                            <!-- VENCIMIENTO -->

                            <td>
                                <?= fecha($registro['fecha_fin']) ?>
                            </td>


                            <!-- ESTADO -->

                            <td>

                                <span class="agreement-status <?= e($clase) ?>">

                                    <?= e(estadoTexto($estado)) ?>

                                </span>

                            </td>


                            <!-- ACCIONES -->

                            <td>

                                <?php if ($registro['id_convenio']): ?>

                                    <a href="detalle.php?id=<?= (int)$registro['id_convenio'] ?>">
                                        Ver detalle
                                    </a>

                                <?php else: ?>

                                    <a href="nuevo.php?id_organizacion=<?= (int)$registro['id_organizacion'] ?>">
                                        Registrar
                                    </a>

                                <?php endif; ?>

                            </td>


                        </tr>

                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td colspan="7">
                            No se encontraron registros.
                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>

            </table>

        </div>


        <!-- TOTAL DE RESULTADOS -->

        <p class="results-info">

            Mostrando <?= count($registros) ?> resultados.

        </p>

    </section>

</main>

</body>

</html>
