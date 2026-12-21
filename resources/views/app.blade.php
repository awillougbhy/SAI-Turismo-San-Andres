
<!DOCTYPE html>
{{-- SAI Turismo — Plantilla base de SAI Turismo: Laravel entrega el HTML inicial y Vite carga el código React; el contenedor app aloja la interfaz. --}}
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="Plataforma turística inteligente de San Andrés Islas">

    <title>Turismo San Andrés</title>

    @viteReactRefresh
    @vite('resources/js/app.jsx')
</head>

<body>

    <div id="app"></div>

</body>

</html>
