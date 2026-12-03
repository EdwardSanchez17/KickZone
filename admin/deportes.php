<?php
/**
 * KickZone - CRUD de deportes (disciplinas): listado, búsqueda y eliminación protegida.
 * Acceso exclusivo: ADMIN.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requiere_rol(ROL_ADMIN);

$pdo = db();

if (es_post()) {
    csrf_verificar();

    $id = filter_var($_POST['id_deporte'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if (!$id || post_texto('accion') !== 'eliminar') {
        flash('danger', 'Solicitud no válida.');
    } else {
        // Con canchas o implementos asociados no se elimina: se romperían sus relaciones.
        $uso = $pdo->prepare(
            'SELECT (SELECT COUNT(*) FROM canchas WHERE id_deporte = :id1)
                  + (SELECT COUNT(*) FROM implementos WHERE id_deporte = :id2)'
        );
        $uso->execute([':id1' => $id, ':id2' => $id]);

        if ((int) $uso->fetchColumn() > 0) {
            flash('warning', 'El deporte tiene canchas o implementos asociados y no puede eliminarse.');
        } else {
            $del = $pdo->prepare('DELETE FROM deportes WHERE id_deporte = :id');
            $del->execute([':id' => $id]);
            flash($del->rowCount() ? 'success' : 'danger', $del->rowCount() ? 'Deporte eliminado.' : 'El deporte no existe.');
        }
    }
    redirigir('admin/deportes.php');
}

$busqueda = mb_substr(get_texto('q'), 0, 60);
$sql = 'SELECT d.id_deporte, d.nombre, d.descripcion, d.icono,
               (SELECT COUNT(*) FROM canchas c WHERE c.id_deporte = d.id_deporte) AS canchas,
               (SELECT COUNT(*) FROM implementos i WHERE i.id_deporte = d.id_deporte) AS implementos
          FROM deportes d';
$params = [];
if ($busqueda !== '') {
    $sql .= ' WHERE d.nombre LIKE :q1 OR d.descripcion LIKE :q2';
    $params = [':q1' => '%' . $busqueda . '%', ':q2' => '%' . $busqueda . '%'];
}
$sql .= ' ORDER BY d.nombre';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$deportes = $stmt->fetchAll();

$titulo = 'Deportes';
$activo = 'deportes';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 kz-titulo-seccion mb-0"><i class="fa-solid fa-medal me-2"></i>Gestión de deportes</h1>
            <p class="text-muted small mb-0">Disciplinas que ofrece el centro; cada cancha e implemento pertenece a una.</p>
        </div>
        <a href="<?= e(url('admin/deporte_form.php')) ?>" class="btn btn-kz-verde"><i class="fa-solid fa-plus me-1"></i>Nuevo deporte</a>
    </div>

    <form method="get" action="<?= e(url('admin/deportes.php')) ?>" class="card kz-card p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-10">
                <label for="q" class="form-label">Buscar</label>
                <input type="search" class="form-control" id="q" name="q" maxlength="60" placeholder="Nombre o descripción…" value="<?= e($busqueda) ?>">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-kz-azul flex-grow-1"><i class="fa-solid fa-magnifying-glass"></i></button>
                <a href="<?= e(url('admin/deportes.php')) ?>" class="btn btn-outline-secondary" title="Limpiar"><i class="fa-solid fa-eraser"></i></a>
            </div>
        </div>
    </form>

    <div class="table-responsive card kz-card">
        <table class="table table-hover kz-tabla mb-0">
            <thead>
            <tr><th>Deporte</th><th>Descripción</th><th class="text-center">Canchas</th><th class="text-center">Implementos</th><th class="text-end">Acciones</th></tr>
            </thead>
            <tbody>
            <?php if (!$deportes): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No hay deportes que coincidan.</td></tr>
            <?php endif; ?>
            <?php foreach ($deportes as $d): ?>
                <tr>
                    <td class="fw-semibold text-nowrap"><i class="fa-solid <?= e(icono_deporte_valido($d['icono'])) ?> me-2 text-kz-verde"></i><?= e($d['nombre']) ?></td>
                    <td class="small text-muted"><?= e($d['descripcion']) ?></td>
                    <td class="text-center"><?= (int) $d['canchas'] ?></td>
                    <td class="text-center"><?= (int) $d['implementos'] ?></td>
                    <td class="text-end text-nowrap">
                        <a href="<?= e(url('admin/deporte_form.php?id=' . (int) $d['id_deporte'])) ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="fa-solid fa-pen"></i></a>
                        <form method="post" action="<?= e(url('admin/deportes.php')) ?>" class="d-inline"
                              data-confirmar="¿Eliminar el deporte «<?= e($d['nombre']) ?>»?">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_deporte" value="<?= (int) $d['id_deporte'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
