<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TeamBoard Web Routes
|--------------------------------------------------------------------------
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

// Employee Directory & Staff/Admin Management (Frontend Member 2)
Route::prefix('directory')->name('directory.')->group(function () {
    Route::get('/', [DirectoryController::class, 'index'])->name('index');
    Route::post('/', [DirectoryController::class, 'store'])->name('store');
    Route::get('/{id}', [DirectoryController::class, 'show'])->name('show');
    Route::put('/{id}/assignments', [DirectoryController::class, 'updateAssignments'])->name('assignments.update');
});

// Departments Management
Route::prefix('departments')->name('departments.')->group(function () {
    Route::get('/', [DepartmentController::class, 'index'])->name('index');
    Route::post('/', [DepartmentController::class, 'store'])->name('store');
    Route::get('/{id}', [DepartmentController::class, 'show'])->name('show');
    Route::put('/{id}', [DepartmentController::class, 'update'])->name('update');
    Route::delete('/{id}', [DepartmentController::class, 'destroy'])->name('destroy');
    Route::post('/{id}/members', [DepartmentController::class, 'syncMembers'])->name('members.sync');
    Route::delete('/{id}/members/{userId}', [DepartmentController::class, 'removeMember'])->name('members.remove');
});

// Announcements / Notice Board (Frontend Member 3)
Route::prefix('announcements')->name('announcements.')->group(function () {
    Route::get('/', [AnnouncementController::class, 'index'])->name('index');
    Route::get('/create', [AnnouncementController::class, 'create'])->name('create');
    Route::post('/', [AnnouncementController::class, 'store'])->name('store');
    Route::get('/{id}', [AnnouncementController::class, 'show'])->name('show');
    Route::get('/{id}/edit', [AnnouncementController::class, 'edit'])->name('edit');
    Route::put('/{id}', [AnnouncementController::class, 'update'])->name('update');
    Route::delete('/{id}', [AnnouncementController::class, 'destroy'])->name('destroy');
    Route::post('/{id}/acknowledge', [AnnouncementController::class, 'acknowledge'])->name('acknowledge');
});

// Shared Documents (Frontend Member 4)
Route::prefix('documents')->name('documents.')->group(function () {
    Route::get('/', [DocumentController::class, 'index'])->name('index');
    Route::get('/create', [DocumentController::class, 'create'])->name('create');
    Route::post('/', [DocumentController::class, 'store'])->name('store');
    Route::get('/{id}', [DocumentController::class, 'show'])->name('show');
    Route::get('/{id}/edit', [DocumentController::class, 'edit'])->name('edit');
    Route::put('/{id}', [DocumentController::class, 'update'])->name('update');
    Route::get('/{id}/download/{fileId?}', [DocumentController::class, 'download'])->name('download');
    Route::delete('/{id}/files/{fileId}', [DocumentController::class, 'destroyFile'])->name('files.destroy');
    Route::delete('/{id}', [DocumentController::class, 'destroy'])->name('destroy');
});
