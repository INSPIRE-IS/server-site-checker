<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CheckerRunController;
use App\Http\Controllers\CheckerDiagnosticsController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SnapshotController;
use App\Http\Controllers\TakeoverController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/checker/diagnostics', [CheckerDiagnosticsController::class, 'store'])
        ->middleware('throttle:3,1')->name('checker.diagnostics.store');
    Route::get('/checker/diagnostics/{probe}', [CheckerDiagnosticsController::class, 'status'])
        ->whereUuid('probe')->name('checker.diagnostics.status');
    Route::get('/snapshots', SnapshotController::class)->name('snapshots.index');
    Route::get('/comparisons', ComparisonController::class)->name('comparisons.index');
    Route::post('/runs', [CheckerRunController::class, 'store'])->name('runs.store');
    Route::get('/runs/{checkerRun}/status', [CheckerRunController::class, 'status'])->name('runs.status');
    Route::get('/takeover', [TakeoverController::class, 'index'])->name('takeover.index');
    Route::get('/takeover/how-to', [TakeoverController::class, 'howTo'])->name('takeover.how-to');
    Route::get('/takeover/backup-options', [TakeoverController::class, 'backupOptions'])->name('takeover.backup-options');
    Route::post('/takeover/inventory', [TakeoverController::class, 'store'])->name('takeover.inventory.store');
    Route::get('/takeover/inventory/{takeoverRun}/status', [TakeoverController::class, 'status'])->name('takeover.inventory.status');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
