<?php

namespace App\Services\Nfce;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;

class QrCodeGenerator
{
    public function svg(string $data): string
    {
        $builder = new Builder(
            writer: new SvgWriter,
            data: $data,
            size: 220,
            margin: 0,
        );

        return $builder->build()->getString();
    }
}
