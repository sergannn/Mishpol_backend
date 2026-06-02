<?php

use App\Http\Controllers\Api\MishpolController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->group(function (): void {
    Route::post('/auth/register', [MishpolController::class, 'register']);
    Route::post('/auth/login', [MishpolController::class, 'login']);
    Route::get('/auth/me', [MishpolController::class, 'me']);
    Route::post('/auth/logout', [MishpolController::class, 'logout']);
    Route::post('/auth/avatar', [MishpolController::class, 'updateAvatar']);

    Route::get('/notes', [MishpolController::class, 'notes']);
    Route::post('/notes', [MishpolController::class, 'storeNote']);
    Route::put('/notes/{note}', [MishpolController::class, 'updateNote']);
    Route::delete('/notes/{note}', [MishpolController::class, 'deleteNote']);
    Route::get('/alarms', [MishpolController::class, 'alarms']);
    Route::post('/alarms', [MishpolController::class, 'storeAlarm']);
    Route::patch('/alarms/{alarm}', [MishpolController::class, 'updateAlarm']);
    Route::delete('/alarms/{alarm}', [MishpolController::class, 'deleteAlarm']);

    Route::get('/dashboard', [MishpolController::class, 'dashboard']);
    Route::get('/weather', [MishpolController::class, 'weather']);
    Route::get('/puzzles', [MishpolController::class, 'puzzles']);
    Route::get('/puzzles/{puzzle}', [MishpolController::class, 'showPuzzle']);
    Route::post('/puzzles', [MishpolController::class, 'storePuzzle']);
    Route::put('/puzzles/{puzzle}', [MishpolController::class, 'updatePuzzle']);
    Route::get('/puzzles/{puzzle}/submissions', [MishpolController::class, 'submissions']);
    Route::post('/puzzles/{puzzle}/submissions', [MishpolController::class, 'storeSubmission']);
});
