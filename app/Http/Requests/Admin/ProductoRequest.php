<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('nombre', '')),
            'estado' => $this->boolean('estado'),
            'destacado' => $this->boolean('destacado'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $producto = $this->route('producto');

        return [
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'marca_id' => ['nullable', 'integer', 'exists:marcas,id'],
            'nombre' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('productos', 'slug')->ignore($producto)],
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('productos', 'sku')->ignore($producto)],
            'descripcion' => ['nullable', 'string'],
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'precio_oferta' => ['nullable', 'numeric', 'min:0', 'lt:precio'],
            'estado' => ['boolean'],
            'destacado' => ['boolean'],
            'variantes' => ['required', 'array', 'min:1', 'max:20'],
            'variantes.*.id' => ['nullable', 'integer'],
            'variantes.*.tamano' => ['nullable', 'string', 'max:60', 'distinct:ignore_case'],
            'variantes.*.precio' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'variantes.*.precio_oferta' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'variantes.*.stock' => ['required', 'integer', 'min:0'],
            'variantes.*.imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'variantes.*.quitar_imagen' => ['nullable', 'boolean'],
            'imagenes' => ['nullable', 'array', 'max:10'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'eliminar_imagenes' => ['nullable', 'array'],
            'eliminar_imagenes.*' => ['integer'],
            'portada_id' => ['nullable', 'integer'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $variantes = $this->input('variantes', []);

                if (count($variantes) > 1 && collect($variantes)->contains(fn ($v) => blank($v['tamano'] ?? null))) {
                    $validator->errors()->add('variantes', 'Si el producto tiene varios tamaños, escribe el nombre de cada uno (por ejemplo 250 ml).');
                }

                foreach ($variantes as $indice => $variante) {
                    $oferta = $variante['precio_oferta'] ?? null;
                    $precio = filled($variante['precio'] ?? null) ? $variante['precio'] : $this->input('precio');

                    if (filled($oferta) && is_numeric($oferta) && is_numeric($precio) && (float) $oferta >= (float) $precio) {
                        $validator->errors()->add("variantes.{$indice}.precio_oferta", 'El precio de oferta de cada tamaño debe ser menor que su precio.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'categoria_id' => 'categoría',
            'marca_id' => 'marca',
            'precio_oferta' => 'precio de oferta',
            'variantes' => 'variantes',
            'variantes.*.tamano' => 'tamaño',
            'variantes.*.precio' => 'precio del tamaño',
            'variantes.*.precio_oferta' => 'precio de oferta del tamaño',
            'variantes.*.stock' => 'stock',
            'variantes.*.imagen' => 'imagen del tamaño',
        ];
    }
}
