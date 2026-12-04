<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

//Pruebas de registro, inicio de sesión y cierre de sesión (CU-01, CU-02, CU-03)
class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    //datos de un registro correcto, en cada prueba se cambia lo que se necesite
    private function datosRegistro(array $cambios = []): array
    {
        return array_merge([
            'name' => 'Ana Perez',
            'email' => 'ana@correo.com',
            'password' => 'secreto1',
            'password_confirmation' => 'secreto1',
        ], $cambios);
    }

    public function test_cp01_registro_correcto(): void
    {
        $respuesta = $this->post('/registro', $this->datosRegistro());

        $respuesta->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', ['email' => 'ana@correo.com']);
    }

    public function test_cp02_correo_ya_registrado(): void
    {
        User::factory()->create(['email' => 'ana@correo.com']);

        $respuesta = $this->post('/registro', $this->datosRegistro());

        $respuesta->assertSessionHasErrors('email');
        $this->assertSame(1, User::count());
    }

    public function test_cp03_contrasenas_distintas(): void
    {
        $respuesta = $this->post('/registro', $this->datosRegistro(['password_confirmation' => 'otra']));

        $respuesta->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_cp04_contrasena_de_5_caracteres(): void
    {
        $respuesta = $this->post('/registro', $this->datosRegistro(['password' => 'abc12', 'password_confirmation' => 'abc12']));

        $respuesta->assertSessionHasErrors('password');
    }

    public function test_cp05_contrasena_de_6_caracteres(): void
    {
        $respuesta = $this->post('/registro', $this->datosRegistro(['password' => 'abc123', 'password_confirmation' => 'abc123']));

        $respuesta->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'ana@correo.com']);
    }

    public function test_cp06_registro_con_campos_vacios(): void
    {
        $respuesta = $this->post('/registro', []);

        $respuesta->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_cp07_la_contrasena_se_guarda_cifrada(): void
    {
        $this->post('/registro', $this->datosRegistro());

        $usuario = User::where('email', 'ana@correo.com')->first();
        $this->assertNotSame('secreto1', $usuario->password);
        $this->assertTrue(Hash::check('secreto1', $usuario->password));
    }

    public function test_cp08_login_correcto(): void
    {
        //la clave de las fábricas de usuarios es "password"
        $usuario = User::factory()->create(['email' => 'ana@correo.com']);

        $respuesta = $this->post('/login', ['email' => 'ana@correo.com', 'password' => 'password']);

        $respuesta->assertRedirect(route('panel'));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_cp09_login_con_contrasena_incorrecta(): void
    {
        User::factory()->create(['email' => 'ana@correo.com']);

        $respuesta = $this->post('/login', ['email' => 'ana@correo.com', 'password' => 'mala']);

        $respuesta->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_cp10_sexto_intento_de_login_en_un_minuto(): void
    {
        User::factory()->create(['email' => 'ana@correo.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'ana@correo.com', 'password' => 'mala']);
        }

        //aunque la clave sea la correcta, ya está bloqueado
        $this->post('/login', ['email' => 'ana@correo.com', 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_cp11_cerrar_sesion(): void
    {
        $usuario = User::factory()->create();

        $respuesta = $this->actingAs($usuario)->post('/logout');

        $respuesta->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_cp12_el_panel_sin_sesion_lleva_al_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_cp13_el_panel_abre_con_la_sesion_iniciada(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana']);

        $this->actingAs($usuario)->get('/')->assertOk()->assertSee('Ana');
    }
}
