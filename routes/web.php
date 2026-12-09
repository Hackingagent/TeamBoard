<?php

use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TeamBoard Web Routes (Layout & Frontend Starter Routes)
|--------------------------------------------------------------------------
| Backend Lead will replace these view closures with Resource Controllers,
| Form Request validation, and auth/role middleware as backend modules land.
*/

// Dashboard (Frontend Member 1)
Route::view('/', 'dashboard.index')->name('dashboard');

// Authentication & Profile (Frontend Member 1)
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');
Route::post('/logout', function () {
    return redirect()->route('login')->with('info', 'Signed out.');
})->name('logout');
Route::view('/profile', 'profile.show')->name('profile.show');

// Employee Directory (Frontend Member 2)
Route::prefix('directory')->name('directory.')->group(function () {
    Route::view('/', 'directory.index')->name('index');
    Route::view('/{id}', 'directory.show')->name('show');
});

// Announcements / Notice Board (Frontend Member 3)
Route::prefix('announcements')->name('announcements.')->group(function () {
    Route::view('/', 'announcements.index')->name('index');
    Route::view('/create', 'announcements.create')->name('create');
    Route::view('/{id}', 'announcements.show')->name('show');
    Route::view('/{id}/edit', 'announcements.edit')->name('edit');
});

// Shared Documents (Frontend Member 4)
Route::prefix('documents')->name('documents.')->group(function () {
    Route::get('/', [DocumentController::class, 'index'])->name('index');
    Route::get('/create', [DocumentController::class, 'create'])->name('create');
    Route::post('/', [DocumentController::class, 'store'])->name('store');
    Route::get('/{id}/download', [DocumentController::class, 'download'])->name('download');
    Route::delete('/{id}', [DocumentController::class, 'destroy'])->name('destroy');
});

// Admin Panel (Frontend Member 4)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.index')->name('index');
});
