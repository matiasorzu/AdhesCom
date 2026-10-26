import './bootstrap';
import 'bootstrap/dist/css/bootstrap.min.css';
import * as bootstrap from 'bootstrap';

// Para abrir modales desde los scripts de las vistas.
window.bootstrap = bootstrap;

// Solo la pantalla de retiro descarga el lector de QR.
if (document.getElementById('boton-escanear')) {
    import('./escaner-qr');
}
