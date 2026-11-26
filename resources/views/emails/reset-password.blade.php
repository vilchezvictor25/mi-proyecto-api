<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Restablecimiento de contraseña</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f7f7f7; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; padding: 30px; border-radius: 8px;">
        <h2 style="color: #333333;">Restablecer contraseña</h2>
        <p>Hola,</p>
        <p>Has solicitado restablecer la contraseña de tu cuenta asociada al correo: <strong>{{ $email }}</strong>.</p>
        <p>Haz clic en el siguiente botón para restablecerla:</p>
        <p style="text-align: center; margin: 30px 0;">
            <a href="{{ $resetUrl }}" style="background-color: #2563eb; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 4px;">
                Restablecer contraseña
            </a>
        </p>
        <p>Si tú no solicitaste este cambio, puedes ignorar este mensaje.</p>
        <p>Este enlace expirará en breve.</p>
        <p>Saludos,<br>{{ config('app.name') }}</p>
    </div>
</body>
</html>
