<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

//Pruebas del módulo de categorías (CU-11, CU-12, CU-14)
class CategoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cp34_crear_categoria(): void
    {
        $usuario = User::factory()->create();

        $respuesta = $this->actingAs($usuario)->postJson('/categorias', ['nombre' => 'Estudio', 'color' => '#4f46e5']);

        $respuesta->assertStatus(201);
        $this->assertDatabaseHas('categorias', ['user_id' => $usuario->id, 'nombre' => 'Estudio']);
    }

    public function test_cp35_nombre_de_categoria_repetido(): void
    {
        $usuario = User::factory()->create();
        $usuario->categorias()->create(['nombre' => 'Estudio', 'color' => '#4f46e5']);

        $respuesta = $this->actingAs($usuario)->postJson('/categorias', ['nombre' => 'Estudio', 'color' => '#000000']);

        $respuesta->assertStatus(422)->assertJsonValidationErrors('nombre');
        $this->assertSame(1, $usuario->categorias()->count());
    }

    //la columna nombre de la tabla mide 50, entonces con 51 debería dar error de validación
    public function test_cp36_nombre_de_51_caracteres(): void
    {
        $usuario = User::factory()->create();

        $respuesta = $this->actingAs($usuario)->postJson('/categorias', ['nombre' => str_repeat('a', 51), 'color' => '#000000']);

        $respuesta->assertStatus(422)->assertJsonValidationErrors('nombre');
    }

    public function test_cp37_editar_categoria(): void
    {
        $usuario = User::factory()->create();
        $categoria = $usuario->categorias()->create(['nombre' => 'Estudio', 'color' => '#4f46e5']);

        $respuesta = $this->actingAs($usuario)->putJson("/categorias/{$categoria->id}", ['nombre' => 'Universidad', 'color' => '#111111']);

        $respuesta->assertOk();
        $this->assertDatabaseHas('categorias', ['id' => $categoria->id, 'nombre' => 'Universidad']);
    }

    public function test_cp38_eliminar_categoria_sin_tareas(): void
    {
        $usuario = User::factory()->create();
        $categoria = $usuario->categorias()->create(['nombre' => 'Estudio', 'color' => '#4f46e5']);

        $respuesta = $this->actingAs($usuario)->deleteJson("/categorias/{$categoria->id}");

        $respuesta->assertOk();
        $this->assertDatabaseMissing('categorias', ['id' => $categoria->id]);
    }

    public function test_cp39_eliminar_categoria_con_tareas(): void
    {
        $usuario = User::factory()->create();
        $categoria = $usuario->categorias()->create(['nombre' => 'Estudio', 'color' => '#4f46e5']);
        $usuario->tareas()->create(['categoria_id' => $categoria->id, 'titulo' => 'Tarea']);

        $respuesta = $this->actingAs($usuario)->deleteJson("/categorias/{$categoria->id}");

        $respuesta->assertStatus(422);
        $this->assertDatabaseHas('categorias', ['id' => $categoria->id]);
    }

    public function test_cp40_listar_categorias_con_el_total_de_tareas(): void
    {
        $usuario = User::factory()->create();
        $estudio = $usuario->categorias()->create(['nombre' => 'Estudio', 'color' => '#4f46e5']);
        $usuario->tareas()->create(['categoria_id' => $estudio->id, 'titulo' => 'Tarea 1']);
        $usuario->tareas()->create(['categoria_id' => $estudio->id, 'titulo' => 'Tarea 2']);
        $otro = User::factory()->create();
        $otro->categorias()->create(['nombre' => 'De otro', 'color' => '#000000']);

        $respuesta = $this->actingAs($usuario)->getJson('/categorias');

        $respuesta->assertOk()->assertJsonCount(1)->assertJsonPath('0.total_tareas', 2);
    }
}
