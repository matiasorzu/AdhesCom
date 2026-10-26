import './bootstrap';
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap';

// Solo la pantalla de retiro descarga el lector de QR.
if (document.getElementById('boton-escanear')) {
    import('./escaner-qr');
}
