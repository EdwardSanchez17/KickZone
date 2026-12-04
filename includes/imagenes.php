<?php
/**
 * KickZone - Imágenes de canchas.
 * Las imágenes viven en assets/img/canchas/. Solo se aceptan rutas de esa carpeta
 * con extensión de imagen (lista blanca): nunca se imprime una ruta libre de la BD.
 * Para usar fotos reales basta copiar archivos .jpg/.png/.webp a esa carpeta.
 */

declare(strict_types=1);

const CARPETA_IMG_CANCHAS = 'assets/img/canchas/';

/** Lista de imágenes disponibles: ruta relativa => nombre legible. */
function imagenes_canchas_disponibles(): array
{
    $lista = [];
    $archivos = glob(__DIR__ . '/../' . CARPETA_IMG_CANCHAS . '*.{svg,jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
    sort($archivos);
    foreach ($archivos as $archivo) {
        $nombre = basename($archivo);
        if (preg_match('/^[a-z0-9_-]+\.(svg|jpe?g|png|webp)$/i', $nombre)) {
            $lista[CARPETA_IMG_CANCHAS . $nombre] = ucfirst(str_replace(['_', '-'], ' ', pathinfo($nombre, PATHINFO_FILENAME)));
        }
    }
    return $lista;
}

/** Devuelve la ruta si es una imagen válida de la carpeta; si no, null. */
function imagen_cancha_valida(?string $ruta): ?string
{
    $disponibles = imagenes_canchas_disponibles();
    // Las ilustraciones iniciales del catálogo tienen ahora una versión fotográfica.
    $equivalencias = [
        'assets/img/canchas/futbol5.svg' => 'assets/img/canchas/futbol5-foto.png',
        'assets/img/canchas/futbol7.svg' => 'assets/img/canchas/futbol7-foto.png',
        'assets/img/canchas/padel.svg' => 'assets/img/canchas/padel-foto.png',
        'assets/img/canchas/baloncesto.svg' => 'assets/img/canchas/baloncesto-foto.png',
    ];
    if ($ruta !== null && isset($equivalencias[$ruta], $disponibles[$equivalencias[$ruta]])) {
        return $equivalencias[$ruta];
    }
    return ($ruta !== null && array_key_exists($ruta, $disponibles)) ? $ruta : null;
}
