<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

//Pruebas de la sección Cuenta (CU-13)
class CuentaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cp41_cambiar_nombre_y_correo(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana', 'email' => 'ana@correo.com']);

        $respuesta = $this->actingAs($usuario)->patchJson('/perfil', ['name' => 'Ana Maria', 'email' => 'anamaria@correo.com']);

        $respuesta->assertOk();
        $this->assertDatabaseHas('users', ['id' => $usuario->id, 'name' => 'Ana Maria', 'email' => 'anamaria@correo.com']);
    }

    public function test_cp42_correo_que_ya_usa_otra_cuenta(): void
    {
        User::factory()->create(['email' => 'otro@correo.com']);
        $usuario = User::factory()->create(['email' => 'ana@correo.com']);

        $respuesta = $this->actingAs($usuario)->patchJson('/perfil', ['name' => 'Ana', 'email' => 'otro@correo.com']);

        $respuesta->assertStatus(422)->assertJsonValidationErrors('email');
    }

    //el formulario del panel se envía normal (sin JavaScript) y el controlador guarda el aviso en "mensaje"
    public function test_cp43_el_panel_muestra_el_aviso_al_guardar_el_perfil(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->from('/')->patch('/perfil', ['name' => 'Ana', 'email' => 'ana@correo.com']);
        $html = view('panel')->render();

        $this->assertStringContainsString('Perfil actualizado correctamente.', $html);
    }
}
