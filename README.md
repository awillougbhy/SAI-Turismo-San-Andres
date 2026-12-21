# SAI Turismo — San Andrés Islas

Prototipo académico de una plataforma turística inteligente y trilingüe. Permite descubrir servicios y experiencias de San Andrés, explorar fuentes abiertas y planificar un viaje. La versión Android abre el mismo portal en un WebView de Capacitor.

## Funcionalidades

- Consulta pública por categorías, filtros y detalle de servicios aprobados.
- Búsqueda de registros turísticos importados desde RNT – Datos Abiertos Colombia y OpenStreetMap; la disponibilidad y el precio de registros externos deben confirmarse con el establecimiento.
- Guía de experiencias por categoría, días disponibles y fechas de viaje.
- Registro e ingreso de turistas y prestadores, perfil, favoritos, itinerario y valoraciones moderadas.
- Gestión de fichas de prestadores, moderación, guía administrativa e indicadores por rol.
- Recomendaciones por filtros de presupuesto, capacidad e intereses, con similitud de coseno mediante scikit-learn; respaldo por precio cuando Python no está disponible.
- Proyección exploratoria de consultas mediante regresión lineal y reporte CSV. No estima reservas ni ventas.
- Español, inglés y Kriol sanandresano (traducción preliminar, pendiente de validación lingüística).

## Arquitectura del código

| Directorio/archivo | Responsabilidad |
| --- | --- |
| `app/Http/Controllers` | Validación, permisos, sesión, API del catálogo, cuentas, guía y gestión. |
| `app/Services/ExternalTourism.php` | Consulta y normalización de fuentes públicas. |
| `routes` | Rutas web y comandos de Artisan. |
| `database/migrations` | Estructura de tablas y relaciones. |
| `database/seeders` | Catálogo ilustrativo y datos de prueba, no ofertas reales confirmadas. |
| `resources/js`, `resources/css`, `resources/views` | React, Bootstrap, estilos, traducciones y plantilla Laravel. |
| `ml/tourism.py` | Recomendaciones y proyección mediante Python / scikit-learn. |
| `mobile/www`, `mobile/android` | Pantalla de conexión y aplicación Android nativa con Capacitor. |
| `tests`, `phpunit.xml` | Pruebas de integración y unitarias; pruebas funcionales aisladas en SQLite en memoria. |

Los comentarios en español documentan las responsabilidades de módulos, métodos, consultas, validaciones y decisiones relevantes. Los archivos de configuración JSON conservan su sintaxis estándar sin comentarios; `composer.json` y `package.json` definen dependencias, y `mobile/capacitor.config.json` define la identidad, el directorio web y las opciones de comunicación del WebView. Los archivos lock deben conservarse para reinstalar versiones reproducibles.

## Instalación local desde una copia nueva

Requisitos: PHP compatible con Composer (el proyecto requiere PHP ^8.2 y Laravel 12), Composer, Node.js compatible con las dependencias de Vite, npm, Python 3 con venv y extensiones PHP requeridas por Laravel y la base de datos (incluidas SQLite/PDO si se usa la configuración de ejemplo). Para Android se necesita JDK 21+, Android SDK y la plataforma indicada en `mobile/android/variables.gradle`.

Los comandos siguientes están escritos para PowerShell en Windows. **Si el proyecto ya funciona, no repita la inicialización de .env ni regenere APP_KEY: conserve su instalación y su base.**

1. Desde la raíz del repositorio, instale dependencias y compile la interfaz:

   ```powershell
   composer install
   npm.cmd ci
   npm.cmd run build
   ```

2. Solamente para una copia nueva sin .env, cree su configuración y clave local:

   ```powershell
   if (!(Test-Path .env)) { Copy-Item .env.example .env; php artisan key:generate }
   ```

3. La plantilla utiliza SQLite. Cree un archivo vacío únicamente si no existe y aplique las migraciones:

   ```powershell
   if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite }
   php artisan migrate
   php artisan db:seed --class=TourismSeeder
   ```

   Si se prefiere MySQL, configure DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD en el .env local antes de migrar, usando una base propia y sin compartir credenciales.

4. Prepare Python para habilitar recomendaciones y pronósticos:

   ```powershell
   python -m venv .venv
   .\.venv\Scripts\python.exe -m pip install -r ml/requirements.txt
   ```

5. Para sincronizar fuentes abiertas (requiere acceso a Internet):

   ```powershell
   php artisan turismo:sync-external
   ```

   Puede sincronizar solo RNT u OSM con `--source=rnt` o `--source=osm`. La sincronización programada requiere ejecutar el planificador de Laravel.

6. Cree un administrador local con una contraseña nueva mediante:

   ```powershell
   php artisan turismo:admin
   ```

   No ejecute DemoAccountsSeeder en un servidor público. Este sembrador contiene cuentas de ejemplo para la demostración local.

7. Inicie el servidor:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

   Si PHP de Herd falla con Artisan Serve, utilice el servidor integrado desde el directorio público:

   ```powershell
   cd public
   php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
   ```

   Abra http://127.0.0.1:8000/portal. Para pruebas de Android en la misma red privada consulte `mobile/README.md`. El enlace local no constituye un despliegue en Internet.

## Verificación

```powershell
npm.cmd run build
php artisan optimize:clear
php artisan test
```

La configuración de pruebas emplea SQLite en memoria, no la base del catálogo local. No ejecute comandos destructivos como `migrate:fresh` sobre una base con información que quiera conservar.

## Android

La aplicación actual necesita una dirección accesible del servidor Laravel. Para generar una APK desde el código, configure el JDK y Android SDK; desde `mobile`:

```powershell
npm.cmd ci
npx.cmd cap sync android
.\android\gradlew.bat -p android assembleDebug
```

Salida: `mobile/android/app/build/outputs/apk/debug/app-debug.apk` (ruta desde la raíz del proyecto). Véase `mobile/README.md` para las instrucciones de conexión.

## Preparación para GitHub y despliegue

El repositorio debe conservar código fuente, migraciones, dependencias declaradas y recursos públicos de demostración. No incluya .env, claves privadas, bases y volcados reales, carpetas de dependencias instaladas, informes con datos de participantes, cachés ni claves de firma de Android. La APK instalable puede ofrecerse separadamente como adjunto de una Release.

El prototipo utiliza configuración de red local HTTP en el WebView. Antes de desplegar públicamente: use HTTPS, desactive APP_DEBUG, retire o cambie las cuentas demo, restrinja destinos de navegación de la APK, revise permisos y almacenamiento, configure las copias de seguridad y valide el funcionamiento con el servidor definitivo. GitHub Pages no ejecuta el backend Laravel/Python; publicar el repositorio no equivale a desplegar la plataforma.

## Fuentes de datos abiertas

- Registro Nacional de Turismo (RNT), Datos Abiertos Colombia / MinCIT.
- OpenStreetMap, datos © sus colaboradores. Los registros conservan fuente y enlace de procedencia.

### Imágenes individuales de las fichas demo

Las cuatro imágenes de `public/images/demo/` son ilustraciones generadas para las fichas de ejemplo (no corresponden a establecimientos reales ni acreditan su oferta). Si se actualiza una instalación existente, ejecute solo:

```powershell
php artisan db:seed --class=DemoImagesSeeder
```

El sembrador actualiza únicamente las imágenes genéricas de cuatro registros demo de la cuenta técnica y puede repetirse sin duplicar servicios. Las imágenes de fichas ajenas y las fotos personalizadas no se reemplazan.
