<div class="container">
    <?php if (!isset($_SESSION['usuario_id'])): ?>
        <div class="public-landing">
            <section class="public-landing__hero">
                <div class="public-landing__intro">
                    <p class="public-landing__eyebrow">CCTI 2025 · Plataforma de gestión</p>
                    <h1>Un lugar claro<br>para hacer avanzar<br>las ideas.</h1>
                    <p class="public-landing__description">Cortex reúne tus registros, trabajos, evaluaciones y pagos en un solo espacio simple de usar.</p>
                    <div class="public-landing__actions">
                        <a href="<?php echo BASE_URL; ?>usuario/login" class="btn btn-light btn-lg"><i class="bi bi-arrow-right-circle me-2"></i>Iniciar sesión</a>
                        <a href="<?php echo BASE_URL; ?>usuario/registrar" class="public-landing__register">Crear una cuenta <i class="bi bi-arrow-up-right ms-1"></i></a>
                    </div>
                </div>
                <div class="public-landing__aside" aria-label="Información de la plataforma">
                    <span class="public-landing__number">01</span>
                    <p>Todo lo importante, sin pasos innecesarios.</p>
                    <div class="public-landing__line"></div>
                    <span class="public-landing__meta">CCTI · 2025</span>
                </div>
            </section>

            <section class="public-landing__services" aria-label="Cómo te ayuda Cortex">
                <article class="public-service">
                    <span class="public-service__icon public-service__icon--blue"><i class="bi bi-person-check"></i></span>
                    <h2>Tu participación</h2>
                    <p>Regístrate, actualiza tu información y consulta tus movimientos desde un mismo lugar.</p>
                </article>
                <article class="public-service">
                    <span class="public-service__icon public-service__icon--green"><i class="bi bi-file-earmark-text"></i></span>
                    <h2>Tus trabajos</h2>
                    <p>Envía resúmenes y artículos, revisa su avance y atiende observaciones con claridad.</p>
                </article>
                <article class="public-service">
                    <span class="public-service__icon public-service__icon--amber"><i class="bi bi-shield-check"></i></span>
                    <h2>Proceso visible</h2>
                    <p>Consulta el estado de cada etapa y conserva la información importante a la mano.</p>
                </article>
            </section>
        </div>
    <?php else: ?>
        <section class="hero-panel">
            <p class="hero-eyebrow mb-2">Panel personal</p>
            <h1 class="display-6 mb-2">Hola, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>.</h1>
            <p class="lead mb-0">Aquí tienes los accesos que necesitas para continuar con tu participación.</p>
        </section>

        <div class="section-heading d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div><h2 class="h3 mb-1">Mis accesos</h2><p class="text-muted mb-0">Elige una acción para continuar.</p></div>
        </div>
        <div class="row g-4">
            <?php if (!in_array('Coordinador de Area', $_SESSION['usuario_roles'])): ?>
                <div class="col-md-6 col-lg-4"><div class="card action-card"><div class="card-body d-flex flex-column"><div class="action-icon"><i class="bi bi-person"></i></div><h3 class="card-title h5">Mi perfil</h3><p class="card-text flex-grow-1">Actualiza tus datos personales e información de contacto.</p><a href="<?php echo BASE_URL; ?>usuario/perfil" class="btn btn-outline-primary">Ver mi perfil <i class="bi bi-arrow-right ms-1"></i></a></div></div></div>
            <?php endif; ?>
            <?php if (in_array('Autor', $_SESSION['usuario_roles']) || in_array('Asistente con Cartel', $_SESSION['usuario_roles'])): ?>
                <div class="col-md-6 col-lg-4"><div class="card action-card"><div class="card-body d-flex flex-column"><div class="action-icon"><i class="bi bi-file-earmark-text"></i></div><h3 class="card-title h5">Mis resúmenes</h3><p class="card-text flex-grow-1">Revisa el estatus de tus envíos y atiende correcciones.</p><a href="<?php echo BASE_URL; ?>resumen/misResumenes" class="btn btn-primary">Gestionar resúmenes <i class="bi bi-arrow-right ms-1"></i></a></div></div></div>
            <?php endif; ?>
            <?php if (in_array('Autor', $_SESSION['usuario_roles'])): ?>
                <div class="col-md-6 col-lg-4"><div class="card action-card"><div class="card-body d-flex flex-column"><div class="action-icon"><i class="bi bi-journal-check"></i></div><h3 class="card-title h5">Artículos extensos</h3><p class="card-text flex-grow-1">Carga y administra las versiones de tus artículos aceptados.</p><a href="<?php echo BASE_URL; ?>resumen/misExtensos" class="btn btn-primary">Ver artículos <i class="bi bi-arrow-right ms-1"></i></a></div></div></div>
            <?php endif; ?>
            <?php if (in_array('Revisor de Extensos', $_SESSION['usuario_roles'])): ?>
                <div class="col-md-6 col-lg-4"><div class="card action-card"><div class="card-body d-flex flex-column"><div class="action-icon"><i class="bi bi-clipboard2-check"></i></div><h3 class="card-title h5">Panel de evaluación</h3><p class="card-text flex-grow-1">Consulta los artículos extensos asignados para dictamen.</p><a href="<?php echo BASE_URL; ?>revisorExtensos/dashboard" class="btn btn-primary">Ir al panel <i class="bi bi-arrow-right ms-1"></i></a></div></div></div>
            <?php endif; ?>
            <?php if (in_array('Autor', $_SESSION['usuario_roles']) || in_array('Asistente', $_SESSION['usuario_roles']) || in_array('Asistente con Cartel', $_SESSION['usuario_roles'])): ?>
                <?php $usuarioTienePagos = Pago::usuarioTienePagos($_SESSION['usuario_id']); ?>
                <div class="col-md-6 col-lg-4"><div class="card action-card"><div class="card-body d-flex flex-column"><div class="action-icon"><i class="bi bi-credit-card"></i></div><h3 class="card-title h5">Pagos</h3><p class="card-text flex-grow-1">Consulta transacciones y carga tus comprobantes.</p><?php if (in_array('Asistente', $_SESSION['usuario_roles']) || $usuarioTienePagos): ?><a href="<?php echo BASE_URL; ?>pago" class="btn btn-primary">Ver pagos <i class="bi bi-arrow-right ms-1"></i></a><?php else: ?><span class="btn btn-outline-secondary disabled" data-bs-toggle="popover" data-bs-trigger="hover focus" data-bs-content="Se activará cuando uno de tus resúmenes sea aceptado.">Ver pagos</span><?php endif; ?></div></div></div>
            <?php endif; ?>
        </div>

        <?php if (!in_array('Administrador', $_SESSION['usuario_roles']) && (in_array('Coordinador', $_SESSION['usuario_roles']) || in_array('Coordinador de Area', $_SESSION['usuario_roles']) || in_array('Revisor de Pagos', $_SESSION['usuario_roles']))): ?>
            <div class="section-heading"><h2 class="h3 mb-1">Gestión y coordinación</h2><p class="text-muted mb-0">Herramientas administrativas disponibles para tu perfil.</p></div>
            <div class="row g-4">
                <?php if (in_array('Administrador', $_SESSION['usuario_roles'])): ?>
                    <div class="col-md-6 col-lg-4"><a href="<?php echo BASE_URL; ?>administrador/dashboard" class="card action-card text-decoration-none"><div class="card-body"><div class="action-icon"><i class="bi bi-speedometer2"></i></div><h3 class="card-title h5">Administración</h3><p class="card-text mb-0">Usuarios, resúmenes, extensos y configuración.</p></div></a></div>
                    <div class="col-md-6 col-lg-4"><a href="<?php echo BASE_URL; ?>administrador/reportes" class="card action-card text-decoration-none"><div class="card-body"><div class="action-icon"><i class="bi bi-bar-chart"></i></div><h3 class="card-title h5">Reportes</h3><p class="card-text mb-0">Consulta métricas y exporta información.</p></div></a></div>
                <?php endif; ?>
                <?php if (in_array('Coordinador', $_SESSION['usuario_roles'])): ?><div class="col-md-6 col-lg-4"><a href="<?php echo BASE_URL; ?>coordinador/dashboard" class="card action-card text-decoration-none"><div class="card-body"><div class="action-icon"><i class="bi bi-kanban"></i></div><h3 class="card-title h5">Coordinación</h3><p class="card-text mb-0">Da seguimiento a las revisiones de resúmenes.</p></div></a></div><?php endif; ?>
                <?php if (in_array('Coordinador de Area', $_SESSION['usuario_roles'])): ?>
                    <div class="col-md-6 col-lg-4"><a href="<?php echo BASE_URL; ?>revisor/dashboard" class="card action-card text-decoration-none"><div class="card-body"><div class="action-icon"><i class="bi bi-diagram-3"></i></div><h3 class="card-title h5">Coordinación de área</h3><p class="card-text mb-0">Revisa la operación de tu área temática.</p></div></a></div>
                    <div class="col-md-6 col-lg-4"><a href="<?php echo BASE_URL; ?>revisor/gestionExtensos" class="card action-card text-decoration-none"><div class="card-body"><div class="action-icon"><i class="bi bi-journal-text"></i></div><h3 class="card-title h5">Gestión de extensos</h3><p class="card-text mb-0">Asigna revisores y consulta dictámenes.</p></div></a></div>
                    <div class="col-md-6 col-lg-4"><a href="<?php echo BASE_URL; ?>revisor/gestionRevisores" class="card action-card text-decoration-none"><div class="card-body"><div class="action-icon"><i class="bi bi-people"></i></div><h3 class="card-title h5">Directorio de revisores</h3><p class="card-text mb-0">Consulta la disponibilidad de tu equipo.</p></div></a></div>
                <?php endif; ?>
                <?php if (in_array('Revisor de Pagos', $_SESSION['usuario_roles']) || in_array('Administrador', $_SESSION['usuario_roles']) || in_array('Coordinador', $_SESSION['usuario_roles'])): ?><div class="col-md-6 col-lg-4"><a href="<?php echo BASE_URL; ?>revisorPagos/dashboard" class="card action-card text-decoration-none"><div class="card-body"><div class="action-icon"><i class="bi bi-cash-coin"></i></div><h3 class="card-title h5">Revisión de pagos</h3><p class="card-text mb-0">Valida comprobantes y consulta su historial.</p></div></a></div><?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
