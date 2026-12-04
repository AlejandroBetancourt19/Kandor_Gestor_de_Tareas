<?php

namespace App\Http\Controllers;

use App\Models\User;
use Dotenv\Util\Str;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

use function Laravel\Prompts\password;

class RecuperarContrasenaController extends Controller
{
    public function mostrarSolicitud(){
        return view('auth.olvide-contrasena');
    }

    public function enviarEnlace(Request $request) {
        $request->validate ([
            'email' => 'required|email',
        ], [
            'email.required' => 'Escribe tu correo', 
            'email.email' => 'El correo es inválido',
        ]);

        Password::sendResetLink($request->only('email'));

        return back()->with('ok', 'Se ha enviado un enlace de restablecimiento de contraseña a tu correo electrónico.');
    }

    public function mostrarRestablecer(Request $request, string $token) {
        return view('auth.restablecer-contrasena', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function restablecer( Request $request) {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'email.required' => 'Escribe tu correo.', 
            'email.email' => 'El correo es inválido.',
            'password.required' => 'Escribe la contraseña nueva.',
            'password.min' => 'La contraseña debe tener mínimo 6 carácteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $estado = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function(User $usuario, string $password) {
                $usuario->forceFill(['password' =>$password]);
                $usuario->save();
                event(new PasswordReset($usuario));
            }
        );

        if ($estado === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('ok', 'Tu contraseña fué cambiada correctmente. ¡Ya puedes entrar!');
        } 
        
        return back()->withErrors(['email' => 'El enlace es inválido o ya venció. Pide uno nuevo.'])
        ->onlyInput('email');
    }
}
