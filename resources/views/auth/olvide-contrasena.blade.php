@extends('layouts.app')

@section('titulo', 'Kandor | Recuperar contraseña')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/modulos/login_registro.css') }}">
@endpush

@section('contenido')
    <main>
        <section class="seccion-login recup-contraseña">
            <div class="container-recup-contraseña">

                <div class="recup-contraseña">

                    <div class="text-form visible">
                        <h2>Recuperar contraseña</h2>
                        <p>Escribe tu correo y te enviaremos un enlace para crear una nueva contraseña.</p>
                    </div>

                    <div class="mensaje-aviso">
                        @if (session('ok'))
                            <p class="aviso-ok">{{ session('ok') }}</p>
                        @endif
                    </div>

                    <form action="{{ route('password.email') }}" method="POST">
                        @csrf

                        <label for="correo">Correo electrónico</label>
                        <div class="cont-input">
                            <img src="assets/iconos/iconos login/icono_correo.svg" alt="icono" style="width: 25px;">
                            <input type="email" name="email" id="correo" value="{{ old('email') }}" required placeholder="ejemplo@gmail.com">
                        </div>

                        <p id="mensaje">@error('email') {{ $message }} @enderror</p>

                        <button type="submit">Enviar enlace</button>
                    </form>

                    <p class="volver-login"><a href="{{ route('login') }}">Volver a iniciar sesión</a></p>
                </div>
            </div>
        </section>
    </main>
@endsection