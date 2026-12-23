<?php

declare(strict_types = 1);

namespace Alicerce\AtQrCode\Rendering;

use Alicerce\AtQrCode\Contracts\RendererInterface;
use Alicerce\AtQrCode\Exceptions\MissingImageLibraryException;
use Alicerce\AtQrCode\Message;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Common\Version;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

final class Renderer implements RendererInterface
{
    private const int MIN_VERSION = 9;

    private const int QUIET_ZONE = 2;

    private const array BLACK = [0, 0, 0];

    private const array WHITE = [255, 255, 255];

    /**
     * @throws MissingImageLibraryException when chillerlan/php-qrcode isn't installed
     */
    public function __construct()
    {
        if (! class_exists(QRCode::class)) {
            throw new MissingImageLibraryException();
        }
    }

    public function png(Message $message, int $size = 120): string
    {
        return $this->render(message: $message, size: $size, output: QRGdImagePNG::class, asDataUri: false);
    }

    public function pngDataUri(Message $message, int $size = 120): string
    {
        return $this->render(message: $message, size: $size, output: QRGdImagePNG::class, asDataUri: true);
    }

    public function svg(Message $message, int $size = 120): string
    {
        return $this->render(message: $message, size: $size, output: QRMarkupSVG::class, asDataUri: false);
    }

    /**
     * @param class-string<QROutputInterface> $output
     */
    private function render(Message $message, int $size, string $output, bool $asDataUri): string
    {
        $options = [
            'version' => Version::AUTO,
            'versionMin' => self::MIN_VERSION,
            'eccLevel' => EccLevel::M,
            'outputInterface' => $output,
            'outputBase64' => $asDataUri,
            'scale' => max((int) ceil($size / 45), 2),
            'quietzoneSize' => self::QUIET_ZONE,
            'imageTransparent' => false,
            'drawLightModules' => true,
        ];

        if ($output === QRGdImagePNG::class) {
            $options['moduleValues'] = [
                QRMatrix::M_FINDER_DARK => self::BLACK,
                QRMatrix::M_FINDER_DOT => self::BLACK,
                QRMatrix::M_FINDER => self::WHITE,
                QRMatrix::M_ALIGNMENT_DARK => self::BLACK,
                QRMatrix::M_ALIGNMENT => self::WHITE,
                QRMatrix::M_TIMING_DARK => self::BLACK,
                QRMatrix::M_TIMING => self::WHITE,
                QRMatrix::M_DATA_DARK => self::BLACK,
                QRMatrix::M_DATA => self::WHITE,
            ];
        }

        return new QRCode(new QROptions($options))->addByteSegment($message->toString())->render();
    }
}
