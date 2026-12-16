<?php

use App\Services\Contenidos;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

if (! function_exists('contenido')) {
    /**
     * Texto o ruta de imagen editable desde el panel ("pagina.seccion.campo").
     */
    function contenido(string $clave): ?string
    {
        return app(Contenidos::class)->get($clave);
    }
}

if (! function_exists('contenido_html')) {
    /**
     * Contenido escapado, con los saltos de línea convertidos en <br>.
     */
    function contenido_html(string $clave): HtmlString
    {
        return new HtmlString(nl2br(e((string) contenido($clave)), false));
    }
}

if (! function_exists('contenido_parrafos')) {
    /**
     * Contenido dividido en párrafos (separados por una línea en blanco).
     *
     * @return array<int, string>
     */
    function contenido_parrafos(string $clave): array
    {
        $texto = str_replace("\r\n", "\n", (string) contenido($clave));

        return array_values(array_filter(array_map('trim', preg_split("/\n\s*\n/", $texto))));
    }
}

if (! function_exists('contenido_documento')) {
    /**
     * Contenido de un campo tipo "documento" convertido a HTML (Markdown sencillo: ## títulos,
     * - listas, **negrita**). Las marcas {tienda}, {correo}, {telefono}, {direccion} y {ciudad}
     * se reemplazan por los datos de la Configuración general. El HTML escrito a mano se escapa.
     */
    function contenido_documento(string $clave): HtmlString
    {
        $texto = strtr((string) contenido($clave), [
            '{tienda}' => (string) config('tienda.nombre'),
            '{correo}' => (string) config('tienda.email'),
            '{telefono}' => (string) config('tienda.telefono'),
            '{direccion}' => (string) config('tienda.direccion'),
            '{ciudad}' => (string) config('tienda.ciudad'),
        ]);

        return new HtmlString(Str::markdown($texto, ['html_input' => 'escape', 'allow_unsafe_links' => false]));
    }
}
