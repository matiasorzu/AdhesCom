import './bootstrap';
import '@fontsource/inter/400.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import '../scss/app.scss';
import * as bootstrap from 'bootstrap';

// Para abrir modales desde los scripts de las vistas.
window.bootstrap = bootstrap;

// Solo la pantalla de retiro descarga el lector de QR.
if (document.getElementById('boton-escanear')) {
    import('./escaner-qr');
}
