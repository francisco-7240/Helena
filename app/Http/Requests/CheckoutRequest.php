<?php

namespace App\Http\Requests;

use App\Models\Pedido;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'telefono' => ['required', 'string', 'max:20'],
            'direccion' => ['required', 'string', 'max:255'],
            'departamento' => ['required', Rule::in(config('colombia.departamentos'))],
            'ciudad' => ['required', 'string', 'max:255'],
            'codigo_postal' => ['nullable', 'string', 'max:10'],
            'notas' => ['nullable', 'string', 'max:1000'],
            'metodo_pago' => ['required', Rule::in(array_keys(Pedido::metodosDisponibles()))],
            'acepto_terminos' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'metodo_pago.required' => 'El pago en línea no está disponible en este momento. Inténtalo más tarde.',
            'metodo_pago.in' => 'El pago en línea no está disponible en este momento. Inténtalo más tarde.',
            'acepto_terminos.accepted' => 'Para continuar debes aceptar los términos y condiciones y la política de tratamiento de datos.',
        ];
    }
}
