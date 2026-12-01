<?php

use App\Http\Controllers\RabController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RabController::class, 'index'])->name('rab.form');
Route::post('/hitung', [RabController::class, 'hitung'])->name('rab.hitung');
Route::get('/hasil/export-csv', [RabController::class, 'exportCsv'])->name('rab.export-csv');
