<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configurarPoliticaDeContrasenas();
        $this->configurarNotificacionRestablecimiento();
    }

    /**
     * Usa una vista Blade directa (sin depender de Markdown/CommonMark) y
     * deja registrado el enlace con el token en storage/logs/laravel.log.
     */
    private function configurarNotificacionRestablecimiento(): void
    {
        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $email = $notifiable->getEmailForPasswordReset();
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $email,
            ], false));

            Log::info('Enlace de restablecimiento de contraseña generado', [
                'email' => $email,
                'token' => $token,
                'url' => $url,
            ]);

            return (new MailMessage)
                ->subject('Restablecer contraseña - ' . config('app.name', 'Mundo del Juguete'))
                ->view('emails.reset-password', [
                    'url' => $url,
                    'token' => $token,
                    'email' => $email,
                ]);
        });
    }

    /**
     * Politica unica de contrasenas (RNF-03) para el alta de usuarios, el
     * cambio desde el perfil y el restablecimiento con token: minimo 8
     * caracteres con mayusculas, minusculas y numeros.
     *
     * Antes se usaba el valor por defecto de Laravel (solo 8 caracteres), lo
     * que permitia claves como "12345678".
     */
    private function configurarPoliticaDeContrasenas(): void
    {
        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers());
    }
}
