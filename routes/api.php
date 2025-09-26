<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DatabaseViewerController;
use App\Http\Controllers\CodelineUploadController;
use App\Http\Controllers\ProjectFolderController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Database schema routes
Route::get('/schema-data', [DatabaseViewerController::class, 'getSchemaData']);
Route::post('/update-table-comment', [DatabaseViewerController::class, 'updateTableComment']);

// Codeline editor routes - trying multiple ways to register this route
Route::post('codeline/upload', [CodelineUploadController::class, 'upload'])->name('codeline.upload');

// Alternative route in case the above doesn't work
Route::post('/codeline-upload', [CodelineUploadController::class, 'upload'])->name('codeline.upload.alt');

// Project folder routes
Route::get('/projects', [ProjectFolderController::class, 'index']);
Route::post('/projects', [ProjectFolderController::class, 'store']);
Route::get('/projects/{name}', [ProjectFolderController::class, 'show']);
Route::put('/projects/{name}', [ProjectFolderController::class, 'update']);
