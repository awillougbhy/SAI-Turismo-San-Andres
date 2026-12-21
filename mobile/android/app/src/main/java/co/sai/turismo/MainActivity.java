// SAI Turismo — Actividad nativa principal de SAI Turismo basada en BridgeActivity de Capacitor. Aloja el WebView, solicita permiso de red local cuando corresponde y gestiona la navegación hacia atrás.
package co.sai.turismo;

import android.content.pm.PackageManager;
import android.os.Build;
import android.os.Bundle;
import android.webkit.WebView;
import androidx.activity.EdgeToEdge;
import androidx.activity.OnBackPressedCallback;
import com.getcapacitor.BridgeActivity;

public class MainActivity extends BridgeActivity {

    private static final String LOCAL_NETWORK = "android.permission.ACCESS_LOCAL_NETWORK";

    @Override
    // Inicializa la actividad y el puente de Capacitor antes de configurar permisos y el botón Atrás.
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        EdgeToEdge.enable(this);

        // Desde Android 17 el acceso a equipos de la red local (el PC con el servidor) es un permiso
        // que el usuario concede. Sin él, el WebView responde ERR_LOCAL_NETWORK_PERMISSION_MISSING.
        if (Build.VERSION.SDK_INT >= 37
                && checkSelfPermission(LOCAL_NETWORK) != PackageManager.PERMISSION_GRANTED) {
            requestPermissions(new String[] { LOCAL_NETWORK }, 1);
        }

        // Botón Atrás: vuelve a la página anterior del portal; solo cierra la app si no hay historial.
        getOnBackPressedDispatcher().addCallback(this, new OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                WebView web = getBridge() != null ? getBridge().getWebView() : null;
                if (web != null && web.canGoBack()) {
                    web.goBack();
                } else {
                    setEnabled(false);
                    getOnBackPressedDispatcher().onBackPressed();
                }
            }
        });
    }
}
