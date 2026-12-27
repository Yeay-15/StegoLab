<?php

namespace Tests\Feature;

use App\Services\Crypto\CryptoProfileManager;
use App\Services\Stego\LsbPngService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Tests\TestCase;

class StegoLabTest extends TestCase
{
    use RefreshDatabase;

    private CryptoProfileManager $crypto;

    private LsbPngService $lsb;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crypto = app(CryptoProfileManager::class);
        $this->lsb = app(LsbPngService::class);
    }

    public function test_catalog_has_twelve_algorithms_across_three_profiles(): void
    {
        $catalog = $this->crypto->catalog();
        $this->assertCount(3, $catalog);
        $total = 0;
        foreach ($catalog as $profile) {
            $total += count($profile['algorithms']);
        }
        $this->assertSame(12, $total);
        foreach ($this->crypto->capabilities() as $key => $cap) {
            $this->assertArrayHasKey('available', $cap, $key);
            $this->assertArrayHasKey('backend', $cap, $key);
        }
    }

    public function test_all_twelve_algorithms_round_trip(): void
    {
        $combos = [
            ['modern', 'aes-256-gcm'],
            ['modern', 'chacha20-poly1305'],
            ['modern', 'rsa-oaep'],
            ['modern', 'sha256'],
            ['session', 'twofish'],
            ['session', 'salsa20'],
            ['session', 'ecdh'],
            ['session', 'ecc-secp256r1'],
            ['edu', 'des-cbc'],
            ['edu', 'rc4'],
            ['edu', 'elgamal'],
            ['edu', 'hmac-sha256'],
        ];
        $message = 'Pesan rahasia 🔐 untuk UAS — round trip!';

        foreach ($combos as [$profile, $algorithm]) {
            $cap = $this->crypto->capabilities()["{$profile}/{$algorithm}"] ?? null;
            if (! ($cap['available'] ?? false)) {
                $this->markTestSkipped("{$profile}/{$algorithm} tidak tersedia di environment test: ".($cap['backend'] ?? '?'));
            }
            $secret = $this->crypto->generateKeyMaterial($profile, $algorithm)['secret'];
            $payload = $this->crypto->encrypt($profile, $algorithm, $message, $secret);
            $decrypted = $this->crypto->decrypt($profile, $algorithm, $payload, $secret);
            $this->assertSame($message, $decrypted, "{$profile}/{$algorithm} gagal round-trip");
        }
    }

    public function test_wrong_passphrase_is_rejected(): void
    {
        $payload = $this->crypto->encrypt('modern', 'aes-256-gcm', 'rahasia', 'passphrase-benar');
        $this->expectException(RuntimeException::class);
        $this->crypto->decrypt('modern', 'aes-256-gcm', $payload, 'passphrase-salah');
    }

    public function test_lsb_embed_extract_round_trip_and_one_pixel_tamper_rejected(): void
    {
        $dir = sys_get_temp_dir().'/stegotest-'.uniqid();
        mkdir($dir);
        $cover = $dir.'/cover.png';
        $stego = $dir.'/stego.png';
        $tampered = $dir.'/tampered.png';

        try {
            $img = imagecreatetruecolor(240, 180);
            for ($y = 0; $y < 180; $y++) {
                for ($x = 0; $x < 240; $x++) {
                    imagesetpixel($img, $x, $y, imagecolorallocate($img, ($x * 7) % 256, ($y * 5) % 256, 128));
                }
            }
            imagepng($img, $cover);
            imagedestroy($img);

            $message = 'Halo StegoLab 🔐';
            $payloadFields = $this->crypto->encrypt('modern', 'aes-256-gcm', $message, 'kunci-demo');
            $blob = json_encode($payloadFields);

            $this->lsb->embed($cover, $blob, $stego, ['profile' => 'modern', 'algorithm' => 'aes-256-gcm']);
            $extracted = $this->lsb->extract($stego);
            $this->assertSame('modern', $extracted['metadata']['profile']);
            $plain = $this->crypto->decrypt('modern', 'aes-256-gcm', json_decode($extracted['payload'], true), 'kunci-demo');
            $this->assertSame($message, $plain);

            // Flip 1 pixel LSB in the payload region and expect crypto rejection.
            copy($stego, $tampered);
            $t = imagecreatefrompng($tampered);
            $rgb = imagecolorat($t, 10, 1);
            $r = (($rgb >> 16) & 0xFF) ^ 1;
            imagesetpixel($t, 10, 1, imagecolorallocate($t, $r, ($rgb >> 8) & 0xFF, $rgb & 0xFF));
            imagepng($t, $tampered);
            imagedestroy($t);

            $rejected = false;
            try {
                $ex2 = $this->lsb->extract($tampered);
                $payload2 = json_decode($ex2['payload'], true);
                if (! is_array($payload2)) {
                    throw new RuntimeException('Payload JSON rusak setelah tamper.');
                }
                $this->crypto->decrypt('modern', 'aes-256-gcm', $payload2, 'kunci-demo');
            } catch (RuntimeException) {
                $rejected = true;
            }
            $this->assertTrue($rejected, 'Ubah 1 piksel harus ditolak verifikasi integritas.');
        } finally {
            foreach (glob($dir.'/*') ?: [] as $f) {
                unlink($f);
            }
            @rmdir($dir);
        }
    }

    public function test_http_pages_load(): void
    {
        $this->get('/')->assertOk();
        $this->get('/embed')->assertOk();
        $this->get('/extract')->assertOk();
        $this->get('/lab')->assertOk();
        $this->get('/history')->assertOk();
    }

    public function test_http_embed_then_extract_round_trip(): void
    {
        $png = $this->makePngUpload(200, 160);
        $embed = $this->post('/embed', [
            'profile' => 'modern',
            'algorithm' => 'aes-256-gcm',
            'message' => 'Pesan via HTTP 🔐',
            'secret' => 'http-secret',
            'cover' => $png,
        ]);
        $embed->assertOk();
        $content = $embed->streamedContent();
        $this->assertNotEmpty($content);

        $stegoFile = UploadedFile::fake()->createWithContent('stego.png', $content);
        $extract = $this->post('/extract', [
            'secret' => 'http-secret',
            'stego' => $stegoFile,
        ]);
        $extract->assertOk();
        $extract->assertSee('Pesan via HTTP');
    }

    public function test_history_csv_export(): void
    {
        $this->get('/history/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    private function makePngUpload(int $width, int $height): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'cover').'.png';
        $img = imagecreatetruecolor($width, $height);
        imagefilledrectangle($img, 0, 0, $width, $height, imagecolorallocate($img, 90, 120, 180));
        imagepng($img, $path);
        imagedestroy($img);

        return new UploadedFile($path, 'cover.png', 'image/png', null, true);
    }
}
