<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class JournalController extends Controller
{
    public function index(): View
    {
        $journals = collect(config('stegolab.journals', []))->map(function (array $journal) {
            $journal['available'] = Storage::disk('journals')->exists($journal['file']);

            return $journal;
        })->all();

        return view('kelompok.index', [
            'members' => config('stegolab.members', []),
            'journals' => $journals,
        ]);
    }

    public function download(string $slug): BinaryFileResponse|RedirectResponse
    {
        // Whitelist: only slugs defined in config can be served, and the
        // filename always comes from config (never from user input).
        $journal = collect(config('stegolab.journals', []))
            ->firstWhere('slug', $slug);

        if ($journal === null) {
            abort(404, 'Jurnal tidak ditemukan.');
        }

        $path = $journal['file'];

        if (! Storage::disk('journals')->exists($path)) {
            return redirect()->to(route('kelompok').'#'.$journal['slug'])
                ->with('error', 'Dokumen “'.$journal['title'].'” belum tersedia. Silakan hubungi kelompok.');
        }

        return response()->download(Storage::disk('journals')->path($path), $journal['file'], ['Content-Type' => 'application/pdf']);
    }

    public function view(string $slug): BinaryFileResponse
    {
        // Same whitelist as download(): slug and filename come from config only.
        $journal = collect(config('stegolab.journals', []))
            ->firstWhere('slug', $slug);

        if ($journal === null) {
            abort(404, 'Jurnal tidak ditemukan.');
        }

        if (! Storage::disk('journals')->exists($journal['file'])) {
            abort(404, 'Dokumen belum tersedia.');
        }

        $response = response()->file(Storage::disk('journals')->path($journal['file']), [
            'Content-Type' => 'application/pdf',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "frame-ancestors 'self'",
        ]);
        $response->setContentDisposition('inline', $journal['file']);

        return $response;
    }
}
