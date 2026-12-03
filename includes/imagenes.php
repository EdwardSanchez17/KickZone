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
    return ($ruta !== null && array_key_exists($ruta, imagenes_canchas_disponibles())) ? $ruta : null;
}
