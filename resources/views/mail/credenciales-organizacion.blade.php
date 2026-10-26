<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Tu organización fue aprobada</title>
</head>
<body style="font-family: Arial, sans-serif; color: #212529; line-height: 1.5;">
    <p>Hola:</p>

    <p>La solicitud de la organización <strong>{{ $organizacion }}</strong> fue aprobada. Ya podés iniciar sesión como administrador de la organización.</p>

    <p>
        Dirección de inicio de sesión: <a href="{{ route('login') }}">{{ route('login') }}</a><br>
        Usuario: <strong>{{ $correo }}</strong><br>
        Contraseña provisoria: <strong>{{ $contrasena }}</strong>
    </p>

    <p>No compartas esta contraseña con nadie.</p>

    <p>Saludos,<br>{{ config('app.name') }}</p>
</body>
</html>
