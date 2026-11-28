<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\CustomerMenu;
use App\Http\Controllers\TableQrController;
use App\Livewire\ReservationForm;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/meja/{token}', CustomerMenu::class)
    ->name('customer.menu');

    Route::middleware('auth')->group(function () {
    Route::get('/cetak/qr', [TableQrController::class, 'all'])->name('tables.qr.all');
    Route::get('/cetak/meja/{table}/qr', [TableQrController::class, 'show'])->name('tables.qr');
});

Route::get('/reservasi', ReservationForm::class)
    ->name('reservation.create');

Route::get('/ulasan/{bill:code}', \App\Livewire\ReviewForm::class)
    ->name('review.create');
