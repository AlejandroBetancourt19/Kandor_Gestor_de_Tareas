<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EditarUsuarioController extends Controller
{
    public function editarPerfil(Request $request): RedirectResponse|JsonResponse
    {
        $usuario = $request->user();

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $datosValidados = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($usuario->id),
            ],
        ], [
            'name.required' => 'Escribe tu nombre.',
            'name.max' => 'El nombre no puede superar los 100 caracteres.',
            'email.required' => 'Escribe tu correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.max' => 'El correo no puede superar los 150 caracteres.',
            'email.unique' => 'Ese correo ya está registrado en otra cuenta.',
        ]);

        if ($datosValidados['email'] !== $usuario->email) {
            $usuario->email_verified_at = null;
        }

        $usuario->update([
            'name' => $datosValidados['name'],
            'email' => $datosValidados['email'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Perfil actualizado correctamente.',
                'user' => [
                    'id' => $usuario->id,
                    'name' => $usuario->name,
                    'email' => $usuario->email,
                ],
            ]);
        }

        return back()->with('mensaje', 'Perfil actualizado correctamente.');
    }
}
