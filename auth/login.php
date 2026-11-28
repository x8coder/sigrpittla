
<?php
session_start();

require_once __DIR__ . '/../config/conexion.php';

$error = '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($correo) || empty($password)) {
        $error = 'Ingresa tu correo y contraseña.';
    } else {

        try {
            $sql = "SELECT
                        u.id_usuario,
                        u.id_rol,
                        u.nombre_completo,
                        u.correo,
                        u.password_hash,
                        u.estado,
                        r.nombre AS rol
                    FROM usuarios u
                    INNER JOIN roles r ON u.id_rol = r.id_rol
                    WHERE u.correo = :correo
                    LIMIT 1";

            $consulta = $conexion->prepare($sql);
            $consulta->execute(['correo' => $correo]);

            $usuario = $consulta->fetch(PDO::FETCH_ASSOC);

            if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
                $error = 'Correo o contraseña incorrectos.';

            } elseif ($usuario['estado'] !== 'activo') {
                $error = 'Tu cuenta no está activa.';

            } else {

                session_regenerate_id(true);

                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['id_rol'] = $usuario['id_rol'];
                $_SESSION['nombre'] = $usuario['nombre_completo'];
                $_SESSION['correo'] = $usuario['correo'];
                $_SESSION['rol'] = $usuario['rol'];

                $rutas = [
                    'administrador' => '../dashboard/administrativo/index.php',
                    'coordinador' => '../dashboard/coordinador/index.php',
                    'alumno' => '../dashboard/alumno/index.php',
                    'asesor_interno' => '../dashboard/docente/index.php'
                ];

                if (isset($rutas[$usuario['rol']])) {
                    header('Location: ' . $rutas[$usuario['rol']]);
                    exit;
                }

                session_unset();
                session_destroy();

                $error = 'El rol de tu cuenta no tiene un panel configurado.';
            }

        } catch (PDOException $e) {
            $error = 'Ocurrió un error al iniciar sesión. Intenta nuevamente.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#101713">

    <title>Iniciar sesión | SIGRP-ITTLA</title>

    <link rel="stylesheet" href="../assets/css/login.css">
</head>

<body>

<div class="page">

    <!-- ENCABEZADO -->
    <header class="navbar">

        <a href="../index.php" class="brand" aria-label="SIGRP-ITTLA">
            <img
                src="../assets/img/log2.png"
                alt="SIGRP-ITTLA"
                class="header-logo"
            >
        </a>

        <button
            type="button"
            class="theme-button"
            id="themeToggle"
            aria-label="Cambiar tema"
        >
            <span class="theme-icon">☀</span>
            <span class="theme-label">Modo claro</span>
        </button>

    </header>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="main">

        <!-- PRESENTACIÓN -->
        <section class="intro">

            <div class="eyebrow">
                Instituto Tecnológico de Tlalnepantla
            </div>

            <div class="intro-logo-container">
                <img
                    src="../assets/img/log1.png"
                    alt="Sistema de Gestión y Seguimiento de Residencias Profesionales"
                    class="main-logo"
                >
            </div>

            <p class="intro-description">
                Gestiona y da seguimiento a los procesos de
                residencias profesionales desde una sola plataforma.
            </p>

            <div class="intro-line"></div>

        </section>

        <!-- FORMULARIO -->
        <section class="login">

            <div class="login-heading">

                <span class="login-tag">ACCESO AL SISTEMA</span>

                <h1>Bienvenido de nuevo</h1>

                <p>
                    Ingresa tus credenciales para continuar.
                </p>

            </div>

            <?php if (!empty($error)): ?>
                <div class="login-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if (($_GET['registro'] ?? '') === 'exitoso'): ?>
    <div class="login-success" role="status">
        ¡Tu cuenta se creó correctamente! Ya puedes iniciar sesión.
    </div>
<?php endif; ?>

            <form method="POST" action="">

                <div class="form-group">

                    <label for="correo">
                        Correo institucional
                    </label>

                    <input
                        type="email"
                        id="correo"
                        name="correo"
                        placeholder="usuario@tlalnepantla.tecnm.mx"
                        value="<?= htmlspecialchars($correo, ENT_QUOTES, 'UTF-8') ?>"
                        autocomplete="username"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">
                        Contraseña
                    </label>

                    <div class="input-wrapper">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="password-input"
                            placeholder="Ingresa tu contraseña"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="show-password"
                            id="showPassword"
                        >
                            Mostrar
                        </button>

                    </div>

                </div>

                <button type="submit" class="submit-button">
                    <span>Iniciar sesión</span>
                    <span class="button-arrow">→</span>
                </button>
                <div class="register-link">
                <span>¿Eres alumno y aún no tienes una cuenta?</span>
                <a href="register.php">Crear cuenta nueva →</a>
                </div>

            </form>

            <div class="login-footer">
                <span class="footer-indicator"></span>
                Acceso exclusivo para usuarios autorizados.
            </div>

        </section>

    </main>

    <!-- PIE DE PAGINA -->
    <footer class="footer">

        <span>SIGRP-ITTLA © 2026</span>

        <center><span>FXHM & DFOA</span></center>

        <span>
            Sistema de Gestión de Residencias Profesionales
        </span>

    </footer>

</div>

<script src="../assets/js/login.js" defer></script>

</body>
</html>
