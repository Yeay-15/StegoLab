<?php

namespace App\Services\Stego;

use RuntimeException;

class ImageMetricsService
{
    /**
     * @return array{mse:float,psnr_db:?float}
     */
    public function compare(string $coverPath, string $stegoPath): array
    {
        foreach ([$coverPath, $stegoPath] as $path) {
            if (! extension_loaded('gd')) {
                throw new RuntimeException('Ekstensi GD tidak tersedia.');
            }
        }
        $cover = @imagecreatefrompng($coverPath);
        $stego = @imagecreatefrompng($stegoPath);
        if ($cover === false || $stego === false) {
            throw new RuntimeException('Berkas bukan citra PNG yang valid.');
        }
        // Normalise stego dimensions to cover if needed (they should match).
        $width = min(imagesx($cover), imagesx($stego));
        $height = min(imagesy($cover), imagesy($stego));
        $sumSquared = 0.0;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $c = imagecolorat($cover, $x, $y);
                $s = imagecolorat($stego, $x, $y);
                foreach ([16, 8, 0] as $shift) {
                    $diff = (($c >> $shift) & 0xFF) - (($s >> $shift) & 0xFF);
                    $sumSquared += $diff * $diff;
                }
            }
        }
        imagedestroy($cover);
        imagedestroy($stego);

        $mse = $sumSquared / ($width * $height * 3);
        $psnr = $mse === 0.0 ? null : 20 * log10(255.0) - 10 * log10($mse);

        return ['mse' => $mse, 'psnr_db' => $psnr];
    }
}
