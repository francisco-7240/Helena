<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Guarda archivos subidos conservando su nombre original.
 */
class ArchivoSubido
{
    /** Extensiones con las que se puede guardar una imagen subida. */
    private const EXTENSIONES_PERMITIDAS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /**
     * Guarda el archivo en la carpeta indicada con su nombre original y devuelve la ruta relativa al disco.
     * Si ya existe un archivo con ese nombre, agrega "-1", "-2"... para no sobrescribirlo.
     */
    public static function guardarConNombreOriginal(UploadedFile $archivo, string $carpeta, string $disco = 'public'): string
    {
        $nombre = self::limpiarNombre(pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME));
        // La extensión sale del contenido real del archivo, nunca solo del nombre que envía el navegador.
        $extension = strtolower((string) $archivo->guessExtension());
        if (! in_array($extension, self::EXTENSIONES_PERMITIDAS, true)) {
            $extension = 'jpg';
        }

        $candidato = "{$nombre}.{$extension}";
        for ($numero = 1; Storage::disk($disco)->exists("{$carpeta}/{$candidato}"); $numero++) {
            $candidato = "{$nombre}-{$numero}.{$extension}";
        }

        return $archivo->storeAs($carpeta, $candidato, $disco);
    }

    /**
     * URL pública de un archivo del disco "public", con cada parte de la ruta codificada
     * (los espacios y tildes de los nombres originales no rompen src ni srcset).
     */
    public static function url(string $ruta): string
    {
        return asset('storage/'.implode('/', array_map('rawurlencode', explode('/', $ruta))));
    }

    /**
     * Quita del nombre los caracteres que no son válidos en un archivo o en una URL
     * (barras, comodines, caracteres de control...), conservando letras con tilde y espacios.
     * Los puntos se cambian por guiones: "foto.php.jpg" no debe quedar con dos extensiones.
     */
    private static function limpiarNombre(string $nombre): string
    {
        $nombre = str_replace('.', '-', $nombre);
        $nombre = preg_replace('/[^\pL\pN \-_()]+/u', '', $nombre);
        $nombre = trim(preg_replace('/\s+/', ' ', $nombre), ' .-');

        return mb_substr($nombre, 0, 150) ?: 'imagen';
    }
}
