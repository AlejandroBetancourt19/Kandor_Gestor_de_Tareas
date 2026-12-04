@extends('layouts.app')

@section('titulo', 'Kandor | Restablecer contraseña')

@push('estilos')
<link rel="stylesheet" href="{{ asset('css/modulos/login_registro.css') }}">
@endpush

@section('contenido')
<main>
    <section class="seccion-login recup-contraseña">
        <div class="container-recup-contraseña">

            <div class="recup-contraseña">
                <div class="text-form visible">
                    <h2>Restablecer contraseña</h2>
                    <p>Escribe tu nueva contraseña y confírmala.</p>
                </div>

                <form action="{{ route('password.update') }}" method="POST">
                    @csrf

                    <input type="hidden" name="token" value="{{ $token }}">

                    <label for="correo">Correo electrónico</label>
                    <div class="cont-input">
                        <img src="/assets/iconos/iconos login/icono_correo.svg" alt="icono" style="width: 25px;">
                        <input type="email" name="email" id="correo" value="{{ old('email', $email) }}" readonly>
                    </div>

                    <label for="contrasena">Contraseña nueva</label>
                    <div class="cont-input">
                        <img src="/assets/iconos/iconos login/icono_contraseña.svg" alt="icono" style="width: 25px;">
                        <input type="password" name="password" id="contrasena" required placeholder="Nueva contraseña">
                        <!--Iconos de ocultar contraseña-->
                            <img src="/assets/iconos/iconos login/icono_mostrar.svg" alt="icono" style="width: 25px;" class="icono-contr">
                            <img src="/assets/iconos/iconos login/icono_ocultar.svg.svg" alt="icono" style="width: 25px;" class="icono-contr oculto">
                    </div>

                    <label for="contrasena_confirm">Confirma la contraseña nueva</label>
                    <div class="cont-input">
                        <img src="/assets/iconos/iconos login/icono_contraseña.svg" alt="icono" style="width: 25px;">
                        <input type="password" id="contrasena_confirm" name="password_confirmation" required placeholder="Confirma tu contraseña">
                        <!--Iconos de ocultar contraseña-->
                            <img src="/assets/iconos/iconos login/icono_mostrar.svg" alt="icono" style="width: 25px;" class="icono-contr">
                            <img src="/assets/iconos/iconos login/icono_ocultar.svg.svg" alt="icono" style="width: 25px;" class="icono-contr oculto">
                    </div>

                    <div class="mensaje-aviso">
                        <p id="mensaje">{{ $errors->first() }}</p>
                    </div>

                    <button type="submit">Cambiar contraseña</button>


                </form>
            </div>

        </div>
    </section>
</main>
@endsection