<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ProfileController;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TeamBoard Web Routes
|--------------------------------------------------------------------------
*/

// Dashboard
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// Authentication & First-Time Sign-In (Email or Unique Username)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/first-signin', [AuthController::class, 'showFirstSignIn'])->name('first-signin.show');
Route::post('/first-signin', [AuthController::class, 'completeFirstSignIn'])->name('first-signin.complete');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// User Profile
Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

// Employee Directory & Staff/Admin Management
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

// Announcements / Notice Board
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

// Shared Documents (Multi-File + Targeted Sharing + Draft/Published)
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

// System Activity Logs (Audit Trail)
Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity.index');

/*
|--------------------------------------------------------------------------
| TeamBoard JSON API Endpoints (Course Week 11 — Enterprise Integration)
|--------------------------------------------------------------------------
*/
Route::prefix('api/v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name', 'TeamBoard'),
        'timestamp' => now()->toIso8601String(),
    ]));

    Route::get('/departments', fn () => response()->json([
        'data' => Department::withCount('users')->orderBy('name')->get(),
    ]));

    Route::get('/directory', fn () => response()->json([
        'data' => User::with('departments:id,name,code')
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email', 'job_title', 'roles', 'phone', 'office_location']),
    ]));

    Route::get('/announcements', fn () => response()->json([
        'data' => Announcement::with('author:id,name,username')
            ->where('status', 'published')
            ->latest()
            ->take(20)
            ->get(),
    ]));
});
