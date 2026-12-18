<?php

use App\Livewire\Dashboard;
use App\Livewire\PetaJaringan;
use App\Livewire\Peringatan;
use App\Livewire\Tiket;
use App\Livewire\Analisis;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::livewire('dashboard', Dashboard::class)
    ->middleware(['auth', 'verified', 'role:admin,teknisi'])
    ->name('dashboard');

Route::livewire('peta', PetaJaringan::class)
    ->middleware(['auth', 'verified', 'role:admin,teknisi'])
    ->name('peta');

Route::livewire('peringatan', Peringatan::class)
    ->middleware(['auth', 'verified', 'role:admin,teknisi'])
    ->name('peringatan');

Route::livewire('tiket', Tiket::class)
    ->middleware(['auth', 'verified', 'role:admin,teknisi'])
    ->name('tiket');

Route::livewire('analisis', Analisis::class)
    ->middleware(['auth', 'verified', 'role:admin,teknisi'])
    ->name('analisis');

require __DIR__ . '/settings.php';
