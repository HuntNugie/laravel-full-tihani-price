<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalculationController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CostComponentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WorkspaceController::class, 'entry'])->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [WorkspaceController::class, 'dashboard'])->name('dashboard');

    Route::resource('perhitungan', CalculationController::class)
        ->parameters(['perhitungan' => 'calculation'])
        ->names('calculations');

    Route::prefix('laporan')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::post('/export/pdf', [ReportController::class, 'exportPdf'])->name('export.pdf');
        Route::post('/export/excel', [ReportController::class, 'exportExcel'])->name('export.excel');
    });

    Route::prefix('master')->name('master.')->group(function (): void {
        Route::resource('produk', ProductController::class)
            ->except(['show'])
            ->parameters(['produk' => 'product'])
            ->names('products');

        Route::resource('kategori', CategoryController::class)
            ->except(['show'])
            ->parameters(['kategori' => 'category'])
            ->names('categories');

        Route::resource('satuan', UnitController::class)
            ->except(['show'])
            ->parameters(['satuan' => 'unit'])
            ->names('units');

        Route::resource('komponen-biaya', CostComponentController::class)
            ->except(['show'])
            ->parameters(['komponen-biaya' => 'costComponent'])
            ->names('cost-components');
    });
});
