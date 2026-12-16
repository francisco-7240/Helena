{{-- Páginas legales (política de privacidad, términos). El texto se edita en Admin → Contenido del sitio. --}}
<x-tienda-layout :titulo="contenido($pagina.'.documento.titulo')">
    <article class="max-w-3xl mx-auto px-6 py-14 sm:py-20">
        <h1 class="font-serif text-4xl sm:text-5xl leading-tight">{{ contenido($pagina.'.documento.titulo') }}</h1>
        @if (contenido($pagina.'.documento.actualizado'))
            <p class="mt-3 text-sm text-helena-oscuro/60">Última actualización: {{ contenido($pagina.'.documento.actualizado') }}</p>
        @endif

        <div class="texto-legal mt-10">
            {{ contenido_documento($pagina.'.documento.contenido') }}
        </div>
    </article>
</x-tienda-layout>
