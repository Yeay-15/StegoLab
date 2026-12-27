<?php

namespace App\Http\Controllers;

use App\Services\Crypto\CryptoProfileManager;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function __invoke(CryptoProfileManager $crypto): View
    {
        return view('docs.index', [
            'catalog' => $crypto->catalog(),
            'journals' => config('stegolab.journals', []),
        ]);
    }
}
