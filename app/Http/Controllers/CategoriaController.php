<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarCategoriaRequest;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    //GET
    public function index(Request $request) {
        return $request->user()
        ->categorias()
        ->withCount('tareas as total_tareas')
        ->orderBy('nombre')
        ->get(['id', 'nombre', 'color']);
    }

    //POST
    public function store(GuardarCategoriaRequest $request) {
        $categoria = $request->user()->categorias()->create($request->validated());
        return response()->json([
            'message' => 'Categoría creada correctamente.',
            'categoria' => $categoria,
        ], 201);
    }

    //PUT
    public function update(GuardarCategoriaRequest $request, int $id) {
        $categoria = $request->user()->categorias()->findOrFail($id);
        $categoria->update($request->validated());
        return response()->json([
            'message' => 'Categoría actualizada correctamente.',
        ]);
    }

    //DELLETE
    public function destroy(Request $request, int $id) {
        $categoria = $request->user()->categorias()->findOrFail($id);

        if ($categoria->tareas()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar la categoría porque tiene tareas asociadas.',
            ], 422);
        }

        $categoria->delete();

        return response()->json([
            'message' => 'Categoría eliminada correctamente.',
        ]);
    }

}