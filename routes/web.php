<?php

use App\Http\Controllers\DocumentPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/pdf/{type}/{id}', DocumentPdfController::class)->name('document.pdf');
});
