<?php

namespace App\Http\Controllers;

use App\Models\StegoLog;
use App\Services\Crypto\CryptoProfileManager;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(CryptoProfileManager $crypto): View
    {
        return view('home', [
            'catalog' => $crypto->catalog(),
            'capabilities' => $crypto->capabilities(),
            'recentLogs' => StegoLog::query()->latest()->limit(8)->get(),
            'recentCount' => StegoLog::query()->count(),
        ]);
    }
}
