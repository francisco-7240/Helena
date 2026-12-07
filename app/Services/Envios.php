<?php

namespace App\Services;

use App\Models\TarifaEnvio;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Calcula el costo de envío según la ubicación del cliente.
 *
 * Busca primero una tarifa para la ciudad dentro del departamento, luego la del
 * departamento y, si no hay, la tarifa general del país.
 */
class Envios
{
    /** @var Collection<int, TarifaEnvio>|null */
    private ?Collection $tarifas = null;

    public function costo(?string $departamento, ?string $ciudad): float
    {
        $tarifa = $this->tarifaPara($departamento, $ciudad);

        return $tarifa ? (float) $tarifa->costo : 0.0;
    }

    public function tarifaPara(?string $departamento, ?string $ciudad): ?TarifaEnvio
    {
        $tarifas = $this->tarifas();
        $departamento = self::normalizar($departamento);
        $ciudad = self::normalizar($ciudad);

        if ($departamento !== '') {
            $deCiudad = $tarifas->first(fn (TarifaEnvio $t) => $t->ciudad !== null
                && self::normalizar($t->departamento) === $departamento
                && self::normalizar($t->ciudad) === $ciudad);

            $delDepartamento = $tarifas->first(fn (TarifaEnvio $t) => $t->ciudad === null
                && self::normalizar($t->departamento) === $departamento);

            if ($deCiudad || $delDepartamento) {
                return $deCiudad ?? $delDepartamento;
            }
        }

        return $tarifas->first(fn (TarifaEnvio $t) => $t->esGeneral());
    }

    /**
     * Tarifas en un formato sencillo para calcular el envío en el navegador
     * (el servidor vuelve a calcularlo al confirmar el pedido).
     *
     * @return array{general: float, departamentos: array<string, float>, ciudades: array<string, float>}
     */
    public function paraFormulario(): array
    {
        $tarifas = $this->tarifas();

        return [
            'general' => (float) ($tarifas->first(fn (TarifaEnvio $t) => $t->esGeneral())?->costo ?? 0),
            'departamentos' => $tarifas->filter(fn (TarifaEnvio $t) => $t->departamento !== null && $t->ciudad === null)
                ->mapWithKeys(fn (TarifaEnvio $t) => [self::normalizar($t->departamento) => (float) $t->costo])->all(),
            'ciudades' => $tarifas->filter(fn (TarifaEnvio $t) => $t->ciudad !== null)
                ->mapWithKeys(fn (TarifaEnvio $t) => [self::normalizar($t->departamento).'|'.self::normalizar($t->ciudad) => (float) $t->costo])->all(),
        ];
    }

    /**
     * Texto en minúsculas, sin tildes ni espacios sobrantes ("  Neíva " → "neiva").
     */
    public static function normalizar(?string $texto): string
    {
        return Str::of((string) $texto)->ascii()->lower()->squish()->value();
    }

    /**
     * @return Collection<int, TarifaEnvio>
     */
    private function tarifas(): Collection
    {
        return $this->tarifas ??= TarifaEnvio::all();
    }
}
