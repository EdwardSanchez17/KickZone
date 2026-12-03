<?php
/**
 * KickZone - Reportes financieros y de ocupación por rango de fechas.
 * Acceso exclusivo: ADMIN.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/reservas.php';
requiere_rol(ROL_ADMIN);

$pdo = db();

$inicioMes = date('Y-m-01');
$finMes = date('Y-m-t');

$desdeTexto = get_texto('desde') !== '' ? get_texto('desde') : $inicioMes;
$hastaTexto = get_texto('hasta') !== '' ? get_texto('hasta') : $finMes;

$desdeObj = DateTimeImmutable::createFromFormat('!Y-m-d', $desdeTexto) ?: new DateTimeImmutable($inicioMes);
$hastaObj = DateTimeImmutable::createFromFormat('!Y-m-d', $hastaTexto) ?: new DateTimeImmutable($finMes);

if ($desdeObj > $hastaObj) {
    [$desdeObj, $hastaObj] = [$hastaObj, $desdeObj];
}

$desde = $desdeObj->format('Y-m-d');
$hasta = $hastaObj->format('Y-m-d');

$stmtKpi = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_reservas,
        SUM(CASE WHEN r.estado = 'COMPLETADA' THEN 1 ELSE 0 END) AS completadas,
        SUM(CASE WHEN r.estado = 'CANCELADA' THEN 1 ELSE 0 END) AS canceladas,
        COALESCE(SUM(CASE WHEN r.estado <> 'CANCELADA' THEN r.subtotal_cancha ELSE 0 END), 0) AS ingresos_canchas,
        COALESCE(SUM(CASE WHEN r.estado <> 'CANCELADA' THEN r.subtotal_implementos ELSE 0 END), 0) AS ingresos_implementos,
        COALESCE(SUM(CASE WHEN r.estado <> 'CANCELADA' THEN r.total_pagar ELSE 0 END), 0) AS total_facturado
     FROM reservas r
     WHERE r.fecha_reserva BETWEEN :desde AND :hasta"
);
$stmtKpi->execute([':desde' => $desde, ':hasta' => $hasta]);
$kpi = $stmtKpi->fetch();

$stmtMetodos = $pdo->prepare(
    "SELECT p.metodo_pago,
            COUNT(*) AS cantidad,
            COALESCE(SUM(CASE WHEN p.estado_pago = 'VERIFICADO' THEN p.monto ELSE 0 END), 0) AS verificado,
            COALESCE(SUM(CASE WHEN p.estado_pago = 'PENDIENTE' THEN p.monto ELSE 0 END), 0) AS pendiente
       FROM pagos p
       JOIN reservas r ON r.id_reserva = p.id_reserva
      WHERE r.fecha_reserva BETWEEN :desde AND :hasta
        AND r.estado <> 'CANCELADA'
      GROUP BY p.metodo_pago
      ORDER BY verificado DESC, pendiente DESC"
);
$stmtMetodos->execute([':desde' => $desde, ':hasta' => $hasta]);
$porMetodo = $stmtMetodos->fetchAll();

$stmtCanchas = $pdo->prepare(
    "SELECT c.nombre AS cancha, d.nombre AS deporte,
            COUNT(r.id_reserva) AS reservas_activas,
            COALESCE(SUM(TIMESTAMPDIFF(HOUR, r.hora_inicio, r.hora_fin)), 0) AS horas_reservadas,
            COALESCE(SUM(r.total_pagar), 0) AS ingresos
       FROM canchas c
       JOIN deportes d ON d.id_deporte = c.id_deporte
       LEFT JOIN reservas r ON r.id_cancha = c.id_cancha
            AND r.fecha_reserva BETWEEN :desde AND :hasta
            AND r.estado <> 'CANCELADA'
      GROUP BY c.id_cancha
      ORDER BY ingresos DESC, horas_reservadas DESC"
);
$stmtCanchas->execute([':desde' => $desde, ':hasta' => $hasta]);
$porCancha = $stmtCanchas->fetchAll();

$stmtImp = $pdo->prepare(
    "SELECT i.nombre, COALESCE(d.nombre, 'Multideporte') AS deporte,
            SUM(ri.cantidad) AS unidades, COUNT(DISTINCT ri.id_reserva) AS reservas,
            SUM(ri.subtotal) AS ingresos
       FROM reserva_implementos ri
       JOIN reservas r ON r.id_reserva = ri.id_reserva
       JOIN implementos i ON i.id_implemento = ri.id_implemento
       LEFT JOIN deportes d ON d.id_deporte = i.id_deporte
      WHERE r.fecha_reserva BETWEEN :desde AND :hasta
        AND r.estado <> 'CANCELADA'
      GROUP BY i.id_implemento, i.nombre, d.nombre
      ORDER BY unidades DESC, ingresos DESC"
);
$stmtImp->execute([':desde' => $desde, ':hasta' => $hasta]);
$porImplemento = $stmtImp->fetchAll();

$titulo = 'Reportes financieros y ocupación';
$activo = 'reportes';
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="h3 kz-titulo-seccion mb-1"><i class="fa-solid fa-chart-line me-2"></i>Reportes financieros y ocupación</h1>
            <p class="text-muted mb-0">Periodo analizado: <strong><?= e($desdeObj->format('d/m/Y')) ?></strong> al <strong><?= e($hastaObj->format('d/m/Y')) ?></strong></p>
        </div>
        <button type="button" class="btn btn-outline-secondary d-print-none" data-imprimir>
            <i class="fa-solid fa-print me-1"></i>Imprimir reporte
        </button>
    </div>

    <form method="get" action="<?= e(url('admin/reportes.php')) ?>" class="card kz-card p-3 mb-4 d-print-none">
        <div class="row g-2 align-items-end">
            <div class="col-sm-4 col-md-3">
                <label for="desde" class="form-label small fw-semibold">Desde</label>
                <input type="date" class="form-control" id="desde" name="desde" value="<?= e($desde) ?>" required>
            </div>
            <div class="col-sm-4 col-md-3">
                <label for="hasta" class="form-label small fw-semibold">Hasta</label>
                <input type="date" class="form-control" id="hasta" name="hasta" value="<?= e($hasta) ?>" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-kz-azul"><i class="fa-solid fa-filter me-1"></i>Generar reporte</button>
                <a href="<?= e(url('admin/reportes.php')) ?>" class="btn btn-outline-secondary">Mes actual</a>
            </div>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="kz-kpi d-flex align-items-center gap-3">
                <span class="kz-kpi-icono kz-icono-verde"><i class="fa-solid fa-dollar-sign"></i></span>
                <div>
                    <div class="kz-kpi-valor">$<?= e(number_format((float) $kpi['total_facturado'], 2)) ?></div>
                    <div class="kz-kpi-label">Total facturado</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="kz-kpi d-flex align-items-center gap-3">
                <span class="kz-kpi-icono kz-icono-azul"><i class="fa-solid fa-futbol"></i></span>
                <div>
                    <div class="kz-kpi-valor">$<?= e(number_format((float) $kpi['ingresos_canchas'], 2)) ?></div>
                    <div class="kz-kpi-label">Alquiler de canchas</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="kz-kpi d-flex align-items-center gap-3">
                <span class="kz-kpi-icono kz-icono-ambar"><i class="fa-solid fa-basketball"></i></span>
                <div>
                    <div class="kz-kpi-valor">$<?= e(number_format((float) $kpi['ingresos_implementos'], 2)) ?></div>
                    <div class="kz-kpi-label">Alquiler de implementos</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="kz-kpi d-flex align-items-center gap-3">
                <span class="kz-kpi-icono kz-icono-azul"><i class="fa-solid fa-calendar-check"></i></span>
                <div>
                    <div class="kz-kpi-valor"><?= (int) $kpi['total_reservas'] ?></div>
                    <div class="kz-kpi-label"><?= (int) $kpi['completadas'] ?> jugadas · <?= (int) $kpi['canceladas'] ?> canceladas</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card kz-card h-100">
                <div class="card-header bg-white fw-bold">
                    <i class="fa-solid fa-wallet me-1 text-kz-azul"></i>Ingresos por método de pago
                </div>
                <div class="table-responsive">
                    <table class="table kz-tabla mb-0">
                        <thead>
                        <tr>
                            <th>Método</th>
                            <th class="text-center">Pagos</th>
                            <th class="text-end">Verificado</th>
                            <th class="text-end">Pendiente</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$porMetodo): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Sin pagos en este rango de fechas.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($porMetodo as $m): ?>
                            <tr>
                                <td class="fw-semibold"><?= e(METODOS_PAGO[$m['metodo_pago']] ?? $m['metodo_pago']) ?></td>
                                <td class="text-center"><?= (int) $m['cantidad'] ?></td>
                                <td class="text-end text-success fw-semibold">$<?= e(number_format((float) $m['verificado'], 2)) ?></td>
                                <td class="text-end text-muted">$<?= e(number_format((float) $m['pendiente'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card kz-card h-100">
                <div class="card-header bg-white fw-bold">
                    <i class="fa-solid fa-ranking-star me-1 text-kz-verde"></i>Rendimiento y ocupación por cancha
                </div>
                <div class="table-responsive">
                    <table class="table kz-tabla mb-0">
                        <thead>
                        <tr>
                            <th>Cancha</th>
                            <th>Disciplina</th>
                            <th class="text-center">Reservas</th>
                            <th class="text-center">Horas</th>
                            <th class="text-end">Ingresos</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($porCancha as $c): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($c['cancha']) ?></td>
                                <td><span class="badge text-bg-light"><?= e($c['deporte']) ?></span></td>
                                <td class="text-center"><?= (int) $c['reservas_activas'] ?></td>
                                <td class="text-center"><?= (int) $c['horas_reservadas'] ?> h</td>
                                <td class="text-end fw-bold kz-tarifa-dia">$<?= e(number_format((float) $c['ingresos'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card kz-card">
                <div class="card-header bg-white fw-bold">
                    <i class="fa-solid fa-boxes-stacked me-1 text-kz-ambar"></i>Implementos más solicitados
                </div>
                <div class="table-responsive">
                    <table class="table kz-tabla mb-0">
                        <thead>
                        <tr>
                            <th>Implemento</th>
                            <th>Disciplina</th>
                            <th class="text-center">Unidades alquiladas</th>
                            <th class="text-center">Reservas</th>
                            <th class="text-end">Ingresos</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$porImplemento): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No se alquilaron implementos en este rango de fechas.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($porImplemento as $i): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($i['nombre']) ?></td>
                                <td><span class="badge text-bg-light"><?= e($i['deporte']) ?></span></td>
                                <td class="text-center"><?= (int) $i['unidades'] ?></td>
                                <td class="text-center"><?= (int) $i['reservas'] ?></td>
                                <td class="text-end fw-bold kz-tarifa-dia">$<?= e(number_format((float) $i['ingresos'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
