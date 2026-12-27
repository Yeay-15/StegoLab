<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmbedRequest;
use App\Services\Crypto\CryptoProfileManager;
use App\Services\Stego\ImageMetricsService;
use App\Services\Stego\LsbPngService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LabController extends Controller
{
    public function index(CryptoProfileManager $crypto): View
    {
        return view('lab', [
            'catalog' => $crypto->catalog(),
            'capabilities' => $crypto->capabilities(),
            'lab' => session('lab'),
            'tamperResult' => session('lab_tamper'),
        ]);
    }

    public function embed(EmbedRequest $request, CryptoProfileManager $crypto, LsbPngService $lsb, ImageMetricsService $metrics): RedirectResponse
    {
        $this->cleanupSessionLab($request);

        $profile = $request->string('profile')->toString();
        $algorithm = $request->string('algorithm')->toString();
        $secret = $request->string('secret')->toString();
        $payloadFields = $crypto->encrypt($profile, $algorithm, $request->string('message')->toString(), $secret);
        $payloadBlob = (string) json_encode($payloadFields);

        $dir = storage_path('app/lab/'.Str::random(16));
        mkdir($dir, 0775, true);
        $coverPath = $dir.'/cover.png';
        $stegoPath = $dir.'/stego.png';
        copy($request->file('cover')->getRealPath(), $coverPath);

        try {
            $lsb->embed($coverPath, $payloadBlob, $stegoPath, ['profile' => $profile, 'algorithm' => $algorithm]);
            $metric = $metrics->compare($coverPath, $stegoPath);
        } catch (RuntimeException $e) {
            $this->removeDirectory($dir);
            throw new ValidationException(
                Validator::make([], []),
                $e->getMessage()
            );
        }

        session([
            'lab' => [
                'dir' => $dir,
                'profile' => $profile,
                'algorithm' => $algorithm,
                'secret' => $secret,
                'metrics' => $metric,
            ],
        ]);

        return redirect()->route('lab.index');
    }

    public function preview(Request $request, string $kind): BinaryFileResponse
    {
        $lab = session('lab');
        abort_unless(is_array($lab) && in_array($kind, ['cover', 'stego', 'tampered'], true), 404);
        $path = $lab['dir'].'/'.$kind.'.png';
        abort_unless(is_file($path), 404);

        $response = response()->file($path, ['Content-Type' => 'image/png']);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    public function tamper(Request $request, CryptoProfileManager $crypto, LsbPngService $lsb): RedirectResponse
    {
        $lab = session('lab');
        abort_unless(is_array($lab), 404, 'Belum ada sesi lab. Embed cover terlebih dahulu.');

        $stegoPath = $lab['dir'].'/stego.png';
        $tamperedPath = $lab['dir'].'/tampered.png';
        copy($stegoPath, $tamperedPath);

        // Flip one LSB inside the payload region (pixel #300) so the
        // cryptographic integrity check - not just the magic header - fails:
        $image = imagecreatefrompng($tamperedPath);
        $width = max(1, imagesx($image));
        $height = max(1, imagesy($image));
        $pixelIndex = min(300, $width * $height - 1);
        $tx = $pixelIndex % $width;
        $ty = intdiv($pixelIndex, $width);
        $rgb = imagecolorat($image, $tx, $ty);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        $r ^= 1;
        imagesetpixel($image, $tx, $ty, imagecolorallocate($image, $r, $g, $b));
        imagepng($image, $tamperedPath);
        imagedestroy($image);

        $result = 'DIEKSTRAK (tidak seharusnya): ';
        try {
            $extracted = $lsb->extract($tamperedPath);
            $payload = json_decode($extracted['payload'], true);
            if (! is_array($payload)) {
                throw new RuntimeException('Payload tidak valid.');
            }
            $plain = $crypto->decrypt($lab['profile'], $lab['algorithm'], $payload, $lab['secret']);
            $result .= $plain;
        } catch (RuntimeException $e) {
            $result = 'DITOLAK (integritas gagal): '.$e->getMessage();
        }

        session(['lab_tamper' => ['result' => $result, 'time' => now()->toDateTimeString()]]);

        return redirect()->route('lab.index');
    }

    private function cleanupSessionLab(Request $request): void
    {
        $lab = $request->session()->get('lab');
        if (! is_array($lab) || empty($lab['dir'])) {
            return;
        }
        $this->removeDirectory($lab['dir']);
        $request->session()->forget(['lab', 'lab_tamper']);
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (glob($dir.'/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($dir);
    }
}
