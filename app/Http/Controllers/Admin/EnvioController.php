<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TarifaEnvio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Tarifas de envío por ubicación: general del país, por departamento y por ciudad.
 */
class EnvioController extends Controller
{
    public function index(): View
    {
        $tarifas = TarifaEnvio::all()->sortBy(fn (TarifaEnvio $t) => [
            $t->esGeneral() ? 0 : 1,
            $t->departamento,
            $t->ciudad === null ? 0 : 1,
            $t->ciudad,
        ])->values();

        return view('admin.envios.index', [
            'tarifas' => $tarifas,
            'departamentos' => config('colombia.departamentos'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'departamento' => ['required', Rule::in(config('colombia.departamentos'))],
            'ciudad' => ['nullable', 'string', 'max:100'],
            'costo' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $datos['ciudad'] = filled($datos['ciudad'] ?? null) ? trim($datos['ciudad']) : null;

        validator($datos, [])->after(function (Validator $validator) use ($datos) {
            $existe = TarifaEnvio::where('departamento', $datos['departamento'])
                ->where(fn ($q) => $datos['ciudad'] === null ? $q->whereNull('ciudad') : $q->where('ciudad', $datos['ciudad']))
                ->exists();

            if ($existe) {
                $validator->errors()->add('ciudad', 'Ya existe una tarifa para esa ubicación: edítala en la lista.');
            }
        })->validate();

        TarifaEnvio::create($datos);

        return redirect()->route('admin.envios.index')->with('status', 'Tarifa de envío agregada.');
    }

    public function update(Request $request, TarifaEnvio $tarifa): RedirectResponse
    {
        $tarifa->update($request->validate([
            'costo' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]));

        return redirect()->route('admin.envios.index')->with('status', 'Tarifa actualizada.');
    }

    public function destroy(TarifaEnvio $tarifa): RedirectResponse
    {
        if ($tarifa->esGeneral()) {
            return back()->withErrors(['tarifa' => 'La tarifa general del país no se puede eliminar; puedes cambiar su valor.']);
        }

        $tarifa->delete();

        return redirect()->route('admin.envios.index')->with('status', 'Tarifa eliminada.');
    }
}
