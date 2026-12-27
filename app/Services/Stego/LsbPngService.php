<?php

namespace App\Services\Stego;

use RuntimeException;

/**
 * Bit-level LSB steganography for PNG images via GD.
 *
 * Payload format (PRD section 5):
 *   "STGL" | uint8 version | uint16be meta-len | meta JSON |
 *   uint32be payload-len | payload blob (JSON, produced by CryptoProfileManager)
 */
class LsbPngService
{
    public const MAGIC = 'STGL';

    public const VERSION = 1;

    /**
     * @return array{width:int,height:int,capacity:int}
     */
    public function info(string $path): array
    {
        $image = $this->load($path);
        $width = imagesx($image);
        $height = imagesy($image);
        imagedestroy($image);

        return [
            'width' => $width,
            'height' => $height,
            'capacity' => $this->capacity($width, $height),
        ];
    }

    public function capacity(int $width, int $height): int
    {
        // 3 colour channels per pixel, 1 LSB each channel.
        return intdiv($width * $height * 3, 8);
    }

    public function embed(string $coverPath, string $payloadBytes, string $outputPath, array $metadata): void
    {
        $image = $this->load($coverPath);
        $width = imagesx($image);
        $height = imagesy($image);

        $metaJson = json_encode($metadata, JSON_UNESCAPED_SLASHES);
        if ($metaJson === false) {
            imagedestroy($image);
            throw new RuntimeException('Metadata payload tidak valid.');
        }

        $frame = self::MAGIC
            .chr(self::VERSION)
            .pack('n', strlen($metaJson))
            .$metaJson
            .pack('N', strlen($payloadBytes))
            .$payloadBytes;

        if (strlen($frame) > $this->capacity($width, $height)) {
            imagedestroy($image);
            throw new RuntimeException('Pesan melebihi kapasitas LSB citra PNG ('.$this->capacity($width, $height).' byte). Gunakan citra yang lebih besar atau pesan yang lebih pendek.');
        }

        $bitIndex = 0;
        $totalBits = strlen($frame) * 8;
        for ($y = 0; $y < $height && $bitIndex < $totalBits; $y++) {
            for ($x = 0; $x < $width && $bitIndex < $totalBits; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                foreach ([&$r, &$g, &$b] as &$channel) {
                    if ($bitIndex >= $totalBits) {
                        break;
                    }
                    $byte = ord($frame[intdiv($bitIndex, 8)]);
                    $bit = ($byte >> (7 - ($bitIndex % 8))) & 1;
                    $channel = ($channel & 0xFE) | $bit;
                    $bitIndex++;
                }
                unset($channel);
                $color = imagecolorallocate($image, $r, $g, $b);
                imagesetpixel($image, $x, $y, $color === false ? ($r << 16 | $g << 8 | $b) : $color);
            }
        }

        if (! imagepng($image, $outputPath)) {
            imagedestroy($image);
            throw new RuntimeException('Gagal menulis citra stego.');
        }
        imagedestroy($image);
    }

    /**
     * @return array{metadata:array<string,mixed>,payload:string}
     */
    public function extract(string $stegoPath): array
    {
        $image = $this->load($stegoPath);
        $width = imagesx($image);
        $height = imagesy($image);
        $capacity = $this->capacity($width, $height);

        $bytes = '';
        $currentByte = 0;
        $bitCount = 0;
        // Stream bits pixel-by-pixel until we have parsed the frame header+payload.
        $neededBits = null;
        $frame = '';
        $done = false;
        $bitPointer = 0; // index over channel bits
        while (! $done) {
            $pixelIndex = intdiv($bitPointer, 3);
            $channelIndex = $bitPointer % 3;
            $x = $pixelIndex % $width;
            $y = intdiv($pixelIndex, $width);
            if ($y >= $height) {
                imagedestroy($image);
                throw new RuntimeException('Header STGL tidak ditemukan /payload terpotong: citra bukan hasil embed StegoLab atau terlalu kecil.');
            }
            $rgb = imagecolorat($image, $x, $y);
            $channels = [($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF];
            $bit = $channels[$channelIndex] & 1;
            $currentByte = ($currentByte << 1) | $bit;
            $bitCount++;
            $bitPointer++;
            if ($bitCount === 8) {
                $frame .= chr($currentByte);
                $currentByte = 0;
                $bitCount = 0;
                if ($neededBits === null && strlen($frame) >= 11) {
                    if (substr($frame, 0, 4) !== self::MAGIC) {
                        imagedestroy($image);
                        throw new RuntimeException('Magic header STGL tidak cocok: berkas ini bukan stego.png StegoLab.');
                    }
                    if (ord($frame[4]) !== self::VERSION) {
                        imagedestroy($image);
                        throw new RuntimeException('Versi payload STGL tidak didukung.');
                    }
                    $metaLen = unpack('n', substr($frame, 5, 2))[1];
                    if (11 + $metaLen + 4 > $capacity) {
                        imagedestroy($image);
                        throw new RuntimeException('Metadata payload melebihi kapasitas citra.');
                    }
                    $neededBits = (11 + $metaLen) * 8; // provisional, refined below
                }
                if ($neededBits !== null && strlen($frame) === 11 + unpack('n', substr($frame, 5, 2))[1]) {
                    $payloadLen = unpack('N', substr($frame, -4))[1];
                    $total = 11 + unpack('n', substr($frame, 5, 2))[1] + 4 + $payloadLen;
                    if ($total > $capacity) {
                        imagedestroy($image);
                        throw new RuntimeException('Panjang payload melebihi kapasitas citra.');
                    }
                    $neededBits = $total * 8;
                }
                if ($neededBits !== null && strlen($frame) * 8 >= $neededBits) {
                    $done = true;
                }
            }
            if ($bitPointer > $width * $height * 3) {
                break;
            }
        }
        imagedestroy($image);

        if (! $done) {
            throw new RuntimeException('Payload STGL tidak lengkap.');
        }

        $metaLen = unpack('n', substr($frame, 5, 2))[1];
        $metadata = json_decode(substr($frame, 7, $metaLen), true);
        if (! is_array($metadata)) {
            throw new RuntimeException('Metadata STGL tidak valid.');
        }
        $payloadLen = unpack('N', substr($frame, 7 + $metaLen, 4))[1];
        $payload = substr($frame, 11 + $metaLen, $payloadLen);

        return ['metadata' => $metadata, 'payload' => $payload];
    }

    private function load(string $path): \GdImage
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi GD tidak tersedia di hosting ini; LSB PNG membutuhkan GD.');
        }
        $image = @imagecreatefrompng($path);
        if ($image === false) {
            throw new RuntimeException('Berkas bukan citra PNG yang valid.');
        }
        // Normalise to truecolour so palette/alpha PNGs embed consistently.
        $trueColor = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagecopy($trueColor, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imagedestroy($image);

        return $trueColor;
    }
}
