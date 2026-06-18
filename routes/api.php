<?php

use App\Http\Controllers\NoteController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SummaryController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->group(function () {
    Route::get('/notes/search', [SearchController::class, 'index']);
    Route::post('/notes/{note}/summary', [SummaryController::class, 'store']);
    Route::apiResource('notes', NoteController::class);
});