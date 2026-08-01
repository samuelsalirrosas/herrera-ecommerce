<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Google</title>
</head>
<body style="font-family: sans-serif; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; color: #2b170f;">
    <p>{{ $success ? 'Inicio de sesión exitoso. Puedes cerrar esta ventana.' : 'No se pudo completar el inicio de sesión. Puedes cerrar esta ventana.' }}</p>

    <script>
        if (window.opener) {
            window.opener.postMessage(
                { type: @json($success ? 'google-auth-success' : 'google-auth-error') },
                window.location.origin
            );
        }
        window.close();
    </script>
</body>
</html>
