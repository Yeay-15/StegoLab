<?php

use App\Http\Controllers\DocsController;
use App\Http\Controllers\EmbedController;
use App\Http\Controllers\ExtractController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\LabController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/embed', [EmbedController::class, 'create'])->name('embed.create');
Route::post('/embed', [EmbedController::class, 'store'])->name('embed.store');
Route::post('/embed/generate-key', [EmbedController::class, 'generateKey'])->name('embed.generate-key');
Route::get('/extract', [ExtractController::class, 'create'])->name('extract.create');
Route::post('/extract', [ExtractController::class, 'store'])->name('extract.store');
Route::get('/lab', [LabController::class, 'index'])->name('lab.index');
Route::post('/lab', [LabController::class, 'embed'])->name('lab.embed');
Route::post('/lab/tamper', [LabController::class, 'tamper'])->name('lab.tamper');
Route::get('/lab/preview/{kind}', [LabController::class, 'preview'])->name('lab.preview');
Route::get('/docs', DocsController::class)->name('docs');
Route::get('/kelompok', [JournalController::class, 'index'])->name('kelompok');
Route::get('/kelompok/jurnal/{slug}/download', [JournalController::class, 'download'])->name('kelompok.jurnal.download');
Route::get('/kelompok/jurnal/{slug}/view', [JournalController::class, 'view'])->name('kelompok.jurnal.view');
Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
Route::get('/history/export', [HistoryController::class, 'export'])->name('history.export');
Route::delete('/history', [HistoryController::class, 'destroy'])->name('history.destroy');
