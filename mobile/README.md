# SAI Turismo — APK de Android

Aplicación Android hecha con **Capacitor 9**. Abre el mismo portal React/Laravel dentro de un WebView, así que tiene las mismas funciones que la página web: catálogo, guía por fechas, recomendaciones, mi viaje, gestión del prestador, administración y los tres idiomas.

## Cómo funciona

1. Al abrirla, se ve una pantalla propia de la app (`www/index.html`) donde se escribe la dirección del servidor y se elige el idioma.
2. La app comprueba que el servidor responde (`/turismo/state`) y entonces carga `/portal?lang=…` en la misma vista.
3. La dirección queda guardada para la próxima vez. Si el servidor no responde, la app muestra un aviso.
4. Ajustes nativos en `android/app/src/main/java/co/sai/turismo/MainActivity.java`:
   - **Permiso de red local** (`ACCESS_LOCAL_NETWORK`). Android 17 lo exige para llegar a otro equipo de la Wi‑Fi; sin él, el WebView da `ERR_LOCAL_NETWORK_PERMISSION_MISSING`.
   - **Botón Atrás.** Vuelve a la página anterior y solo cierra la app cuando no queda historial.
5. En `capacitor.config.json` se usa `cleartext: true` y `allowNavigation: ["*"]`. Así el portal se carga por `http` en la red local y sin salir de la app. Para publicarla de verdad hay que usar un servidor con HTTPS.

## Usarla con el celular (misma red Wi‑Fi)

1. En el PC, desde la carpeta del proyecto, arranca el servidor:

   ```powershell
   powershell -ExecutionPolicy Bypass -File mobile\servir.ps1
   ```

   El script muestra la dirección que hay que escribir en la app, por ejemplo `http://192.168.1.15:8000`. La primera vez, Windows puede preguntar si permite a PHP usar la red: hay que aceptar para **redes privadas**.
2. Instala `SAI-Turismo.apk` en el celular. Android pedirá permitir la instalación de "orígenes desconocidos" para la app con la que la abras (Archivos, Drive, WhatsApp…).
3. Abre la app, escribe la dirección que mostró el script y toca **Entrar al portal**. En Android 17, acepta el permiso de dispositivos de la red local.

> `php artisan serve` no funciona con el PHP de Herd (falla al cargar el módulo curl). Por eso `servir.ps1` usa el servidor integrado de PHP desde la carpeta `public`.

## Compilar de nuevo

Requisitos: Node 22+, JDK 21 y el Android SDK con la plataforma 37.

```powershell
cd mobile
npm install
npx cap sync android
$env:JAVA_HOME = "C:\Program Files\Android\openjdk\jdk-21.0.8"
android\gradlew.bat -p android assembleDebug
```

La APK queda en `android/app/build/outputs/apk/debug/app-debug.apk`.

## Pruebas hechas (emulador Pixel 7, Android 17)

| Prueba | Resultado |
|---|---|
| Pantalla inicial y selector de idioma | ✅ |
| Dirección que no responde | ✅ muestra el aviso de conexión |
| Entrar al portal (`http://10.0.2.2:8000`, la dirección del PC vista desde el emulador) | ✅ |
| Abrir la guía (rondón) | ✅ |
| Ingresar como turista; la sesión se mantiene al cerrar y abrir la app | ✅ |
| Botón Atrás vuelve a la pantalla anterior | ✅ |
| En un celular físico por Wi‑Fi | ⏳ falta probarlo |

## Limitaciones

- Es una **APK de depuración** (debug), no firmada para la Play Store.
- Necesita el PC encendido con el servidor y en la misma red. Para usarla fuera de la red local hay que desplegar Laravel en un hosting con HTTPS y cambiar la dirección.
- El ícono es el de Capacitor; está pendiente uno propio.
