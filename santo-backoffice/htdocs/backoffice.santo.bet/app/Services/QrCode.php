<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCode
{
    public static function svg(string $content): string
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(220),
            new SvgImageBackEnd()
        ));

        $svg = $writer->writeString($content);

        return preg_replace('/<\?xml.*?\?>/', '', $svg) ?? $svg;
    }
}
