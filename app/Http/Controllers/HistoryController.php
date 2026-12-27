<?php

namespace App\Http\Controllers;

use App\Models\StegoLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $logs = StegoLog::query()
            ->when($request->query('profile'), fn ($q, $v) => $q->where('profile', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('history', ['logs' => $logs]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = StegoLog::query()
            ->when($request->query('profile'), fn ($q, $v) => $q->where('profile', $v))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'operation', 'profile', 'algorithm', 'payload_bytes', 'cover_size_bytes', 'stego_size_bytes', 'psnr_db', 'process_time_ms', 'status', 'created_at']);
            foreach ($rows as $row) {
                fputcsv($out, [$row->id, $row->operation, $row->profile, $row->algorithm, $row->payload_bytes, $row->cover_size_bytes, $row->stego_size_bytes, $row->psnr_db, $row->process_time_ms, $row->status, optional($row->created_at)->toDateTimeString()]);
            }
            fclose($out);
        }, 'stegolog-history.csv', ['Content-Type' => 'text/csv']);
    }

    public function destroy(): RedirectResponse
    {
        // Single DELETE statement: atomic and fast (no prolonged SQLite lock,
        // autoincrement sequence is preserved unlike TRUNCATE).
        StegoLog::query()->delete();

        return redirect()->route('history.index')->with('success', 'Riwayat dihapus.');
    }
}
