<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SecureDashboardController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('secure-home'))->name('home');
Route::middleware('guest')->group(function () {
<<<<<<< HEAD
    Route::post('/login/user-fingerprint', [AuthController::class, 'captureLoginUserFingerprint'])
        ->middleware('throttle:10,1')
        ->name('login.user-fingerprint');
=======
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');

    // Formulaires publics limités à 5 envois par minute et par IP (voir AppServiceProvider).
    Route::middleware('throttle:auth-forms')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('register.store');
        Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
    });
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::middleware('permission:dashboard.view')->group(function () {
        Route::get('/dashboard', SecureDashboardController::class)->name('secure.dashboard');
    });

    Route::middleware('permission:users.read')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    });
    Route::middleware('permission:users.create')->group(function () {
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    });
    Route::middleware('permission:users.update')->group(function () {
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    });
    Route::middleware('permission:users.toggle')->group(function () {
        Route::patch('/users/{user}/status', [UserManagementController::class, 'toggle'])->name('users.toggle');
    });

    Route::middleware('permission:roles.manage')->group(function () {
        Route::resource('roles', RoleController::class)->except('show');
    });
    Route::middleware('permission:permissions.manage')->group(function () {
        Route::resource('permissions', PermissionController::class)->except('show');
    });

    Route::middleware('permission:projects.read')->group(function () {
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->whereNumber('project')->name('projects.show');
    });
    Route::middleware('permission:projects.create')->group(function () {
        Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    });
    Route::middleware('permission:projects.update')->group(function () {
        Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{project}', [ProjectController::class, 'update'])->whereNumber('project')->name('projects.update');
    });
    Route::middleware('permission:projects.assign')->group(function () {
        Route::put('/projects/{project}/developers', [ProjectController::class, 'assign'])->whereNumber('project')->name('projects.assign');
    });
    Route::middleware('permission:tasks.create')->group(function () {
        Route::post('/projects/{project}/tasks', [TaskController::class, 'store'])->whereNumber('project')->name('tasks.store');
    });
    Route::middleware('permission:tasks.update_status')->group(function () {
        Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    });
    Route::middleware('permission:security_logs.read')->group(function () {
        Route::get('/security/logs', [SecurityController::class, 'logs'])->name('security.logs');
    });
    Route::middleware('permission:security_alerts.read')->group(function () {
        Route::get('/security/alerts', [SecurityController::class, 'alerts'])->name('security.alerts');
    });
    Route::middleware('permission:security_alerts.resolve')->group(function () {
        Route::patch('/security/alerts/{alert}/resolve', [SecurityController::class, 'resolve'])->name('security.alerts.resolve');
    });
    Route::middleware('permission:security.settings')->group(function () {
        Route::get('/security/settings', [SecurityController::class, 'settings'])->name('security.settings');
        Route::put('/security/settings', [SecurityController::class, 'updateSettings'])->name('security.settings.update');
    });
    Route::middleware('permission:profile.update')->group(function () {
        Route::get('/account', [ProfileController::class, 'edit'])->name('account.edit');
<<<<<<< HEAD
        Route::put('/account', [ProfileController::class, 'update'])->name('account.update');
        Route::put('/account/password', [ProfileController::class, 'changePassword'])->name('account.password.update');
    });
    Route::middleware('permission:sessions.read')->group(function () {
        Route::get('/sessions', [ProfileController::class, 'sessions'])->name('sessions.index');
        Route::delete('/sessions/others', [ProfileController::class, 'revokeOtherSessions'])->name('sessions.others.revoke');
=======
        Route::put('/account', [ProfileController::class, 'update'])->middleware('throttle:account-security')->name('account.update');
        Route::put('/account/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:account-security')->name('account.password');
    });
    Route::middleware('permission:sessions.read')->group(function () {
        Route::get('/sessions', [ProfileController::class, 'sessions'])->name('sessions.index');
        // Chaque utilisateur ne peut fermer que ses propres sessions (vérifié dans le contrôleur).
        Route::delete('/sessions/others', [ProfileController::class, 'destroyOtherSessions'])->middleware('throttle:account-security')->name('sessions.destroy-others');
        Route::delete('/sessions/{session}', [ProfileController::class, 'destroySession'])->where('session', '[a-f0-9]{64}')->name('sessions.destroy');
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
    });
});
