<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

//Pruebas de recuperar contraseña (CU-04). El correo se simula, no se envía nada de verdad
class RecuperarContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private function datosNuevaClave(string $token): array
    {
        return [
            'token' => $token,
            'email' => 'ana@correo.com',
            'password' => 'nueva123',
            'password_confirmation' => 'nueva123',
        ];
    }

    public function test_cp14_pedir_enlace_con_correo_registrado(): void
    {
        Notification::fake();
        $usuario = User::factory()->create(['email' => 'ana@correo.com']);

        $respuesta = $this->post('/olvide-contrasena', ['email' => 'ana@correo.com']);

        $respuesta->assertSessionHas('ok');
        Notification::assertSentTo($usuario, ResetPassword::class);
    }

    public function test_cp15_pedir_enlace_con_correo_no_registrado(): void
    {
        Notification::fake();

        $respuesta = $this->post('/olvide-contrasena', ['email' => 'nadie@correo.com']);

        //muestra el mismo mensaje pero no manda nada
        $respuesta->assertSessionHas('ok');
        Notification::assertNothingSent();
    }

    public function test_cp16_cambiar_la_contrasena_con_un_enlace_valido(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@correo.com']);
        $token = Password::broker()->createToken($usuario);

        $respuesta = $this->post('/restablecer-contrasena', $this->datosNuevaClave($token));

        $respuesta->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('nueva123', $usuario->fresh()->password));
    }

    public function test_cp17_enlace_falso(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@correo.com']);

        $respuesta = $this->post('/restablecer-contrasena', $this->datosNuevaClave('token-inventado'));

        $respuesta->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $usuario->fresh()->password));
    }

    public function test_cp18_enlace_vencido(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@correo.com']);
        $token = Password::broker()->createToken($usuario);

        //el enlace dura 60 minutos
        $this->travel(61)->minutes();
        $respuesta = $this->post('/restablecer-contrasena', $this->datosNuevaClave($token));

        $respuesta->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $usuario->fresh()->password));
    }

    public function test_cp19_el_enlace_solo_sirve_una_vez(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@correo.com']);
        $token = Password::broker()->createToken($usuario);

        $this->post('/restablecer-contrasena', $this->datosNuevaClave($token));
        $segunda = $this->post('/restablecer-contrasena', array_merge($this->datosNuevaClave($token), [
            'password' => 'otra4567',
            'password_confirmation' => 'otra4567',
        ]));

        $segunda->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('nueva123', $usuario->fresh()->password));
    }
}
