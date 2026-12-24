<?php

namespace App\Repairs;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** A QR code drawn on the server as SVG, so that no script and no inline style is needed. */
class QrCode
{
    /** White modules around the code, as scanners expect. */
    private const QUIET_ZONE = 4;

    public function dataUri(string $content): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(300, self::QUIET_ZONE), new SvgImageBackEnd));
        $svg = $writer->writeString($content, 'UTF-8', ErrorCorrectionLevel::M());

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
