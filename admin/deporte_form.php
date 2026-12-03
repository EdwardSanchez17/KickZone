<?php
/**
 * KickZone - Crear / editar deporte. Acceso exclusivo: ADMIN.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
requiere_rol(ROL_ADMIN);

$pdo = db();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$esEdicion = $id !== null;
$dep = ['nombre' => '', 'descripcion' => '', 'icono' => 'fa-futbol'];

if ($esEdicion) {
    $stmt = $pdo->prepare('SELECT nombre, descripcion, icono FROM deportes WHERE id_deporte = :id');
    $stmt->execute([':id' => $id]);
    $fila = $stmt->fetch();
    if (!$fila) {
        flash('danger', 'El deporte no existe.');
        redirigir('admin/deportes.php');
    }
    $dep = $fila;
}

$errores = [];

if (es_post()) {
    csrf_verificar();

    $dep = [
        'nombre'      => post_texto('nombre'),
        'descripcion' => post_texto('descripcion'),
        'icono'       => post_texto('icono'),
    ];

    if (mb_strlen($dep['nombre']) < 3 || mb_strlen($dep['nombre']) > 60) {
        $errores['nombre'] = 'El nombre debe tener entre 3 y 60 caracteres.';
    } else {
        $dup = $pdo->prepare('SELECT 1 FROM deportes WHERE nombre = :nombre AND id_deporte <> :id LIMIT 1');
        $dup->execute([':nombre' => $dep['nombre'], ':id' => $id ?? 0]);
        if ($dup->fetchColumn()) {
            $errores['nombre'] = 'Ya existe un deporte con ese nombre.';
        }
    }
    if (mb_strlen($dep['descripcion']) < 5 || mb_strlen($dep['descripcion']) > 200) {
        $errores['descripcion'] = 'La descripción debe tener entre 5 y 200 caracteres.';
    }
    if (!array_key_exists($dep['icono'], ICONOS_DEPORTE)) {
        $errores['icono'] = 'Selecciona un ícono de la lista.';
    }

    if (!$errores) {
        $params = [':nombre' => $dep['nombre'], ':descripcion' => $dep['descripcion'], ':icono' => $dep['icono']];
        if ($esEdicion) {
            $params[':id'] = $id;
            $pdo->prepare('UPDATE deportes SET nombre = :nombre, descripcion = :descripcion, icono = :icono WHERE id_deporte = :id')
                ->execute($params);
            flash('success', 'Deporte «' . $dep['nombre'] . '» actualizado.');
        } else {
            $pdo->prepare('INSERT INTO deportes (nombre, descripcion, icono) VALUES (:nombre, :descripcion, :icono)')
                ->execute($params);
            flash('success', 'Deporte «' . $dep['nombre'] . '» creado.');
        }
        redirigir('admin/deportes.php');
    }
}

$invalido = static fn(string $c): string => isset($errores[$c]) ? ' is-invalid' : '';
$titulo = $esEdicion ? 'Editar deporte' : 'Nuevo deporte';
$activo = 'deportes';
$accionForm = $esEdicion ? 'admin/deporte_form.php?id=' . $id : 'admin/deporte_form.php';
require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= e(url('admin/deportes.php')) ?>">Deportes</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($titulo) ?></li>
        </ol>
    </nav>
    <h1 class="h3 kz-titulo-seccion mb-3"><?= e($titulo) ?></h1>

    <?php if ($errores): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Corrige los campos marcados en rojo.</div>
    <?php endif; ?>

    <form method="post" action="<?= e(url($accionForm)) ?>" class="card kz-card p-4" novalidate>
        <?= csrf_campo() ?>
        <div class="row g-3">
            <div class="col-md-8">
                <label for="nombre" class="form-label">Nombre *</label>
                <input type="text" class="form-control<?= $invalido('nombre') ?>" id="nombre" name="nombre" maxlength="60" required value="<?= e($dep['nombre']) ?>">
                <div class="invalid-feedback"><?= e($errores['nombre'] ?? '') ?></div>
            </div>
            <div class="col-md-4">
                <label for="icono" class="form-label">Ícono *</label>
                <select class="form-select<?= $invalido('icono') ?>" id="icono" name="icono">
                    <?php foreach (ICONOS_DEPORTE as $clase => $nombre): ?>
                        <option value="<?= e($clase) ?>" <?= $dep['icono'] === $clase ? 'selected' : '' ?>><?= e($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback"><?= e($errores['icono'] ?? '') ?></div>
            </div>
            <div class="col-12">
                <label for="descripcion" class="form-label">Descripción *</label>
                <input type="text" class="form-control<?= $invalido('descripcion') ?>" id="descripcion" name="descripcion" maxlength="200" required value="<?= e($dep['descripcion']) ?>">
                <div class="invalid-feedback"><?= e($errores['descripcion'] ?? '') ?></div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= e(url('admin/deportes.php')) ?>" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn btn-kz-verde"><i class="fa-solid fa-floppy-disk me-1"></i><?= $esEdicion ? 'Guardar cambios' : 'Crear deporte' ?></button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
