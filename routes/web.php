<?php

use App\Http\Controllers\RecapController;
use App\Http\Controllers\RecapTemplateController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/recaps');

Route::get('/recaps', [RecapController::class, 'index'])->name('recaps.index');
Route::post('/recaps', [RecapController::class, 'store'])->name('recaps.store');
Route::get('/recaps/{recap}', [RecapController::class, 'show'])->name('recaps.show');
Route::put('/recaps/{recap}', [RecapController::class, 'update'])->name('recaps.update');
Route::delete('/recaps/{recap}', [RecapController::class, 'destroy'])->name('recaps.destroy');
Route::get('/recaps/{recap}/export', [RecapController::class, 'export'])->name('recaps.export');

// Upload PDF susulan
Route::post('/recaps/{recap}/files', [RecapController::class, 'append'])->name('recaps.files.store');

Route::post('/recaps/{recap}/rows', [RecapController::class, 'addRow'])->name('recaps.rows.store');
Route::delete('/recaps/{recap}/rows/{row}', [RecapController::class, 'destroyRow'])->name('recaps.rows.destroy');

// Template kolom
Route::get('/templates', [RecapTemplateController::class, 'index'])->name('recaps.templates.index');
Route::post('/templates', [RecapTemplateController::class, 'store'])->name('recaps.templates.store');
Route::delete('/templates/{template}', [RecapTemplateController::class, 'destroy'])->name('recaps.templates.destroy');

Route::match(['get', 'post'], '/debug-pdf', [RecapController::class, 'debug'])->name('recaps.debug');