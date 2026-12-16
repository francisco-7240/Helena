<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HistoriaHito;
use App\Support\ArchivoSubido;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Etapas de la línea de tiempo "Nuestra historia" (página Nosotros).
 */
class HistoriaController extends Controller
{
    public function index(): View
    {
        return view('admin.historia.index', [
            'hitos' => HistoriaHito::orderBy('orden')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $datos['orden'] ??= (int) HistoriaHito::max('orden') + 1;

        $hito = new HistoriaHito($datos);
        $this->guardarImagen($request, $hito);
        $hito->save();

        return redirect()->route('admin.historia.index')->with('status', 'Etapa agregada a la historia.');
    }

    public function update(Request $request, HistoriaHito $hito): RedirectResponse
    {
        $hito->fill(array_filter($this->validar($request), fn ($valor, $campo) => $campo !== 'orden' || $valor !== null, ARRAY_FILTER_USE_BOTH));
        $this->guardarImagen($request, $hito);
        $hito->save();

        return redirect()->route('admin.historia.index')->with('status', 'Etapa actualizada.');
    }

    public function destroy(HistoriaHito $hito): RedirectResponse
    {
        if ($hito->imagen) {
            Storage::disk('public')->delete($hito->imagen);
        }

        $hito->delete();

        return redirect()->route('admin.historia.index')->with('status', 'Etapa eliminada.');
    }

    /**
     * @return array{etiqueta: string, titulo: string, texto: string|null, orden: int|null, activo: bool}
     */
    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'etiqueta' => ['required', 'string', 'max:60'],
            'titulo' => ['required', 'string', 'max:255'],
            'texto' => ['nullable', 'string', 'max:2000'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'quitar_imagen' => ['nullable', 'boolean'],
        ]);

        return [
            'etiqueta' => $datos['etiqueta'],
            'titulo' => $datos['titulo'],
            'texto' => $datos['texto'] ?? null,
            'orden' => $datos['orden'] ?? null,
            'activo' => $request->boolean('activo', true),
        ];
    }

    /**
     * Sube la foto nueva de la etapa, o la quita si se pidió, borrando la anterior.
     */
    private function guardarImagen(Request $request, HistoriaHito $hito): void
    {
        if (! $request->hasFile('imagen') && ! $request->boolean('quitar_imagen')) {
            return;
        }

        if ($hito->imagen) {
            Storage::disk('public')->delete($hito->imagen);
        }

        $hito->imagen = $request->hasFile('imagen')
            ? ArchivoSubido::guardarConNombreOriginal($request->file('imagen'), 'historia')
            : null;
    }
}
