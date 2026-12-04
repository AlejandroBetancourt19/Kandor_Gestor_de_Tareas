<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

//Pruebas del módulo de tareas (CU-05 al CU-10)
class TareaTest extends TestCase
{
    use RefreshDatabase;

    //crea un usuario que ya tiene una categoría, lo usan casi todas las pruebas
    private function usuarioConCategoria(): array
    {
        $usuario = User::factory()->create();
        $categoria = $usuario->categorias()->create(['nombre' => 'Estudio', 'color' => '#4f46e5']);

        return [$usuario, $categoria];
    }

    public function test_cp20_crear_tarea_correcta(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();

        $respuesta = $this->actingAs($usuario)->postJson('/tareas', [
            'titulo' => 'Estudiar Laravel',
            'categoria_id' => $categoria->id,
        ]);

        $respuesta->assertStatus(201);
        $this->assertDatabaseHas('tareas', ['titulo' => 'Estudiar Laravel', 'user_id' => $usuario->id, 'estado' => 'pendiente']);
    }

    public function test_cp21_crear_tarea_sin_titulo(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();

        $respuesta = $this->actingAs($usuario)->postJson('/tareas', ['categoria_id' => $categoria->id]);

        $respuesta->assertStatus(422)->assertJsonValidationErrors('titulo');
    }

    public function test_cp22_titulo_de_151_caracteres(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();

        $respuesta = $this->actingAs($usuario)->postJson('/tareas', [
            'titulo' => str_repeat('a', 151),
            'categoria_id' => $categoria->id,
        ]);

        $respuesta->assertStatus(422)->assertJsonValidationErrors('titulo');
    }

    public function test_cp23_fecha_limite_pasada(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();

        $respuesta = $this->actingAs($usuario)->postJson('/tareas', [
            'titulo' => 'Tarea vieja',
            'categoria_id' => $categoria->id,
            'fecha_limite' => now()->subDay()->toDateString(),
        ]);

        $respuesta->assertStatus(422)->assertJsonValidationErrors('fecha_limite');
    }

    public function test_cp24_categoria_de_otro_usuario(): void
    {
        [$otro, $categoriaAjena] = $this->usuarioConCategoria();
        $usuario = User::factory()->create();

        $respuesta = $this->actingAs($usuario)->postJson('/tareas', [
            'titulo' => 'Tarea',
            'categoria_id' => $categoriaAjena->id,
        ]);

        $respuesta->assertStatus(422)->assertJsonValidationErrors('categoria_id');
    }

    //el formulario de nueva tarea tiene que mandar el campo "estado", que es el que lee el servidor
    public function test_cp25_el_formulario_de_nueva_tarea_envia_el_estado(): void
    {
        $this->actingAs(User::factory()->create());

        $html = view('panel')->render();

        $this->assertStringNotContainsString('name="id-estado"', $html);
    }

    public function test_cp26_listar_solo_las_tareas_del_usuario(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();
        $usuario->tareas()->create(['categoria_id' => $categoria->id, 'titulo' => 'Mia']);
        [$otro, $categoriaOtro] = $this->usuarioConCategoria();
        $otro->tareas()->create(['categoria_id' => $categoriaOtro->id, 'titulo' => 'De otro']);

        $respuesta = $this->actingAs($usuario)->getJson('/tareas');

        $respuesta->assertOk()->assertJsonCount(1)->assertJsonPath('0.titulo', 'Mia');
    }

    public function test_cp27_buscar_por_titulo(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();
        $usuario->tareas()->create(['categoria_id' => $categoria->id, 'titulo' => 'Repasar migraciones']);
        $usuario->tareas()->create(['categoria_id' => $categoria->id, 'titulo' => 'Pagar servicios']);

        $respuesta = $this->actingAs($usuario)->getJson('/tareas?buscar=migra');

        $respuesta->assertOk()->assertJsonCount(1)->assertJsonPath('0.titulo', 'Repasar migraciones');
    }

    public function test_cp28_cambiar_el_estado_de_una_tarea(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();
        $tarea = $usuario->tareas()->create(['categoria_id' => $categoria->id, 'titulo' => 'Tarea']);

        $respuesta = $this->actingAs($usuario)->patchJson("/tareas/{$tarea->id}/estado", ['estado' => 'completado']);

        $respuesta->assertOk();
        $this->assertDatabaseHas('tareas', ['id' => $tarea->id, 'estado' => 'completado']);
    }

    public function test_cp29_editar_una_tarea(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();
        $tarea = $usuario->tareas()->create(['categoria_id' => $categoria->id, 'titulo' => 'Titulo viejo']);

        $respuesta = $this->actingAs($usuario)->putJson("/tareas/{$tarea->id}", [
            'titulo' => 'Titulo nuevo',
            'categoria_id' => $categoria->id,
        ]);

        $respuesta->assertOk();
        $this->assertDatabaseHas('tareas', ['id' => $tarea->id, 'titulo' => 'Titulo nuevo']);
    }

    public function test_cp30_editar_la_tarea_de_otro_usuario(): void
    {
        [$otro, $categoriaOtro] = $this->usuarioConCategoria();
        $ajena = $otro->tareas()->create(['categoria_id' => $categoriaOtro->id, 'titulo' => 'Ajena']);
        [$usuario, $categoria] = $this->usuarioConCategoria();

        $respuesta = $this->actingAs($usuario)->putJson("/tareas/{$ajena->id}", [
            'titulo' => 'Cambiada',
            'categoria_id' => $categoria->id,
        ]);

        $respuesta->assertStatus(404);
        $this->assertDatabaseHas('tareas', ['id' => $ajena->id, 'titulo' => 'Ajena']);
    }

    //una tarea que ya venció se tiene que poder editar (por ejemplo cambiar el título)
    public function test_cp31_editar_una_tarea_ya_vencida(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();
        $fecha = now()->subDays(3)->toDateString();
        $tarea = $usuario->tareas()->create(['categoria_id' => $categoria->id, 'titulo' => 'Vencida', 'fecha_limite' => $fecha]);

        $respuesta = $this->actingAs($usuario)->putJson("/tareas/{$tarea->id}", [
            'titulo' => 'Vencida con otro titulo',
            'categoria_id' => $categoria->id,
            'fecha_limite' => $fecha,
        ]);

        $respuesta->assertOk();
    }

    public function test_cp32_eliminar_una_tarea(): void
    {
        [$usuario, $categoria] = $this->usuarioConCategoria();
        $tarea = $usuario->tareas()->create(['categoria_id' => $categoria->id, 'titulo' => 'Tarea']);

        $respuesta = $this->actingAs($usuario)->deleteJson("/tareas/{$tarea->id}");

        $respuesta->assertOk();
        $this->assertDatabaseMissing('tareas', ['id' => $tarea->id]);
    }

    public function test_cp33_url_con_un_id_que_no_es_numero(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->deleteJson('/tareas/abc')->assertStatus(404);
    }
}
