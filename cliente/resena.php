<?php
/**
 * KickZone - Calificación y reseña verificada de una reserva completada.
 * Acceso: CLIENTE. Solo permite calificar reservas propias en estado COMPLETADA
 * que aún no tengan reseña registrada.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requiere_rol(ROL_CLIENTE);

$pdo = db();
$idCliente = (int) $_SESSION['usuario']['id'];
$codigo = get_texto('codigo');

if ($codigo === '') {
    flash('danger', 'Debes indicar el código de la reserva a calificar.');
    redirigir('cliente/panel.php');
}

// Verificar propiedad de la reserva, estado COMPLETADA y si ya tiene reseña
$stmt = $pdo->prepare(
    "SELECT r.id_reserva, r.codigo_reserva, r.id_cancha, r.fecha_reserva, r.hora_inicio, r.hora_fin, r.estado,
            c.nombre AS cancha, c.superficie, d.nombre AS deporte,
            re.id_resena
       FROM reservas r
       JOIN canchas c ON c.id_cancha = r.id_cancha
       JOIN deportes d ON d.id_deporte = c.id_deporte
       LEFT JOIN resenas re ON re.id_reserva = r.id_reserva
      WHERE r.codigo_reserva = :codigo AND r.id_cliente = :cliente
      LIMIT 1"
);
$stmt->execute([':codigo' => $codigo, ':cliente' => $idCliente]);
$reserva = $stmt->fetch();

if (!$reserva) {
    flash('danger', 'La reserva no existe o no pertenece a tu cuenta.');
    redirigir('cliente/panel.php');
}

if ($reserva['estado'] !== 'COMPLETADA') {
    flash('warning', 'Solo puedes calificar reservas que ya hayan sido completadas.');
    redirigir('cliente/panel.php');
}

if ($reserva['id_resena'] !== null) {
    flash('info', 'Ya registraste una reseña para la reserva ' . $reserva['codigo_reserva'] . '.');
    redirigir('cliente/panel.php');
}

$errores = [];
$calificacion = 5;
$comentario = '';

if (es_post()) {
    csrf_verificar();

    $calificacion = filter_var($_POST['calificacion'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 5],
    ]);
    $comentario = post_texto('comentario');

    if ($calificacion === false) {
        $errores['calificacion'] = 'Selecciona una calificación válida entre 1 y 5 estrellas.';
        $calificacion = 5;
    }
    if (mb_strlen($comentario) < 5 || mb_strlen($comentario) > 500) {
        $errores['comentario'] = 'Escribe un comentario de entre 5 y 500 caracteres.';
    }

    if (!$errores) {
        try {
            $ins = $pdo->prepare(
                "INSERT INTO resenas (id_reserva, id_cliente, id_cancha, calificacion, comentario)
                 VALUES (:reserva, :cliente, :cancha, :calificacion, :comentario)"
            );
            $ins->execute([
                ':reserva'      => (int) $reserva['id_reserva'],
                ':cliente'      => $idCliente,
                ':cancha'       => (int) $reserva['id_cancha'],
                ':calificacion' => $calificacion,
                ':comentario'   => $comentario,
            ]);
            flash('success', '¡Gracias por tu opinión! Tu calificación para ' . $reserva['cancha'] . ' ha sido publicada.');
            redirigir('cliente/panel.php');
        } catch (PDOException $ex) {
            error_log('[KickZone] Error al guardar reseña: ' . $ex->getMessage());
            $errores['general'] = 'No se pudo guardar tu reseña. Verifica que no haya sido enviada previamente.';
        }
    }
}

$titulo = 'Calificar experiencia';
$activo = 'mis_reservas';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= e(url('cliente/panel.php')) ?>">Mis reservas</a></li>
            <li class="breadcrumb-item active" aria-current="page">Calificar <?= e($reserva['codigo_reserva']) ?></li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card kz-card p-4">
                <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-3">
                    <span class="kz-kpi-icono kz-icono-ambar"><i class="fa-solid fa-star"></i></span>
                    <div>
                        <h1 class="h4 kz-titulo-seccion mb-0">Califica tu partido</h1>
                        <p class="small text-muted mb-0">
                            Reserva <strong><?= e($reserva['codigo_reserva']) ?></strong> · <?= e($reserva['cancha']) ?> (<?= e($reserva['deporte']) ?>)
                        </p>
                    </div>
                </div>

                <div class="bg-light rounded p-3 mb-3 small">
                    <div><i class="fa-solid fa-calendar me-1 text-kz-azul"></i><strong>Fecha jugada:</strong> <?= e(date('d/m/Y', strtotime($reserva['fecha_reserva']))) ?></div>
                    <div><i class="fa-solid fa-clock me-1 text-kz-azul"></i><strong>Horario:</strong> <?= e(substr($reserva['hora_inicio'], 0, 5)) ?> – <?= e(substr($reserva['hora_fin'], 0, 5)) ?></div>
                    <div><i class="fa-solid fa-layer-group me-1 text-kz-azul"></i><strong>Superficie:</strong> <?= e($reserva['superficie']) ?></div>
                </div>

                <?php if (!empty($errores['general'])): ?>
                    <div class="alert alert-danger"><?= e($errores['general']) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('cliente/resena.php?codigo=' . urlencode($reserva['codigo_reserva']))) ?>" novalidate>
                    <?= csrf_campo() ?>

                    <div class="mb-3">
                        <label for="calificacion" class="form-label fw-semibold">Calificación general *</label>
                        <select class="form-select<?= isset($errores['calificacion']) ? ' is-invalid' : '' ?>" id="calificacion" name="calificacion" required>
                            <option value="5" <?= (int) $calificacion === 5 ? 'selected' : '' ?>>★★★★★ (5/5) — Excelente cancha y atención</option>
                            <option value="4" <?= (int) $calificacion === 4 ? 'selected' : '' ?>>★★★★☆ (4/5) — Muy buena experiencia</option>
                            <option value="3" <?= (int) $calificacion === 3 ? 'selected' : '' ?>>★★★☆☆ (3/5) — Aceptable</option>
                            <option value="2" <?= (int) $calificacion === 2 ? 'selected' : '' ?>>★★☆☆☆ (2/5) — Regular, puede mejorar</option>
                            <option value="1" <?= (int) $calificacion === 1 ? 'selected' : '' ?>>★☆☆☆☆ (1/5) — Mala experiencia</option>
                        </select>
                        <div class="invalid-feedback"><?= e($errores['calificacion'] ?? '') ?></div>
                    </div>

                    <div class="mb-4">
                        <label for="comentario" class="form-label fw-semibold">Tu comentario *</label>
                        <textarea class="form-control<?= isset($errores['comentario']) ? ' is-invalid' : '' ?>"
                                  id="comentario" name="comentario" rows="4" maxlength="500" required
                                  placeholder="Cuéntanos qué tal estuvo el estado de la cancha, iluminación, puntualidad e implementos..."><?= e($comentario) ?></textarea>
                        <div class="invalid-feedback"><?= e($errores['comentario'] ?? '') ?></div>
                        <div class="form-text">Mínimo 5 y máximo 500 caracteres.</div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="<?= e(url('cliente/panel.php')) ?>" class="btn btn-outline-secondary">Volver</a>
                        <button type="submit" class="btn btn-kz-verde">
                            <i class="fa-solid fa-paper-plane me-1"></i>Publicar reseña
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
