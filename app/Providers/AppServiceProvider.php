<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage())
                ->subject('Recupera tu contraseña de Kandor')
                ->greeting('¡Hola, ' . $notifiable->name . '!')
                ->line('Hemos recibido una solicitud para restablecer la contraseña 
                        de tu cuenta en KanDor. Para crear una nueva clave de acceso, haz clic 
                        en el siguiente botón:')
                ->line('Por motivos de seguridad, este enlace es de un solo uso y caducará en 60 minutos.')
                ->action('Recuperar contraseña', $url)
                ->line('Si tú no realizaste esta solicitud, puedes ignorar este correo de forma segura; 
                        tu contraseña actual permanecerá sin cambios y tu cuenta 
                        seguirá protegida. Si notas alguna actividad inusual o necesitas 
                        asistencia, contáctanos a través de nuestro equipo de soporte.')
                ->salutation('¡Gracias por usar KanDor');
        });
    }
}

