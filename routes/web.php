<?php

use App\Http\Controllers\ChunkUploadController;
use App\Services\ProductCsvImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::post('/upload/chunk',[ChunkUploadController::class,'uploadChunk']);
Route::post('/upload/complete',[ChunkUploadController::class,'complete']);
Route::post('/import/csv', function (Request $r) {
return app(ProductCsvImportService::class)->import($r->file('csv')->path());
});
