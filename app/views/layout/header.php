<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cortex-CCTI2025</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/app.css?v=20260922-4">

    <script>
        window.csrfToken = '<?php echo CSRFHelper::generateToken(); ?>';
    </script>
</head>
<?php
$currentRoute = $_GET['url'] ?? '';
$rolesUsuario = $_SESSION['usuario_roles'] ?? [];
$rutasSeleccionEvento = ['usuario/seleccionarEvento', 'usuario/seleccionarEventoPanel', 'usuario/login', 'usuario/logout', 'usuario/registrar', 'usuario/perfil'];
$rolesInternosEvento = ['Administrador', 'Coordinador', 'Coordinador de Area', 'Revisor de Pagos', 'Revisor de Extensos'];
if (isset($_SESSION['usuario_id']) && array_intersect($rolesUsuario, $rolesInternosEvento) && empty($_SESSION['evento_panel_id']) && !in_array($currentRoute, $rutasSeleccionEvento, true)) {
    redirect('usuario/seleccionarEvento');
}
$isAdminProfile = $currentRoute === 'usuario/perfil' && in_array('Administrador', $rolesUsuario, true);
$isAdminModule = str_starts_with($currentRoute, 'administrador/') || $isAdminProfile;
$isRoleModule = isset($_SESSION['usuario_id']) && !in_array('Administrador', $rolesUsuario, true);

$roleLabel = 'Mi participación';
if (in_array('Coordinador de Area', $rolesUsuario, true)) $roleLabel = 'Coordinación de área';
elseif (in_array('Coordinador', $rolesUsuario, true)) $roleLabel = 'Coordinación general';
elseif (in_array('Revisor de Extensos', $rolesUsuario, true)) $roleLabel = 'Revisión de extensos';
elseif (in_array('Revisor de Pagos', $rolesUsuario, true)) $roleLabel = 'Revisión de pagos';
elseif (in_array('Autor', $rolesUsuario, true)) $roleLabel = 'Autoría';
elseif (in_array('Asistente con Cartel', $rolesUsuario, true)) $roleLabel = 'Presentación de cartel';
elseif (in_array('Asistente', $rolesUsuario, true)) $roleLabel = 'Asistencia';

$roleNavItems = [];
$agregarEnlaceRol = static function (string $label, string $icon, string $route, array $routesActivas = []) use (&$roleNavItems, $currentRoute): void {
    $activo = in_array($currentRoute, $routesActivas ?: [$route], true)
        || array_filter($routesActivas, static fn($ruta) => $ruta !== '' && str_starts_with($currentRoute, $ruta));
    $roleNavItems[] = ['label' => $label, 'icon' => $icon, 'route' => $route, 'active' => (bool)$activo];
};
if ($isRoleModule) {
    $agregarEnlaceRol('Inicio', 'bi-house-door', '', ['']);
    if (!in_array('Coordinador de Area', $rolesUsuario, true)) {
        $agregarEnlaceRol('Mi perfil', 'bi-person', 'usuario/perfil');
    }
    if (in_array('Autor', $rolesUsuario, true) || in_array('Asistente con Cartel', $rolesUsuario, true)) {
        $agregarEnlaceRol('Mis resúmenes', 'bi-file-earmark-text', 'resumen/misResumenes', ['resumen/misResumenes', 'resumen/crear', 'resumen/vistaReenviar']);
    }
    if (in_array('Autor', $rolesUsuario, true)) {
        $agregarEnlaceRol('Mis artículos', 'bi-journal-text', 'resumen/misExtensos', ['resumen/misExtensos', 'extenso/enviar', 'extenso/reenviar', 'extenso/subirFinal']);
    }
    if (in_array('Autor', $rolesUsuario, true) || in_array('Asistente', $rolesUsuario, true) || in_array('Asistente con Cartel', $rolesUsuario, true)) {
        $agregarEnlaceRol('Mis pagos', 'bi-credit-card', 'pago');
    }
    if (in_array('Coordinador', $rolesUsuario, true)) {
        $agregarEnlaceRol('Resúmenes por asignar', 'bi-clipboard-check', 'coordinador/dashboard', ['coordinador/dashboard', 'coordinador/validar']);
        $agregarEnlaceRol('Revisión de pagos', 'bi-cash-coin', 'revisorPagos/dashboard');
    }
    if (in_array('Coordinador de Area', $rolesUsuario, true)) {
        $agregarEnlaceRol('Mi área', 'bi-grid-1x2', 'revisor/dashboard', ['revisor/dashboard', 'revisor/evaluar']);
        $agregarEnlaceRol('Artículos extensos', 'bi-journal-check', 'revisor/gestionExtensos');
        $agregarEnlaceRol('Versiones finales', 'bi-file-earmark-check', 'revisor/extensosFinales');
        $agregarEnlaceRol('Revisores', 'bi-people', 'revisor/gestionRevisores');
        $agregarEnlaceRol('Seguimiento', 'bi-activity', 'revisor/supervisionEvaluaciones');
    }
    if (in_array('Revisor de Extensos', $rolesUsuario, true)) {
        $agregarEnlaceRol('Mis evaluaciones', 'bi-clipboard2-check', 'revisorExtensos/dashboard', ['revisorExtensos/dashboard', 'revisorExtensos/evaluar', 'revisorExtensos/firmar', 'revisorExtensos/completarPerfil']);
    }
    if (in_array('Revisor de Pagos', $rolesUsuario, true)) {
        $agregarEnlaceRol('Revisar pagos', 'bi-cash-stack', 'revisorPagos/dashboard');
    }
}
?>
<body class="<?php echo $isAdminModule ? 'admin-module' : ($isRoleModule ? 'role-module' : ''); ?>">
     <?php
    if (isset($_SESSION['usuario_id']) && in_array('Revisor de Extensos', $_SESSION['usuario_roles'])) {
        if (!Usuario::perfilRevisorEstaCompleto($_SESSION['usuario_id'])) {
            $current_url = $_GET['url'] ?? '';
            // Primero debe poder elegir la edición. Solo después se exige
            // completar su perfil profesional; de otro modo ambas redirecciones
            // se mandaban una a la otra en un ciclo infinito.
            if (!in_array($current_url, ['revisorExtensos/completarPerfil', 'revisorExtensos/guardarPerfil', 'usuario/seleccionarEvento', 'usuario/seleccionarEventoPanel'], true)) {
                redirect('revisorExtensos/completarPerfil');
            }
        }
    }
    ?>

<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?php echo BASE_URL; ?>">
        <span class="brand-mark me-2"><i class="bi bi-grid-1x2-fill"></i></span>Cortex
    </a>
    
    <?php if (isset($_SESSION['usuario_id'])): ?>
        <a href="<?php echo BASE_URL; ?>" class="nav-link text-light d-lg-none ms-auto me-3">
            <i class="bi bi-house-door-fill fs-4"></i>
        </a>
    <?php endif; ?>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    
    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-center">
            <?php if (isset($_SESSION['usuario_id'])): ?>
                
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>"><i class="bi bi-house-door me-1"></i>Inicio</a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownMenuLink" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle"></i> 
                        Hola, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark">
                        <?php if (!in_array('Coordinador de Area', $_SESSION['usuario_roles'])): ?>
                        <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>usuario/perfil"><i class="bi bi-person-fill me-2"></i>Mi Perfil</a></li>
                        <?php endif; ?>
                        
                        <?php // Menú de paneles de gestión
                        if (in_array('Administrador', $_SESSION['usuario_roles'])) {
                            echo '<li><a class="dropdown-item" href="'.BASE_URL.'administrador/dashboard"><i class="bi bi-speedometer2 me-2"></i>Panel Admin</a></li>';
                        } elseif (in_array('Coordinador', $_SESSION['usuario_roles'])) {
                            echo '<li><a class="dropdown-item" href="'.BASE_URL.'coordinador/dashboard"><i class="bi bi-kanban me-2"></i>Panel Coordinador</a></li>';
                        } elseif (in_array('Coordinador de Area', $_SESSION['usuario_roles'])) {
                            echo '<li><a class="dropdown-item" href="'.BASE_URL.'revisor/dashboard"><i class="bi bi-search me-2"></i>Panel de Coordinador de Area</a></li>';
                        }
                        
                        if (in_array('Administrador', $_SESSION['usuario_roles']) || in_array('Coordinador', $_SESSION['usuario_roles']) || in_array('Revisor de Pagos', $_SESSION['usuario_roles'])) {
                            echo '<li><a class="dropdown-item" href="'.BASE_URL.'revisorPagos/dashboard"><i class="bi bi-credit-card me-2"></i>Revisar Pagos</a></li>';
                            echo '<li><a class="dropdown-item" href="' . BASE_URL . 'administrador/reportes"><i class="bi bi-graph-up me-2"></i>Reportes</a></li>';
                        }
                        ?>
                        <?php if (in_array('Revisor de Pagos', $_SESSION['usuario_roles'])): ?>
                        <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>administrador/pagos"><i class="bi bi-journal-album me-2"></i>Gestión General de Pagos</a></li>
                        <?php endif; ?>
                        <?php 
                        if (in_array('Autor', $_SESSION['usuario_roles']) || in_array('Asistente con Cartel', $_SESSION['usuario_roles'])): ?>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>resumen/misResumenes"><i class="bi bi-file-earmark-text me-2"></i>Mis Resúmenes</a></li>
                        <?php endif; ?>
                        <?php 
                        if (in_array('Autor', $_SESSION['usuario_roles'])): ?>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>resumen/misExtensos"><i class="bi bi-journal-text me-2"></i>Mis Extensos</a></li>
                        <?php endif; ?>
                        <?php
                        if (in_array('Autor', $_SESSION['usuario_roles']) || in_array('Asistente con Cartel', $_SESSION['usuario_roles']) || in_array('Asistente', $_SESSION['usuario_roles'])):

                            $usuarioTienePagos = Pago::usuarioTienePagos($_SESSION['usuario_id']);

                            if (in_array('Asistente', $_SESSION['usuario_roles']) || $usuarioTienePagos):
                        ?>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>pago"><i class="bi bi-wallet2 me-2"></i>Realizar Pago</a></li>
                        <?php else: ?>
                            <li><span class="dropdown-item disabled" style="cursor: help;" data-bs-toggle="popover" data-bs-trigger="hover" data-bs-placement="left" data-bs-title="Acción no disponible" data-bs-content="Esta opción se activará cuando uno de tus resúmenes sea aceptado.">
                                <i class="bi bi-wallet2 me-2"></i>Realizar Pago
                            </span></li>
                        <?php 
                            endif;
                        endif; 
                        ?>
                        
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>usuario/logout"><i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión</a></li>
                    </ul>
                </li>
            <?php else: ?>
                <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>"><i class="bi bi-house-door me-1"></i>Inicio</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>usuario/registrar"><i class="bi bi-person-plus me-1"></i>Registrarse</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>usuario/login"><i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión</a></li>
            <?php endif; ?>
        </ul>
    </div>
  </div>
</nav>

<?php if ($isAdminModule): ?>
<div class="admin-shell">
    <aside class="admin-sidebar" aria-label="Navegación de administración">
        <div class="admin-sidebar__brand"><span class="brand-mark"><i class="bi bi-shield-check"></i></span><span>Administración</span></div>
        <p class="admin-sidebar__label">Menú principal</p>
        <nav class="admin-sidebar__nav">
            <a class="<?php echo $currentRoute === 'administrador/dashboard' ? 'is-active' : ''; ?>" href="<?php echo BASE_URL; ?>administrador/dashboard"><i class="bi bi-grid-1x2"></i><span>Resumen general</span></a>
            <a class="<?php echo $currentRoute === 'administrador/usuarios' ? 'is-active' : ''; ?>" href="<?php echo BASE_URL; ?>administrador/usuarios"><i class="bi bi-people"></i><span>Usuarios</span></a>
            <a class="<?php echo $currentRoute === 'administrador/participaciones' ? 'is-active' : ''; ?>" href="<?php echo BASE_URL; ?>administrador/participaciones"><i class="bi bi-person-check"></i><span>Validaciones</span></a>
            <a class="<?php echo $currentRoute === 'administrador/resumenes' ? 'is-active' : ''; ?>" href="<?php echo BASE_URL; ?>administrador/resumenes"><i class="bi bi-file-earmark-text"></i><span>Resúmenes</span></a>
            <a class="<?php echo $currentRoute === 'administrador/extensos' ? 'is-active' : ''; ?>" href="<?php echo BASE_URL; ?>administrador/extensos"><i class="bi bi-journal-text"></i><span>Artículos extensos</span></a>
            <a class="<?php echo $currentRoute === 'administrador/pagos' ? 'is-active' : ''; ?>" href="<?php echo BASE_URL; ?>administrador/pagos"><i class="bi bi-credit-card"></i><span>Pagos</span></a>
            <a class="<?php echo $currentRoute === 'administrador/reportes' ? 'is-active' : ''; ?>" href="<?php echo BASE_URL; ?>administrador/reportes"><i class="bi bi-bar-chart-line"></i><span>Reportes</span></a>
        </nav>
        <div class="admin-sidebar__footer">
            <a class="<?php echo $isAdminProfile ? 'is-active' : ''; ?>" href="<?php echo BASE_URL; ?>usuario/perfil"><i class="bi bi-person"></i><span>Mi perfil</span></a>
            <a href="<?php echo BASE_URL; ?>usuario/logout"><i class="bi bi-box-arrow-right"></i><span>Cerrar sesión</span></a>
        </div>
    </aside>
    <div class="admin-workspace">
        <main class="app-main admin-main">
<?php elseif ($isRoleModule): ?>
<div class="role-shell">
    <aside class="role-sidebar" aria-label="Navegación personal">
        <div class="role-sidebar__brand"><span class="brand-mark"><i class="bi bi-compass"></i></span><span><?php echo htmlspecialchars($roleLabel); ?></span></div>
        <p class="role-sidebar__label">Mis herramientas</p>
        <nav class="role-sidebar__nav">
            <?php foreach ($roleNavItems as $item): ?>
                <a class="<?php echo $item['active'] ? 'is-active' : ''; ?>" href="<?php echo BASE_URL . $item['route']; ?>"><i class="bi <?php echo $item['icon']; ?>"></i><span><?php echo htmlspecialchars($item['label']); ?></span></a>
            <?php endforeach; ?>
        </nav>
        <div class="role-sidebar__footer"><a href="<?php echo BASE_URL; ?>usuario/logout"><i class="bi bi-box-arrow-right"></i><span>Cerrar sesión</span></a></div>
    </aside>
    <div class="role-workspace">
        <main class="app-main role-main">
<?php else: ?>
<main class="app-main">
<?php endif; ?>
