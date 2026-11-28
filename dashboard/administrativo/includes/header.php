
<header class="topbar">

    <div class="topbar-left">

        <button
            type="button"
            class="menu-toggle"
            id="menuToggle"
            aria-label="Abrir menú"
        >
            ☰
        </button>

        <div class="breadcrumb">
            <span>SIGRP-ITTLA</span>
            <span>/</span>
            <strong>Panel de control</strong>
        </div>

    </div>

    <div class="topbar-right">

        <button
            type="button"
            class="theme-button"
            id="themeToggle"
        >
            <span class="theme-icon">☀</span>
            <span class="theme-label">Modo claro</span>
        </button>

        <div class="user-profile">

            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['nombre'] ?? 'A', 0, 1)) ?>
            </div>

            <div class="user-info">
                <strong>
                    <?= htmlspecialchars($_SESSION['nombre'] ?? 'Usuario', ENT_QUOTES, 'UTF-8') ?>
                </strong>

                <span>
                    <?= htmlspecialchars(ucfirst($_SESSION['rol'] ?? 'Administrador'), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

        </div>

    </div>

</header>
