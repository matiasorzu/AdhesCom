<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Tu usuario en {{ $organizacion }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #212529; line-height: 1.5;">
    <p>Hola, {{ $nombre }}:</p>

    <p>El administrador de la organización <strong>{{ $organizacion }}</strong> te creó un usuario con el rol <strong>{{ $rol->etiqueta() }}</strong>.</p>

    <p>
        Dirección de inicio de sesión: <a href="{{ route('login') }}">{{ route('login') }}</a><br>
        Usuario: <strong>{{ $correo }}</strong><br>
        Contraseña provisoria: <strong>{{ $contrasena }}</strong>
    </p>

    <p>Al iniciar sesión vas a tener que cambiar la contraseña. No la compartas con nadie.</p>

    <p>Saludos,<br>{{ config('app.name') }}</p>
</body>
</html>
