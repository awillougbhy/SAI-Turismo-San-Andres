# SAI Turismo — Script de desarrollo para levantar el backend Laravel por medio del servidor integrado de PHP y mostrar una dirección local para la APK.
# Sirve el portal para la APK.
#   Celular por Wi-Fi:  powershell -ExecutionPolicy Bypass -File mobile\servir.ps1
#   Solo emulador:      powershell -ExecutionPolicy Bypass -File mobile\servir.ps1 -BindHost 127.0.0.1
# Se usa el servidor integrado de PHP desde la carpeta public porque "php artisan serve"
# falla con el PHP de Herd al cargar el módulo curl.
# Parámetros de dirección y puerto de escucha. Usar localhost cuando no se necesite acceso desde otro equipo.
param([string]$BindHost = '0.0.0.0', [int]$Port = 8000)
$root = Split-Path -Parent $PSScriptRoot
$router = Join-Path $root 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
# Busca una IPv4 de una interfaz Wi-Fi para orientar al usuario.
$ip = (Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue |
       Where-Object { $_.InterfaceAlias -match 'Wi-?Fi|WLAN' -and $_.IPAddress -notlike '169.*' } |
       Select-Object -First 1).IPAddress
if (-not $ip) { $ip = 'IP-DEL-PC' }
Write-Host "Portal: http://${ip}:$Port   (escribe esta direccion en la app)"
Write-Host 'Ctrl+C para detener.'
# Sirve solo el directorio público; utiliza el router de Laravel para resolver las rutas de la aplicación.
Set-Location (Join-Path $root 'public')
php -S "${BindHost}:$Port" $router
