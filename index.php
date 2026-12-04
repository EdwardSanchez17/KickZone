<?php
/**
 * KickZone - Portal público: catálogo de canchas filtrable por deporte
 * y catálogo de implementos en alquiler.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/imagenes.php';

$pdo = db();

$deportes = $pdo->query('SELECT id_deporte, nombre, icono FROM deportes ORDER BY id_deporte')->fetchAll();
$idsDeportes = array_map('intval', array_column($deportes, 'id_deporte'));

$filtro = filter_var($_GET['deporte'] ?? null, FILTER_VALIDATE_INT);
$filtro = ($filtro !== false && in_array($filtro, $idsDeportes, true)) ? $filtro : null;

$sql = "SELECT c.id_cancha, c.id_deporte, c.nombre, c.descripcion, c.superficie, c.capacidad_jugadores,
               c.tarifa_diurna, c.tarifa_nocturna, c.hora_inicio_nocturna, c.estado, c.imagen_url,
               d.nombre AS deporte, d.icono,
               ROUND(AVG(re.calificacion), 1) AS promedio, COUNT(re.id_resena) AS total_resenas
          FROM canchas c
          JOIN deportes d ON d.id_deporte = c.id_deporte
          LEFT JOIN resenas re ON re.id_cancha = c.id_cancha
         WHERE c.estado <> 'INACTIVA'";
$parametros = [];
if ($filtro) {
    $sql .= ' AND c.id_deporte = :deporte';
    $parametros[':deporte'] = $filtro;
}
$sql .= ' GROUP BY c.id_cancha ORDER BY c.id_deporte, c.nombre';

$stmt = $pdo->prepare($sql);
$stmt->execute($parametros);
$canchas = $stmt->fetchAll();

$sqlImp = "SELECT i.nombre, i.descripcion, i.precio_alquiler, i.stock_total, d.nombre AS deporte
             FROM implementos i
             LEFT JOIN deportes d ON d.id_deporte = i.id_deporte
            WHERE i.estado = 'ACTIVO'";
$paramsImp = [];
if ($filtro) {
    $sqlImp .= ' AND (i.id_deporte = :deporte OR i.id_deporte IS NULL)';
    $paramsImp[':deporte'] = $filtro;
}
$sqlImp .= ' ORDER BY d.nombre, i.nombre';
$stmtImp = $pdo->prepare($sqlImp);
$stmtImp->execute($paramsImp);
$implementos = $stmtImp->fetchAll();

$totalCanchas = (int) $pdo->query("SELECT COUNT(*) FROM canchas WHERE estado <> 'INACTIVA'")->fetchColumn();
$sqlResenas = "SELECT re.calificacion, re.comentario, re.fecha_resena,
                      c.nombre AS cancha, d.nombre AS deporte,
                      CONCAT(u.nombre, ' ', LEFT(u.apellido, 1), '.') AS jugador
                 FROM resenas re
                 JOIN canchas c ON c.id_cancha = re.id_cancha
                 JOIN deportes d ON d.id_deporte = c.id_deporte
                 JOIN usuarios u ON u.id_usuario = re.id_cliente
                WHERE c.estado <> 'INACTIVA'";
$paramsRes = [];
if ($filtro) {
    $sqlResenas .= ' AND c.id_deporte = :deporte';
    $paramsRes[':deporte'] = $filtro;
}
$sqlResenas .= ' ORDER BY re.fecha_resena DESC LIMIT 6';

$stmtRes = $pdo->prepare($sqlResenas);
$stmtRes->execute($paramsRes);
$ultimasResenas = $stmtRes->fetchAll();


$titulo = null;
$activo = 'inicio';
require __DIR__ . '/includes/header.php';
?>

<section class="kz-hero" aria-labelledby="tituloPortal">
    <div class="container kz-hero-layout">
        <div class="kz-hero-copy">
            <p class="kz-eyebrow"><span></span> Más deporte. Más momentos juntos.</p>
            <h1 id="tituloPortal">Arma tu equipo.<br>Encuentra tu<br><span>cancha.</span></h1>
            <p class="kz-hero-description">Fútbol 5, Fútbol 7, Pádel y Baloncesto. Explora nuestras canchas, compara tarifas y prepara tu próximo partido.</p>
            <div class="kz-hero-actions">
                <a href="#canchas" class="btn kz-btn-lime kz-btn-hero"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i>Explorar canchas</a>
                <?php if (!esta_autenticado()): ?>
                    <a href="<?= e(url('registro.php')) ?>" class="btn kz-btn-ghost kz-btn-hero">Crear mi cuenta</a>
                <?php else: ?>
                    <a href="<?= e(url(ruta_inicio_rol($usuarioMenu['rol']))) ?>" class="btn kz-btn-ghost kz-btn-hero">Ir a mi panel</a>
                <?php endif; ?>
            </div>
            <div class="kz-hero-sports" aria-label="Explorar por deporte">
                <span>Elige tu deporte</span><div>
                    <?php foreach ($deportes as $deporte): ?>
                        <a href="<?= e(url('index.php?deporte=' . (int) $deporte['id_deporte'] . '#canchas')) ?>"><i class="fa-solid <?= e(icono_deporte_valido($deporte['icono'])) ?>" aria-hidden="true"></i><?= e($deporte['nombre']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <figure class="kz-hero-visual">
            <div class="kz-hero-orbit" aria-hidden="true"></div>
            <img src="<?= e(url('assets/img/kickzone-court.png')) ?>" width="936" height="903" alt="Balón de fútbol junto a la línea de una cancha iluminada" fetchpriority="high" decoding="async">
            <figcaption class="kz-hero-caption"><span class="kz-caption-icon"><i class="fa-solid fa-futbol" aria-hidden="true"></i></span><span>Espacio para tu deporte<small>Tu siguiente partido empieza con un equipo.</small></span></figcaption>
        </figure>
    </div>
    <div class="kz-hero-facts"><div class="container kz-facts-grid">
        <div><strong><?= $totalCanchas ?></strong><span>Canchas en catálogo</span></div>
        <div><strong><?= count($deportes) ?></strong><span>Disciplinas para elegir</span></div>
        <div><strong>7:00–23:00</strong><span>Todos los días</span></div>
        <div><span class="kz-fact-moon"><i class="fa-regular fa-moon" aria-hidden="true"></i> Juega de noche</span><span>Tarifa nocturna desde las 18:00</span></div>
    </div></div>
</section>

<section id="canchas" class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h2 class="kz-titulo-seccion mb-1">Nuestras canchas</h2>
            <p class="text-muted mb-0">Filtra por disciplina y compara tarifas diurnas y nocturnas.</p>
        </div>
        <div class="kz-filtros d-flex flex-wrap gap-2">
            <a href="<?= e(url('index.php#canchas')) ?>" class="btn btn-sm btn-outline-secondary<?= $filtro === null ? ' active' : '' ?>">Todas</a>
            <?php foreach ($deportes as $d): ?>
                <a href="<?= e(url('index.php?deporte=' . (int) $d['id_deporte'] . '#canchas')) ?>"
                   class="btn btn-sm btn-outline-secondary<?= $filtro === (int) $d['id_deporte'] ? ' active' : '' ?>">
                    <i class="fa-solid <?= e(icono_deporte_valido($d['icono'])) ?> me-1"></i><?= e($d['nombre']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$canchas): ?>
        <div class="alert alert-info">No hay canchas disponibles para esta disciplina por ahora.</div>
    <?php endif; ?>

    <div class="row g-4">
        <?php foreach ($canchas as $c): ?>
            <?php $idDep = (int) $c['id_deporte']; ?>
            <div class="col-sm-6 col-lg-4">
                <article class="kz-card kz-court-card h-100 d-flex flex-column">
                    <?php
                    $portadaPorDeporte = match ($idDep) {
                        1 => 'assets/img/canchas/futbol5-foto.png',
                        2 => 'assets/img/canchas/futbol7-foto.png',
                        3 => 'assets/img/canchas/padel-foto.png',
                        4 => 'assets/img/canchas/baloncesto-foto.png',
                        default => '',
                    };
                    $img = imagen_cancha_valida($c['imagen_url'] ?? null) ?? imagen_cancha_valida($portadaPorDeporte);
                    $imagenIlustrativa = $img !== null && str_ends_with($img, '-foto.png');
                    ?>
                    <figure class="kz-court-media">
                        <?php if ($img): ?>
                            <img src="<?= e(url($img)) ?>" class="kz-card-imagen" width="1672" height="941" alt="<?= $imagenIlustrativa ? 'Imagen ilustrativa de una cancha de ' . e($c['deporte']) : e($c['nombre']) ?>" loading="lazy" decoding="async">
                            <?php if ($imagenIlustrativa): ?><figcaption class="kz-court-image-note">Imagen ilustrativa</figcaption><?php endif; ?>
                        <?php else: ?>
                            <div class="kz-card-portada kz-portada-<?= $idDep <= 4 ? $idDep : 0 ?>"><i class="fa-solid <?= e(icono_deporte_valido($c['icono'])) ?>" aria-hidden="true"></i></div>
                        <?php endif; ?>
                    </figure>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <span class="badge text-bg-light"><?= e($c['deporte']) ?></span>
                            <span class="badge kz-estado kz-estado-<?= e($c['estado']) ?>"><?= e($c['estado']) ?></span>
                        </div>
                        <h3 class="h5 fw-bold mb-1"><?= e($c['nombre']) ?></h3>
                        <p class="small text-muted mb-2"><?= e($c['descripcion']) ?></p>
                        <ul class="list-unstyled small mb-3">
                            <li><i class="fa-solid fa-layer-group me-1 text-kz-azul"></i><?= e($c['superficie']) ?></li>
                            <li><i class="fa-solid fa-users me-1 text-kz-azul"></i>Hasta <?= (int) $c['capacidad_jugadores'] ?> jugadores</li>
                            <li class="kz-estrellas">
                                <i class="fa-solid fa-star me-1"></i>
                                <?= $c['promedio'] !== null ? e($c['promedio']) . ' (' . (int) $c['total_resenas'] . ' reseñas)' : '<span class="text-muted">Sin reseñas aún</span>' ?>
                            </li>
                        </ul>
                        <div class="d-flex justify-content-between border-top pt-2 mt-auto">
                            <div>
                                <small class="text-muted d-block"><i class="fa-solid fa-sun me-1"></i>Día</small>
                                <span class="kz-tarifa-dia">$<?= e(number_format((float) $c['tarifa_diurna'], 2)) ?>/h</span>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block"><i class="fa-solid fa-moon me-1"></i>Noche (desde <?= e(substr($c['hora_inicio_nocturna'], 0, 5)) ?>)</small>
                                <span class="kz-tarifa-noche">$<?= e(number_format((float) $c['tarifa_nocturna'], 2)) ?>/h</span>
                            </div>
                        </div>
                        <?php if ($c['estado'] === 'DISPONIBLE'): ?>
                            <a href="<?= e(url(tiene_rol(ROL_CLIENTE) ? 'cliente/reservar.php?cancha=' . (int) $c['id_cancha'] : (esta_autenticado() ? ruta_inicio_rol($_SESSION['usuario']['rol']) : 'login.php'))) ?>" class="btn btn-kz-verde w-100 mt-3">
                                <i class="fa-solid fa-calendar-plus me-1"></i>Ver horarios y reservar
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn btn-outline-secondary w-100 mt-3" disabled>
                                <i class="fa-solid fa-screwdriver-wrench me-1"></i>En mantenimiento
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section id="implementos" class="bg-white border-top border-bottom py-5">
    <div class="container">
        <h2 class="kz-titulo-seccion mb-1">Implementos en alquiler</h2>
        <p class="text-muted mb-4">Agrégalos a tu reserva y te esperan listos en la cancha.</p>
        <div class="row g-3">
            <?php foreach ($implementos as $i): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="kz-card p-3 h-100">
                        <div class="d-flex justify-content-between">
                            <h3 class="h6 fw-bold mb-1"><?= e($i['nombre']) ?></h3>
                            <span class="kz-tarifa-dia">$<?= e(number_format((float) $i['precio_alquiler'], 2)) ?></span>
                        </div>
                        <p class="small text-muted mb-2"><?= e($i['descripcion']) ?></p>
                        <div class="small">
                            <span class="badge text-bg-light"><?= e($i['deporte'] ?? 'Multideporte') ?></span>
                            <span class="text-muted ms-1"><i class="fa-solid fa-boxes-stacked me-1"></i><?= (int) $i['stock_total'] ?> en stock</span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section id="resenas" class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div>
            <h2 class="kz-titulo-seccion mb-1">Opiniones de jugadores</h2>
            <p class="text-muted mb-0">Reseñas verificadas de clientes que ya jugaron en nuestras canchas.</p>
        </div>
    </div>

    <?php if (!$ultimasResenas): ?>
        <div class="alert alert-light border text-muted">Aún no hay comentarios publicados para esta disciplina. ¡Sé el primero en jugar y calificar!</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($ultimasResenas as $rev): ?>
                <?php $estrellas = (int) $rev['calificacion']; ?>
                <div class="col-md-6 col-lg-4">
                    <article class="kz-card p-3 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="kz-estrellas" aria-label="<?= $estrellas ?> de 5 estrellas">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i class="fa-<?= $s <= $estrellas ? 'solid' : 'regular' ?> fa-star"></i>
                                <?php endfor; ?>
                            </span>
                            <span class="badge text-bg-light"><?= e($rev['deporte']) ?></span>
                        </div>
                        <p class="small mb-3 flex-grow-1">«<?= e($rev['comentario']) ?>»</p>
                        <div class="border-top pt-2 d-flex justify-content-between align-items-center small text-muted">
                            <span class="fw-semibold text-dark"><i class="fa-solid fa-circle-check text-success me-1"></i><?= e($rev['jugador']) ?></span>
                            <span><?= e($rev['cancha']) ?> · <?= e(date('d/m/Y', strtotime($rev['fecha_resena']))) ?></span>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
