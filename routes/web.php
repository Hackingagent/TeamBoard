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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Authentication & Onboarding Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::get('/first-signin', [AuthController::class, 'showFirstSignIn'])->name('first-signin.show');
Route::post('/first-signin/verify', [AuthController::class, 'verifyFirstSignIn'])
    ->middleware('throttle:10,1')
    ->name('first-signin.verify');
Route::post('/first-signin', [AuthController::class, 'completeFirstSignIn'])
    ->middleware('throttle:10,1')
    ->name('first-signin.complete');
Route::post('/first-signin/reset', [AuthController::class, 'resetFirstSignIn'])
    ->name('first-signin.reset');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Authenticated Intranet Routes (Auth + Password Set + Role Middleware)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'password.set'])->group(function () {
    // Dashboard (All authenticated staff)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // User Profile (Self)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Employee Directory (View: all staff | Create Staff & Manage Roles/Depts: Admin & HR)
    Route::prefix('directory')->name('directory.')->group(function () {
        Route::get('/', [DirectoryController::class, 'index'])->name('index');
        Route::get('/{id}', [DirectoryController::class, 'show'])->name('show');

        Route::middleware('role:admin,hr')->group(function () {
            Route::post('/', [DirectoryController::class, 'store'])->name('store');
            Route::put('/{id}/assignments', [DirectoryController::class, 'updateAssignments'])->name('assignments.update');
        });
    });

    // Departments (View: all staff | Manage Departments & Members: Admin & Manager)
    Route::prefix('departments')->name('departments.')->group(function () {
        Route::get('/', [DepartmentController::class, 'index'])->name('index');
        Route::get('/{id}', [DepartmentController::class, 'show'])->name('show');

        Route::middleware('role:admin,manager')->group(function () {
            Route::post('/', [DepartmentController::class, 'store'])->name('store');
            Route::put('/{id}', [DepartmentController::class, 'update'])->name('update');
            Route::delete('/{id}', [DepartmentController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/members', [DepartmentController::class, 'syncMembers'])->name('members.sync');
            Route::delete('/{id}/members/{userId}', [DepartmentController::class, 'removeMember'])->name('members.remove');
        });
    });

    // Announcements (View/Acknowledge: visible audience | Post: Admin, Manager, HR, IT | Edit/Delete: Owner or Admin)
    Route::prefix('announcements')->name('announcements.')->group(function () {
        Route::get('/', [AnnouncementController::class, 'index'])->name('index');

        Route::middleware('role:admin,manager,hr,it_support')->group(function () {
            Route::get('/create', [AnnouncementController::class, 'create'])->name('create');
            Route::post('/', [AnnouncementController::class, 'store'])->name('store');
        });

        Route::get('/{id}', [AnnouncementController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [AnnouncementController::class, 'edit'])->name('edit');
        Route::put('/{id}', [AnnouncementController::class, 'update'])->name('update');
        Route::delete('/{id}', [AnnouncementController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/acknowledge', [AnnouncementController::class, 'acknowledge'])->name('acknowledge');
    });

    // Shared Documents (View/Download: visible audience | Upload: Admin, Manager, HR, IT | Edit/Delete: Owner or Admin)
    Route::prefix('documents')->name('documents.')->group(function () {
        Route::get('/', [DocumentController::class, 'index'])->name('index');

        Route::middleware('role:admin,manager,hr,it_support')->group(function () {
            Route::get('/create', [DocumentController::class, 'create'])->name('create');
            Route::post('/', [DocumentController::class, 'store'])->name('store');
        });

        Route::get('/{id}', [DocumentController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [DocumentController::class, 'edit'])->name('edit');
        Route::put('/{id}', [DocumentController::class, 'update'])->name('update');
        Route::get('/{id}/download/{fileId?}', [DocumentController::class, 'download'])->name('download');
        Route::delete('/{id}/files/{fileId}', [DocumentController::class, 'destroyFile'])->name('files.destroy');
        Route::delete('/{id}', [DocumentController::class, 'destroy'])->name('destroy');
    });

    // System Activity Logs (Admin Only)
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->middleware('role:admin')
        ->name('activity.index');
});

/*
|--------------------------------------------------------------------------
| TeamBoard JSON API Endpoints (Course Week 11)
|--------------------------------------------------------------------------
*/
Route::prefix('api/v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'app' => config('app.name', 'TeamBoard'),
        'timestamp' => now()->toIso8601String(),
    ]));

    Route::middleware(['auth', 'password.set'])->group(function () {
        Route::get('/departments', fn () => response()->json([
            'data' => Department::withCount('users')->orderBy('name')->get(),
        ]));

        Route::get('/directory', fn () => response()->json([
            'data' => User::with(['departments:id,name,code', 'roles:id,slug,name'])
                ->orderBy('name')
                ->get(['id', 'name', 'username', 'email', 'job_title', 'phone', 'office_location']),
        ]));

        Route::get('/announcements', fn (Request $request) => response()->json([
            'data' => Announcement::with('author:id,name,username')
                ->visibleTo($request->user())
                ->where('status', 'published')
                ->latest()
                ->take(20)
                ->get(),
        ]));
    });
});
