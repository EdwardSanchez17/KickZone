<?php
/** KickZone - Encabezado compartido con navegación según el rol. */
$tituloPestana = isset($titulo) ? $titulo . ' | ' . APP_NOMBRE : APP_NOMBRE . ' — Centro Deportivo Integral';
$activo = $activo ?? '';
$usuarioMenu = usuario_actual();
$claseActivo = static fn(string $clave): string => $activo === $clave ? ' active' : '';
$paginaActual = static fn(string $clave): string => $activo === $clave ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102D2C">
    <title><?= e($tituloPestana) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet"
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <link href="<?= e(url('assets/css/estilos.css?v=20261203-2')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<a class="kz-skip-link" href="#contenidoPrincipal">Saltar al contenido</a>
<header class="kz-site-header sticky-top">
    <div class="kz-header-strip">
        <div class="container kz-header-strip-inner">
            <span>Tu próximo partido empieza aquí</span>
            <span><i class="fa-regular fa-clock" aria-hidden="true"></i> Todos los días, 7:00–23:00</span>
        </div>
    </div>
    <nav class="navbar navbar-expand-xl navbar-dark kz-navbar" aria-label="Navegación principal">
        <div class="container">
            <a class="navbar-brand kz-brand" href="<?= e(url('index.php')) ?>" aria-label="KickZone, inicio">
                <span class="kz-brand-mark"><i class="fa-solid fa-futbol" aria-hidden="true"></i></span>
                <span class="kz-brand-type">Kick<span>Zone</span><small>Centro deportivo</small></span>
            </a>
            <button class="navbar-toggler kz-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal"
                    aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú principal">
                <span class="navbar-toggler-icon" aria-hidden="true"></span><span class="kz-menu-label">Menú</span>
            </button>
            <div class="collapse navbar-collapse" id="menuPrincipal">
                <ul class="navbar-nav kz-primary-links mx-xl-auto">
                <li class="nav-item"><a class="nav-link<?= $claseActivo('inicio') ?>" href="<?= e(url('index.php')) ?>">Inicio</a></li>
                <?php if (!tiene_rol(ROL_ADMIN, ROL_ENCARGADO)): ?>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('canchas') ?>" href="<?= e(url('index.php#canchas')) ?>">Canchas</a></li>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('implementos') ?>" href="<?= e(url('index.php#implementos')) ?>">Implementos</a></li>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('resenas') ?>" href="<?= e(url('index.php#resenas')) ?>">Reseñas</a></li>
                <?php endif; ?>

                <?php if (tiene_rol(ROL_ADMIN)): ?>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('dashboard') ?>" href="<?= e(url('admin/dashboard.php')) ?>">Panel</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle<?= in_array($activo, ['admin_canchas', 'deportes', 'implementos_admin'], true) ? ' active' : '' ?>"
                           href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Catálogo</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= e(url('admin/canchas.php')) ?>"><i class="fa-solid fa-map-location-dot me-2"></i>Canchas</a></li>
                            <li><a class="dropdown-item" href="<?= e(url('admin/deportes.php')) ?>"><i class="fa-solid fa-medal me-2"></i>Deportes</a></li>
                            <li><a class="dropdown-item" href="<?= e(url('admin/implementos.php')) ?>"><i class="fa-solid fa-boxes-stacked me-2"></i>Implementos</a></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('reservas_gestion') ?>" href="<?= e(url('encargado/reservas.php')) ?>">Reservas</a></li>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('usuarios') ?>" href="<?= e(url('admin/usuarios.php')) ?>">Usuarios</a></li>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('reportes') ?>" href="<?= e(url('admin/reportes.php')) ?>">Reportes</a></li>
                <?php elseif (tiene_rol(ROL_ENCARGADO)): ?>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('agenda') ?>" href="<?= e(url('encargado/dashboard.php')) ?>">Agenda del día</a></li>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('reservas_gestion') ?>" href="<?= e(url('encargado/reservas.php')) ?>">Reservas y pagos</a></li>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('canchas_estado') ?>" href="<?= e(url('encargado/canchas.php')) ?>">Canchas</a></li>
                <?php elseif (tiene_rol(ROL_CLIENTE)): ?>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('reservar') ?>" href="<?= e(url('cliente/reservar.php')) ?>">Reservar</a></li>
                    <li class="nav-item"><a class="nav-link<?= $claseActivo('mis_reservas') ?>" href="<?= e(url('cliente/panel.php')) ?>">Mis reservas</a></li>
                <?php endif; ?>
            </ul>

                <?php if ($usuarioMenu): ?>
                    <div class="dropdown kz-account">
                        <button class="btn kz-account-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="kz-account-avatar" aria-hidden="true"><i class="fa-regular fa-user"></i></span>
                            <span class="kz-account-copy"><span><?= e($usuarioMenu['nombre']) ?></span><small><?= e($usuarioMenu['rol']) ?></small></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end kz-account-menu">
                            <li><a class="dropdown-item" href="<?= e(url(ruta_inicio_rol($usuarioMenu['rol']))) ?>"><i class="fa-solid fa-table-cells-large me-2" aria-hidden="true"></i>Mi panel</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><form action="<?= e(url('logout.php')) ?>" method="post" class="m-0">
                                <?= csrf_campo() ?>
                                <button type="submit" class="dropdown-item"><i class="fa-solid fa-right-from-bracket me-2" aria-hidden="true"></i>Cerrar sesión</button>
                            </form></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="kz-header-actions">
                        <a class="kz-login-link" href="<?= e(url('login.php')) ?>">Iniciar sesión</a>
                        <a class="btn kz-btn-lime" href="<?= e(url('registro.php')) ?>">Crear cuenta</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>
<main id="contenidoPrincipal" class="flex-grow-1" tabindex="-1">
    <?php $mensajes = obtener_flash(); ?>
    <?php if ($mensajes): ?>
        <div class="container mt-3">
            <?php foreach ($mensajes as $m): ?>
                <div class="alert alert-<?= e($m['tipo']) ?> alert-dismissible fade show" role="alert">
                    <?= e($m['mensaje']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
