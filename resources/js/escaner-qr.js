import { BrowserQRCodeReader } from '@zxing/browser';

/**
 * Escaneo del QR de retiro con la cámara: completa el campo del código y envía la consulta.
 * El ingreso manual no depende de este archivo.
 */
const boton = document.getElementById('boton-escanear');
const video = document.getElementById('video-escaner');
const aviso = document.getElementById('aviso-escaner');
const campo = document.getElementById('codigo');

let controles = null;

const detener = () => {
    controles?.stop();
    controles = null;
    video.classList.add('d-none');
    boton.textContent = 'Escanear con la cámara';
};

// Los navegadores solo dan acceso a la cámara en HTTPS o en localhost.
if (navigator.mediaDevices?.getUserMedia) {
    boton.classList.remove('d-none');
} else {
    aviso.textContent = 'La cámara no está disponible en esta conexión. Ingresá el código a mano.';
    aviso.classList.remove('d-none');
}

boton.addEventListener('click', async () => {
    if (controles) {
        detener();

        return;
    }

    aviso.classList.add('d-none');
    video.classList.remove('d-none');
    boton.textContent = 'Detener cámara';

    try {
        controles = await new BrowserQRCodeReader().decodeFromConstraints(
            { video: { facingMode: 'environment' } },
            video,
            (resultado) => {
                if (!resultado || !controles) {
                    return;
                }

                detener();
                campo.value = resultado.getText();
                campo.form.requestSubmit();
            },
        );
    } catch {
        detener();
        aviso.textContent = 'No se pudo abrir la cámara. Revisá el permiso del navegador o ingresá el código a mano.';
        aviso.classList.remove('d-none');
    }
});
