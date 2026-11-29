<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Restablecer contraseña - {{ config('app.name', 'Mundo del Juguete') }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; background-color: #f9fafb; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px;">
        <h2 style="margin-top: 0; color: #111827;">{{ config('app.name', 'Mundo del Juguete') }}</h2>
        <p>Recibimos una solicitud para restablecer la contraseña de tu cuenta (<strong>{{ $email }}</strong>).</p>

        <p style="margin: 20px 0;">
            <a href="{{ $url }}" style="display: inline-block; background-color: #4f46e5; color: #ffffff; text-decoration: none; font-weight: bold; padding: 10px 18px; border-radius: 8px;">
                Restablecer contraseña
            </a>
        </p>

        <p style="font-size: 13px; color: #4b5563;">
            Si tienes problemas para hacer clic en el botón "Restablecer contraseña", copia y pega la siguiente URL en tu navegador:<br>
            <a href="{{ $url }}" style="color: #4f46e5; word-break: break-all;">{{ $url }}</a>
        </p>

        <p style="font-size: 13px; color: #4b5563;">
            <strong>Token de recuperación:</strong> <code>{{ $token }}</code>
        </p>

        <p style="font-size: 12px; color: #6b7280; margin-top: 20px;">
            Este enlace caduca en {{ config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60) }} minutos. Si no solicitaste este cambio, puedes ignorar este mensaje.
        </p>
    </div>
</body>
</html>
