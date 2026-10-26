<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Genera el QR de una compra (RN-03). Salida SVG: no necesita la extensión GD.
 */
class QrService
{
    /**
     * El contenido del QR es únicamente el codigo_qr de la compra.
     */
    public function svg(string $codigoQr, int $tamano = 300): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($tamano), new SvgImageBackEnd));

        return $writer->writeString($codigoQr);
    }
}
