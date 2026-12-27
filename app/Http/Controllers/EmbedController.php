<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmbedRequest;
use App\Http\Requests\GenerateKeyRequest;
use App\Models\StegoLog;
use App\Services\Crypto\CryptoProfileManager;
use App\Services\Stego\ImageMetricsService;
use App\Services\Stego\LsbPngService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmbedController extends Controller
{
    public function create(Request $request, CryptoProfileManager $crypto): View
    {
        return view('embed', [
            'catalog' => $crypto->catalog(),
            'capabilities' => $crypto->capabilities(),
            'selectedProfile' => (string) $request->query('profile', 'modern'),
            'selectedAlgorithm' => (string) $request->query('algorithm', 'aes-256-gcm'),
        ]);
    }

    public function generateKey(GenerateKeyRequest $request, CryptoProfileManager $crypto): JsonResponse
    {
        try {
            $result = $crypto->generateKeyMaterial($request->string('profile')->toString(), $request->string('algorithm')->toString());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($result);
    }

    public function store(EmbedRequest $request, CryptoProfileManager $crypto, LsbPngService $lsb, ImageMetricsService $metrics): BinaryFileResponse|JsonResponse|RedirectResponse
    {
        $startedAt = microtime(true);
        $profile = $request->string('profile')->toString();
        $algorithm = $request->string('algorithm')->toString();
        $outputPath = null;

        try {
            $payloadFields = $crypto->encrypt($profile, $algorithm, $request->string('message')->toString(), $request->string('secret')->toString());
            $payloadBlob = json_encode($payloadFields);
            if ($payloadBlob === false) {
                return $this->fail($request, 'Payload enkripsi tidak valid.', 422);
            }

            $directory = storage_path('app/stego');
            if (! is_dir($directory)) {
                mkdir($directory, 0775, true);
            }
            $outputPath = $directory.'/stego-'.Str::random(12).'.png';

            $coverPath = (string) $request->file('cover')->getRealPath();
            $lsb->embed($coverPath, $payloadBlob, $outputPath, [
                'profile' => $profile,
                'algorithm' => $algorithm,
            ]);
            $metric = $metrics->compare($coverPath, $outputPath);
        } catch (RuntimeException $e) {
            $this->cleanup($outputPath);

            return $this->fail($request, $e->getMessage(), 422);
        } catch (\Throwable) {
            $this->cleanup($outputPath);

            return $this->fail($request, 'Proses embed gagal di server. Coba lagi atau gunakan citra/kunci lain.', 500);
        }

        StegoLog::create([
            'operation' => 'embed',
            'profile' => $profile,
            'algorithm' => $algorithm,
            'payload_bytes' => strlen($payloadBlob),
            'cover_size_bytes' => $request->file('cover')->getSize(),
            'stego_size_bytes' => is_file($outputPath) ? filesize($outputPath) : null,
            'psnr_db' => $metric['psnr_db'],
            'process_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'status' => 'success',
        ]);

        $response = response()->download($outputPath, 'stego.png', [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->deleteFileAfterSend(true);
        $response->headers->set('X-Stego-PSNR-db', $metric['psnr_db'] === null ? 'inf' : (string) round($metric['psnr_db'], 2));
        $response->headers->set('X-Stego-MSE', (string) round($metric['mse'], 6));

        return $response;
    }

    /**
     * Structured failure for both fetch (JSON) and plain form posts
     * (redirect with errors). The secret is never flashed back.
     */
    private function fail(EmbedRequest $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $message,
                'errors' => ['embed' => [$message]],
            ], $status);
        }

        return redirect()->back()
            ->withErrors(['embed' => $message])
            ->withInput($request->only(['profile', 'algorithm', 'message']));
    }

    private function cleanup(?string $path): void
    {
        if ($path !== null && is_file($path)) {
            unlink($path);
        }
    }
}
