<?php

use App\Http\Controllers\QrController;
use App\Http\Controllers\Ubigeo;
use App\Http\Controllers\ObrasController;
use App\Http\Controllers\Fotos;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FilterTotales;

Route::get('/obras/search', [ObrasController::class, 'searchObras']);
Route::get('/obras/search/by', [ObrasController::class, 'searchById']);
Route::get('/obras/search/totales', [ObrasController::class, 'searchTotals']);
Route::get('/obras/filters/totales', [FilterTotales::class, 'filterTotal']);
Route::get('/obras/fotos', [Fotos::class, 'colection']);
Route::get('/obras/qr', [QrController::class, 'make'])->name('obra.qr');
Route::get('/ubigeo/departments', [Ubigeo::class, 'departments']);
Route::get('/ubigeo/province', [Ubigeo::class, 'provinces']);
Route::get('/ubigeo/districts',  [Ubigeo::class,  'districts']);
Route::get('/report/filter',  [ObrasController::class, 'reportFile']);
Route::post('/general/qr', [QrController::class, 'make'])->name('qr.general');