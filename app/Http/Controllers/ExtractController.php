<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExtractRequest;
use App\Models\StegoLog;
use App\Services\Crypto\CryptoProfileManager;
use App\Services\Stego\LsbPngService;
use Illuminate\View\View;
use RuntimeException;

class ExtractController extends Controller
{
    public function create(): View
    {
        return view('extract');
    }

    public function store(ExtractRequest $request, CryptoProfileManager $crypto, LsbPngService $lsb): View
    {
        $startedAt = microtime(true);
        $stegoPath = $request->file('stego')->getRealPath();
        $profile = 'modern';
        $algorithm = 'aes-256-gcm';
        $status = 'rejected';
        $message = null;
        $error = null;

        try {
            $extracted = $lsb->extract($stegoPath);
            $profile = (string) ($extracted['metadata']['profile'] ?? 'modern');
            $algorithm = (string) ($extracted['metadata']['algorithm'] ?? 'aes-256-gcm');
            $payload = json_decode($extracted['payload'], true);
            if (! is_array($payload)) {
                throw new RuntimeException('Payload terenkripsi tidak valid.');
            }
            $message = $crypto->decrypt($profile, $algorithm, $payload, $request->string('secret')->toString());
            $status = 'verified';

            StegoLog::create([
                'operation' => 'extract',
                'profile' => $profile,
                'algorithm' => $algorithm,
                'payload_bytes' => strlen($extracted['payload']),
                'cover_size_bytes' => null,
                'stego_size_bytes' => $request->file('stego')->getSize(),
                'psnr_db' => null,
                'process_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'status' => 'verified',
            ]);

            return view('extract', [
                'message' => $message,
                'profile' => $profile,
                'algorithm' => $algorithm,
                'status' => $status,
            ]);
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
            StegoLog::create([
                'operation' => 'extract',
                'profile' => $profile,
                'algorithm' => $algorithm,
                'payload_bytes' => 0,
                'cover_size_bytes' => null,
                'stego_size_bytes' => $request->file('stego')->getSize(),
                'psnr_db' => null,
                'process_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'status' => 'rejected',
            ]);

            return view('extract', [
                'error' => $error.($status === 'rejected' ? ' Ekstraksi ditolak - integritas tidak terverifikasi.' : ''),
                'profile' => $profile,
                'algorithm' => $algorithm,
                'status' => $status,
            ]);
        }
    }
}
