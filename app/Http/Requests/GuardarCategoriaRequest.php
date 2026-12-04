<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarCategoriaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array 
    {
        $id = $this->route('id');

        return [
            'nombre' => [
                'required',
                'string',
                'max:150',
                //unico por usuario. Al editar se ignora la propia categoria
                Rule::unique('categorias', 'nombre')
                    ->where('user_id', $this->user()->id)
                    ->ignore($id),
            ],

            'color' => 'required|string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'Escribe el nombre para la categoría',
            'nombre.max' => 'El nombre no puede superar los 150 carácteres',
            'nombre.unique' => 'Ya existe una categoría con ese nombre',
            'color.required' => 'Selleciona un color para la categoría',
        ];
    }
}

