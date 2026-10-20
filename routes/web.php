<?php

use App\Http\Controllers\CertificateDownloadController;
use App\Http\Controllers\CertificateViewController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(Auth::check() ? 'dashboard' : 'login'));

// --- Guest pages ---
Route::middleware('guest')->group(function () {
    Route::view('login', 'auth.login')->name('login');
    Route::view('register', 'auth.register')->name('register');
});

// --- Public certificate verification ---
Route::view('verify', 'verify')->name('verify');

// --- Authenticated pages ---
Route::middleware('auth')->group(function () {
    Route::get('dashboard', fn () => redirect(Auth::user()->isAdmin() ? '/admin' : '/quiz'))->name('dashboard');

    Route::view('quiz', 'quiz')->name('quiz');
    Route::view('history', 'history')->name('history');
    Route::view('certificates', 'certificates')->name('certificates');

    Route::get('certificate/download/{code}', CertificateDownloadController::class)->name('certificate.download');
    Route::get('certificate/view/{code}', CertificateViewController::class)->name('certificate.view');

    Route::get('admin', function () {
        abort_unless(Auth::user()->isAdmin(), 403);

        return view('admin');
    })->name('admin');
});
