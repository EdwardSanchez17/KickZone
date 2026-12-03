<?php
/**
 * KickZone - Estado operativo de las canchas (ENCARGADO y ADMIN).
 * El encargado pone una cancha en MANTENIMIENTO o la vuelve DISPONIBLE.
 * Dar de baja (INACTIVA) o editar datos sigue siendo exclusivo del administrador.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requiere_rol(ROL_ENCARGADO, ROL_ADMIN);

$pdo = db();

if (es_post()) {
    csrf_verificar();

    $id = filter_var($_POST['id_cancha'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $estado = post_texto('estado');

    if (!$id || !in_array($estado, ['DISPONIBLE', 'MANTENIMIENTO'], true)) {
        flash('danger', 'Solicitud no válida.');
    } else {
        // Una cancha INACTIVA solo la puede reactivar el administrador.
        $upd = $pdo->prepare("UPDATE canchas SET estado = :estado WHERE id_cancha = :id AND estado <> 'INACTIVA'");
        $upd->execute([':estado' => $estado, ':id' => $id]);
        if ($upd->rowCount()) {
            $pend = $pdo->prepare(
                "SELECT COUNT(*) FROM reservas
                  WHERE id_cancha = :id AND fecha_reserva >= CURDATE() AND estado IN ('PENDIENTE', 'CONFIRMADA')"
            );
            $pend->execute([':id' => $id]);
            $futuras = (int) $pend->fetchColumn();
            $msg = 'Cancha marcada como ' . $estado . '.';
            if ($estado === 'MANTENIMIENTO' && $futuras > 0) {
                $msg .= " Tiene {$futuras} reserva(s) activa(s) próximas: revísalas en Reservas y pagos.";
            }
            flash($estado === 'MANTENIMIENTO' && $futuras > 0 ? 'warning' : 'success', $msg);
        } else {
            flash('info', 'No hubo cambios en la cancha.');
        }
    }
    redirigir('encargado/canchas.php');
}

$canchas = $pdo->query(
    "SELECT c.id_cancha, c.nombre, c.superficie, c.estado, d.nombre AS deporte,
            (SELECT COUNT(*) FROM reservas r
              WHERE r.id_cancha = c.id_cancha AND r.fecha_reserva >= CURDATE()
                AND r.estado IN ('PENDIENTE', 'CONFIRMADA')) AS proximas
       FROM canchas c JOIN deportes d ON d.id_deporte = c.id_deporte
      ORDER BY d.nombre, c.nombre"
)->fetchAll();

$titulo = 'Estado de canchas';
$activo = 'canchas_estado';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h1 class="h3 kz-titulo-seccion mb-0"><i class="fa-solid fa-screwdriver-wrench me-2"></i>Estado de canchas</h1>
    <p class="text-muted small">Pon una cancha en mantenimiento para que deje de aceptar reservas nuevas. Las reservas ya hechas no se cancelan solas.</p>

    <div class="table-responsive card kz-card">
        <table class="table kz-tabla mb-0 align-middle">
            <thead>
            <tr><th>Cancha</th><th>Deporte</th><th class="text-center">Reservas próximas</th><th>Estado</th><th class="text-end">Acción</th></tr>
            </thead>
            <tbody>
            <?php foreach ($canchas as $c): ?>
                <tr>
                    <td><div class="fw-semibold"><?= e($c['nombre']) ?></div><div class="small text-muted"><?= e($c['superficie']) ?></div></td>
                    <td><?= e($c['deporte']) ?></td>
                    <td class="text-center"><?= (int) $c['proximas'] ?></td>
                    <td><span class="badge kz-estado kz-estado-<?= e($c['estado']) ?>"><?= e($c['estado']) ?></span></td>
                    <td class="text-end">
                        <?php if ($c['estado'] === 'INACTIVA'): ?>
                            <span class="small text-muted">Solo el administrador</span>
                        <?php else: ?>
                            <?php $nuevo = $c['estado'] === 'DISPONIBLE' ? 'MANTENIMIENTO' : 'DISPONIBLE'; ?>
                            <form method="post" action="<?= e(url('encargado/canchas.php')) ?>" class="d-inline"
                                  <?= $nuevo === 'MANTENIMIENTO' ? 'data-confirmar="¿Poner «' . e($c['nombre']) . '» en mantenimiento? No aceptará reservas nuevas."' : '' ?>>
                                <?= csrf_campo() ?>
                                <input type="hidden" name="id_cancha" value="<?= (int) $c['id_cancha'] ?>">
                                <input type="hidden" name="estado" value="<?= e($nuevo) ?>">
                                <?php if ($nuevo === 'MANTENIMIENTO'): ?>
                                    <button class="btn btn-sm btn-outline-warning"><i class="fa-solid fa-screwdriver-wrench me-1"></i>Mantenimiento</button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-success"><i class="fa-solid fa-circle-check me-1"></i>Habilitar</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
