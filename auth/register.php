
<?php
session_start();

require_once __DIR__ . '/../config/conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre = trim($_POST['nombre'] ?? '');
    $numeroControl = trim($_POST['numero_control'] ?? '');
    $correo = strtolower(trim($_POST['correo'] ?? ''));
    $carrera = trim($_POST['carrera'] ?? '');
    $semestre = filter_input(INPUT_POST, 'semestre', FILTER_VALIDATE_INT);
    $password = $_POST['password'] ?? '';
    $confirmarPassword = $_POST['confirmar_password'] ?? '';

    // Validaciones básicas
    if (
        $nombre === '' ||
        $numeroControl === '' ||
        $correo === '' ||
        $carrera === '' ||
        !$semestre ||
        $password === ''
    ) {
        $error = 'Completa todos los campos.';

    } elseif (!preg_match('/^[0-9]+$/', $numeroControl)) {
        $error = 'El número de control solamente debe contener números.';

    } elseif (
        !preg_match(
            '/^l([0-9]+)@tlalnepantla\.tecnm\.mx$/',
            $correo,
            $coincidencia
        ) ||
        $coincidencia[1] !== $numeroControl
    ) {
        $error = 'El correo institucional no coincide con tu número de control.';

    } elseif ($semestre < 1 || $semestre > 12) {
        $error = 'Selecciona un semestre válido.';

    } elseif (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';

    } elseif ($password !== $confirmarPassword) {
        $error = 'Las contraseñas no coinciden.';

    } else {

        try {

            // Comprobar si ya existe el correo o matrícula
            $consulta = $conexion->prepare("
                SELECT
                    (SELECT COUNT(*)
                     FROM usuarios
                     WHERE correo = :correo) AS correo_existe,

                    (SELECT COUNT(*)
                     FROM alumnos
                     WHERE numero_control = :matricula
                        OR correo_institucional = :correo_alumno
                    ) AS alumno_existe
            ");

            $consulta->execute([
                'correo' => $correo,
                'matricula' => $numeroControl,
                'correo_alumno' => $correo
            ]);

            $existencia = $consulta->fetch(PDO::FETCH_ASSOC);

            if (
                $existencia['correo_existe'] > 0 ||
                $existencia['alumno_existe'] > 0
            ) {
                $error = 'Ya existe una cuenta registrada con ese correo o número de control.';

            } else {

                $conexion->beginTransaction();

                // Obtener el rol de alumno
                $consultaRol = $conexion->prepare("
                    SELECT id_rol
                    FROM roles
                    WHERE id_rol = 3
                      AND nombre = 'alumno'
                    LIMIT 1
                ");

                $consultaRol->execute();

                $rol = $consultaRol->fetchColumn();

                if (!$rol) {
                    throw new RuntimeException(
                        'No se encontró el rol de alumno en la base de datos.'
                    );
                }

                // Crear usuario
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $insertarUsuario = $conexion->prepare("
                    INSERT INTO usuarios (
                        id_rol,
                        nombre_completo,
                        correo,
                        password_hash,
                        estado
                    ) VALUES (
                        :rol,
                        :nombre,
                        :correo,
                        :password,
                        'activo'
                    )
                ");

                $insertarUsuario->execute([
                    'rol' => $rol,
                    'nombre' => $nombre,
                    'correo' => $correo,
                    'password' => $passwordHash
                ]);

                $idUsuario = $conexion->lastInsertId();

                // Crear perfil académico
                $insertarAlumno = $conexion->prepare("
                    INSERT INTO alumnos (
                        id_usuario,
                        numero_control,
                        carrera,
                        semestre,
                        correo_institucional
                    ) VALUES (
                        :usuario,
                        :matricula,
                        :carrera,
                        :semestre,
                        :correo
                    )
                ");

                $insertarAlumno->execute([
                    'usuario' => $idUsuario,
                    'matricula' => $numeroControl,
                    'carrera' => $carrera,
                    'semestre' => $semestre,
                    'correo' => $correo
                ]);

                $conexion->commit();

                header('Location: login.php?registro=exitoso');
                exit;
            }

        } catch (Throwable $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'No fue posible completar el registro. Verifica tus datos e inténtalo nuevamente.';
        }
    }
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

    <title>Crear cuenta | SIGRP-ITTLA</title>

    <link rel="stylesheet" href="../assets/css/register.css">
</head>

<body>

<main class="register-container">

    <section class="register-card">

        <a href="login.php" class="back-link">
            ← Volver al inicio de sesión
        </a>

        <div class="register-brand">
            <img src="../assets/img/log2.png" alt="SIGRP-ITTLA">
            <div>
                <strong>SIGRP</strong>
                <span>ITTLA</span>
            </div>
        </div>

        <div class="register-heading">
            <span class="eyebrow">PORTAL ESTUDIANTIL</span>
            <h1>Crear una cuenta</h1>
            <p>Regístrate para gestionar tu residencia profesional.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error-message">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="registerForm">

            <div class="form-group">
                <label for="nombre">Nombre completo</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    placeholder="Escribe tu nombre completo"
                    value="<?= h($_POST['nombre'] ?? '') ?>"
                    maxlength="150"
                    required
                >
            </div>

            <div class="form-row">

                <div class="form-group">
                    <label for="numero_control">Número de control</label>
                    <input
                        type="text"
                        id="numero_control"
                        name="numero_control"
                        placeholder="202312345"
                        value="<?= h($_POST['numero_control'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="semestre">Semestre</label>
                    <select id="semestre" name="semestre" required>
                        <option value="">Seleccionar</option>

                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option
                                value="<?= $i ?>"
                                <?= (($_POST['semestre'] ?? '') == $i) ? 'selected' : '' ?>
                            >
                                <?= $i ?>°
                            </option>
                        <?php endfor; ?>

                    </select>
                </div>

            </div>

            <div class="form-group">
                <label for="correo">Correo institucional</label>
                <input
                    type="email"
                    id="correo"
                    name="correo"
                    placeholder="L202312345@tlalnepantla.tecnm.mx"
                    value="<?= h($_POST['correo'] ?? '') ?>"
                    maxlength="150"
                    required
                >
                <small>Debe coincidir con tu número de control.</small>
            </div>

            <div class="form-group">
                <label for="carrera">Carrera</label>
                <input
                    type="text"
                    id="carrera"
                    name="carrera"
                    placeholder="Nombre de tu carrera"
                    value="<?= h($_POST['carrera'] ?? '') ?>"
                    required
                >
            </div>

            <div class="form-row">

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Mínimo 8 caracteres"
                        minlength="8"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="confirmar_password">Confirmar contraseña</label>
                    <input
                        type="password"
                        id="confirmar_password"
                        name="confirmar_password"
                        placeholder="Repite tu contraseña"
                        minlength="8"
                        required
                    >
                </div>

            </div>

            <button type="submit" class="register-button">
                Crear cuenta
            </button>

        </form>

        <p class="login-link">
            ¿Ya tienes una cuenta?
            <a href="login.php">Inicia sesión</a>
        </p>

        <footer>
            SIGRP-ITTLA · Sistema de Gestión de Residencias Profesionales
        </footer>

    </section>

</main>

<script src="../assets/js/register.js" defer></script>

</body>
</html>
